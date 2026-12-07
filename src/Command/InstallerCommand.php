<?php

namespace App\Command;

use App\Entity\Agence;
use App\Entity\CategoriePermis;
use App\Entity\Utilisateur;
use App\Repository\AgenceRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Installation en production : crée le strict nécessaire, sans aucune donnée de démonstration.
 * - la première agence (si aucune n'existe) ;
 * - les catégories de permis A, B, C, D (si absentes) ;
 * - le compte super administrateur (si aucun n'existe).
 * Peut être relancée sans risque : ce qui existe déjà n'est pas modifié.
 */
#[AsCommand(name: 'app:installer', description: 'Prépare une installation réelle : première agence, catégories de permis, super administrateur.')]
class InstallerCommand extends Command
{
    /** Référentiel des catégories (âges minimaux à confirmer avec la réglementation ivoirienne). */
    private const CATEGORIES = [
        'A' => ['Motocyclettes', 18, 'Motos et deux-roues motorisés.'],
        'B' => ['Véhicules légers', 18, 'Voitures de tourisme jusqu\'à 3,5 t et 8 places assises en plus du conducteur.'],
        'C' => ['Poids lourds', 21, 'Véhicules de transport de marchandises de plus de 3,5 t. Permis B requis.'],
        'D' => ['Transport en commun', 21, 'Véhicules de transport de personnes de plus de 8 places. Permis B requis.'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AgenceRepository $agences,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Installation de l\'auto-école');

        // 1. Première agence
        if ($this->agences->count([]) > 0) {
            $io->writeln('✓ Agence(s) déjà présente(s) : rien à faire.');
        } else {
            $io->section('Première agence');
            $agence = (new Agence())
                ->setNom($io->ask('Nom de l\'agence', 'Agence Université de Bondoukou'))
                ->setCode($io->ask('Code de l\'agence (matricules, reçus ; non modifiable ensuite)', 'AG01'))
                ->setAdresse($io->ask('Adresse', 'Université de Bondoukou'))
                ->setVille($io->ask('Ville', 'Bondoukou'))
                ->setTelephone($io->ask('Téléphone', '+225 07 10 26 67 64'));
            if (!$this->valide($agence, $io)) {
                return Command::FAILURE;
            }
            $this->em->persist($agence);
            $io->writeln('+ Agence '.$agence->getCode().' créée.');
        }

        // 2. Catégories de permis
        $repo = $this->em->getRepository(CategoriePermis::class);
        foreach (self::CATEGORIES as $code => [$libelle, $age, $conditions]) {
            if (!$repo->findOneBy(['code' => $code])) {
                $this->em->persist((new CategoriePermis())->setCode($code)->setLibelle($libelle)->setAgeMinimum($age)->setConditions($conditions));
                $io->writeln('+ Catégorie de permis '.$code.' créée.');
            }
        }

        // 3. Super administrateur
        $superAdmins = array_filter($this->utilisateurs->findAll(), fn (Utilisateur $u) => $u->isSuperAdmin());
        if ($superAdmins) {
            $io->writeln('✓ Super administrateur déjà présent : rien à faire.');
        } else {
            $io->section('Compte super administrateur');
            $email = mb_strtolower(trim((string) $io->ask('Adresse e-mail (identifiant de connexion)')));
            $prenom = (string) $io->ask('Prénom');
            $nom = (string) $io->ask('Nom');
            // Installation automatisée : mot de passe lu dans la variable d'environnement INSTALL_MOT_DE_PASSE
            // (jamais en argument de commande, qui resterait dans l'historique du shell).
            $motDePasseEnv = getenv('INSTALL_MOT_DE_PASSE') ?: null;
            $motDePasse = $motDePasseEnv ?? (string) $io->askHidden('Mot de passe (8 caractères minimum, avec lettres et chiffres)');
            if (mb_strlen($motDePasse) < 8 || !preg_match('/[A-Za-z]/', $motDePasse) || !preg_match('/\d/', $motDePasse)) {
                $io->error('Mot de passe trop faible : 8 caractères minimum, avec au moins une lettre et un chiffre.');

                return Command::FAILURE;
            }
            if (null === $motDePasseEnv && $motDePasse !== $io->askHidden('Confirmez le mot de passe')) {
                $io->error('Les deux mots de passe ne sont pas identiques.');

                return Command::FAILURE;
            }
            $admin = (new Utilisateur())->setEmail($email)->setPrenom($prenom)->setNom($nom)
                ->setRolePrincipal(Utilisateur::ROLE_SUPER_ADMIN)->setAgence(null)->setActif(true);
            $admin->setPassword($this->hasher->hashPassword($admin, $motDePasse));
            if (!$this->valide($admin, $io)) {
                return Command::FAILURE;
            }
            $this->em->persist($admin);
            $io->writeln('+ Super administrateur '.$email.' créé.');
        }

        $this->em->flush();
        $io->success('Installation terminée.');
        $io->listing([
            'Connectez-vous à /login avec le compte super administrateur.',
            'Administration → Agences : complétez les coordonnées et ajoutez le logo.',
            'Offre → Forfaits : saisissez les vraies formules et leurs tarifs.',
            'Administration → Équipe : créez les comptes du gérant, des secrétaires, moniteurs et comptables.',
        ]);

        return Command::SUCCESS;
    }

    private function valide(object $entite, SymfonyStyle $io): bool
    {
        $erreurs = $this->validator->validate($entite);
        foreach ($erreurs as $erreur) {
            $io->error($erreur->getPropertyPath().' : '.$erreur->getMessage());
        }

        return 0 === count($erreurs);
    }
}
