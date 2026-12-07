<?php

namespace App\Command;

use App\Entity\Agence;
use App\Entity\CategoriePermis;
use App\Entity\Eleve;
use App\Entity\Examen;
use App\Entity\Forfait;
use App\Entity\Inscription;
use App\Entity\Paiement;
use App\Entity\Prospect;
use App\Entity\Remise;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Enum\ModePaiement;
use App\Enum\ResultatExamen;
use App\Enum\TypeExamen;
use App\Enum\Sexe;
use App\Enum\SourceProspect;
use App\Enum\StatutProspect;
use App\Enum\StatutParcours;
use App\Enum\StatutSeance;
use App\Enum\TypeSeance;
use App\Enum\TypeRemise;
use App\Repository\AgenceRepository;
use App\Service\MatriculeGenerateur;
use App\Service\NumeroRecuGenerateur;
use App\Service\Planning;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration idempotentes : peut être relancée sans créer de doublons.
 * Les tarifs et âges sont des hypothèses (voir docs/hypotheses.md).
 */
#[AsCommand(
    name: 'app:donnees-demo',
    description: 'Charge les données de démonstration (catégories, forfaits, remises, comptes, élèves, prospects) sans doublons.',
)]
class DonneesDemoCommand extends Command
{
    /** Mot de passe des comptes de démonstration (voir docs/comptes-demo.md). */
    public const MOT_DE_PASSE_DEMO = 'Demo@2026';

    private SymfonyStyle $io;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AgenceRepository $agences,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly MatriculeGenerateur $matricules,
        private readonly NumeroRecuGenerateur $recus,
        private readonly Planning $planning,
        #[Autowire('%kernel.environment%')]
        private readonly string $environnement,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new SymfonyStyle($input, $output);

        // Sécurité : les comptes de démonstration ont un mot de passe connu de tous.
        if ('prod' === $this->environnement) {
            $this->io->error('Les données de démonstration sont interdites en production (comptes au mot de passe connu). Utilisez « php bin/console app:installer ».');

            return Command::FAILURE;
        }

        $agence = $this->agence();
        $categories = $this->categories();
        $this->forfaits($categories);
        $this->remises();
        $this->utilisateurs($agence);
        $this->em->flush();
        $this->eleves($agence, $categories);
        $this->prospects($agence, $categories);
        $this->paiements();
        $this->seances();
        $this->examens();

        $this->io->success('Données de démonstration à jour.');

        return Command::SUCCESS;
    }

    private function agence(): Agence
    {
        $agence = $this->agences->findOneBy(['code' => 'AG01']);
        if (!$agence) {
            $agence = (new Agence())->setNom('Agence Université de Bondoukou')->setCode('AG01')->setVille('Bondoukou');
            $this->em->persist($agence);
            $this->io->writeln('+ Agence AG01');
        }
        if (!$agence->getTelephone()) {
            $agence->setTelephone('+225 07 10 26 67 64')->setAdresse('Université de Bondoukou');
        }

        return $agence;
    }

    /** @return array<string, CategoriePermis> */
    private function categories(): array
    {
        // Hypothèse : âges minimaux à confirmer avec la réglementation ivoirienne.
        $donnees = [
            'A' => ['Motocyclettes', 18, 'Motos et deux-roues motorisés.'],
            'B' => ['Véhicules légers', 18, 'Voitures de tourisme jusqu\'à 3,5 t et 8 places assises en plus du conducteur.'],
            'C' => ['Poids lourds', 21, 'Véhicules de transport de marchandises de plus de 3,5 t. Permis B requis.'],
            'D' => ['Transport en commun', 21, 'Véhicules de transport de personnes de plus de 8 places. Permis B requis.'],
        ];
        $repo = $this->em->getRepository(CategoriePermis::class);
        $resultat = [];
        foreach ($donnees as $code => [$libelle, $age, $conditions]) {
            $cat = $repo->findOneBy(['code' => $code]);
            if (!$cat) {
                $cat = (new CategoriePermis())->setCode($code)->setLibelle($libelle)->setAgeMinimum($age)->setConditions($conditions);
                $this->em->persist($cat);
                $this->io->writeln('+ Catégorie '.$code);
            }
            $resultat[$code] = $cat;
        }

        return $resultat;
    }

    /** @param array<string, CategoriePermis> $categories */
    private function forfaits(array $categories): void
    {
        // Hypothèse : tarifs indicatifs du marché abidjanais (FCFA).
        $donnees = [
            ['Permis B – Essentiel', 'B', 150000, 20, 15, 7000, 'Formule de base : code + 15 h de conduite.'],
            ['Permis B – Confort', 'B', 200000, 25, 20, 7000, 'Code illimité en salle + 20 h de conduite.'],
            ['Permis B – Accéléré', 'B', 260000, 25, 25, 8000, 'Formation intensive, créneaux prioritaires.'],
            ['Permis A – Moto', 'A', 100000, 20, 10, 5000, null],
        ];
        $repo = $this->em->getRepository(Forfait::class);
        foreach ($donnees as [$libelle, $code, $prix, $hCode, $hConduite, $prixSup, $desc]) {
            if ($repo->findOneBy(['libelle' => $libelle])) {
                continue;
            }
            $this->em->persist((new Forfait())
                ->setLibelle($libelle)->setCategoriePermis($categories[$code])->setPrix($prix)
                ->setNbHeuresCode($hCode)->setNbHeuresConduite($hConduite)->setPrixHeureSupConduite($prixSup)
                ->setDescription($desc));
            $this->io->writeln('+ Forfait '.$libelle);
        }
    }

    private function remises(): void
    {
        $donnees = [
            ['Réduction étudiants', TypeRemise::POURCENTAGE, 10, null, null],
            ['Parrainage', TypeRemise::MONTANT, 15000, null, null],
            ['Promo rentrée', TypeRemise::POURCENTAGE, 15, new \DateTimeImmutable('first day of september this year'), new \DateTimeImmutable('last day of october this year')],
        ];
        $repo = $this->em->getRepository(Remise::class);
        foreach ($donnees as [$libelle, $type, $valeur, $debut, $fin]) {
            if ($repo->findOneBy(['libelle' => $libelle])) {
                continue;
            }
            $this->em->persist((new Remise())->setLibelle($libelle)->setType($type)->setValeur($valeur)->setDateDebut($debut)->setDateFin($fin));
            $this->io->writeln('+ Remise '.$libelle);
        }
    }

    private function utilisateurs(Agence $agence): void
    {
        $comptes = [
            ['gerant@autoecole.local', 'KOUASSI', 'Aya', Utilisateur::ROLE_GERANT],
            ['secretaire@autoecole.local', 'TRAORE', 'Mariam', Utilisateur::ROLE_SECRETAIRE],
            ['moniteur@autoecole.local', 'KONAN', 'Yao', Utilisateur::ROLE_MONITEUR],
            ['comptable@autoecole.local', 'BAMBA', 'Seydou', Utilisateur::ROLE_COMPTABLE],
        ];
        $repo = $this->em->getRepository(Utilisateur::class);
        foreach ($comptes as [$email, $nom, $prenom, $role]) {
            if ($repo->findOneBy(['email' => $email])) {
                continue;
            }
            $u = (new Utilisateur())->setEmail($email)->setNom($nom)->setPrenom($prenom)->setRoles([$role])->setAgence($agence);
            $u->setPassword($this->hasher->hashPassword($u, self::MOT_DE_PASSE_DEMO));
            $this->em->persist($u);
            $this->io->writeln('+ Compte '.$email);
        }
    }

    /** @param array<string, CategoriePermis> $categories */
    private function eleves(Agence $agence, array $categories): void
    {
        $donnees = [
            ["N'GUESSAN", 'Koffi Jean-Marc', Sexe::M, '2001-03-14', 'Bouaké', '+225 07 08 11 22 33', 'B', StatutParcours::FORMATION_CODE, 'Permis B – Essentiel'],
            ['DIALLO', 'Aminata', Sexe::F, '1998-11-02', 'Abidjan', '+225 05 44 55 66 77', 'B', StatutParcours::FORMATION_CONDUITE, 'Permis B – Confort'],
            ['YAO', 'Akissi Marie', Sexe::F, '2005-07-21', 'Yamoussoukro', '+225 01 02 03 04 05', 'A', StatutParcours::INSCRIT, null],
        ];
        $repo = $this->em->getRepository(Eleve::class);
        $forfaits = $this->em->getRepository(Forfait::class);
        foreach ($donnees as [$nom, $prenom, $sexe, $naissance, $lieu, $tel, $cat, $statut, $forfait]) {
            if ($repo->findOneBy(['telephone' => $tel])) {
                continue;
            }
            $eleve = (new Eleve())->setAgence($agence)->setNom($nom)->setPrenom($prenom)->setSexe($sexe)
                ->setDateNaissance(new \DateTimeImmutable($naissance))->setLieuNaissance($lieu)->setTelephone($tel)
                ->setAdresse('Abidjan')->setTypePiece('CNI')->setNumeroPiece('CI'.random_int(100000000, 999999999))
                ->setCategoriePermis($categories[$cat])->setStatutParcours($statut);
            $eleve->setMatricule($this->matricules->generer($agence));
            $this->em->persist($eleve);
            if ($forfait && $f = $forfaits->findOneBy(['libelle' => $forfait])) {
                $this->em->persist((new Inscription())->setEleve($eleve)->setAgence($agence)->appliquerForfait($f, null, true));
            }
            $this->em->flush();
            $this->io->writeln('+ Élève '.$eleve->getMatricule().' '.$eleve->getNomComplet());
        }
    }

    /** @param array<string, CategoriePermis> $categories */
    private function prospects(Agence $agence, array $categories): void
    {
        $donnees = [
            ['OUATTARA', 'Fatou', '+225 07 12 34 56 78', 'fatou.ouattara@example.com', 'B', SourceProspect::SITE, StatutProspect::NOUVEAU, null, 'Préinscription en ligne. Disponible le samedi.'],
            ['KOUAME', 'Serge', '+225 05 23 45 67 89', null, 'B', SourceProspect::WHATSAPP, StatutProspect::RAPPELE, 'today', 'Demande les tarifs du forfait Confort.'],
            ['TOURE', 'Adama', '+225 01 34 56 78 90', null, 'C', SourceProspect::TELEPHONE, StatutProspect::INTERESSE, '+3 days', 'Chauffeur, veut passer le permis poids lourd.'],
            ['ASSI', 'Bénédicte', '+225 07 45 67 89 01', 'b.assi@example.com', 'A', SourceProspect::PASSAGE, StatutProspect::PERDU, null, 'A choisi une autre auto-école.'],
        ];
        $repo = $this->em->getRepository(Prospect::class);
        foreach ($donnees as [$nom, $prenom, $tel, $email, $cat, $source, $statut, $rappel, $note]) {
            if ($repo->findOneBy(['telephone' => $tel])) {
                continue;
            }
            $this->em->persist((new Prospect())->setAgence($agence)->setNom($nom)->setPrenom($prenom)->setTelephone($tel)
                ->setEmail($email)->addCategoriePermis($categories[$cat])->setSource($source)->setStatut($statut)
                ->setDateRappel($rappel ? new \DateTimeImmutable($rappel) : null)->ajouterNote($note));
            $this->io->writeln('+ Prospect '.$nom.' '.$prenom);
        }
        $this->em->flush();
    }

    /** Quelques encaissements sur les inscriptions de démonstration qui n'en ont pas encore. */
    private function paiements(): void
    {
        $donnees = [
            // téléphone de l'élève => [montant, mode, référence, il y a N jours]
            '+225 07 08 11 22 33' => [[50000, ModePaiement::ESPECES, null, 20]],
            '+225 05 44 55 66 77' => [[100000, ModePaiement::MOBILE_MONEY, 'OM-240611-8842', 35], [60000, ModePaiement::ESPECES, null, 3]],
        ];
        $secretaire = $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => 'secretaire@autoecole.local']);
        foreach ($donnees as $tel => $versements) {
            $inscription = $this->em->getRepository(Eleve::class)->findOneBy(['telephone' => $tel])?->getInscriptions()->first();
            if (!$inscription || !$inscription->getPaiements()->isEmpty()) {
                continue;
            }
            foreach ($versements as [$montant, $mode, $reference, $jours]) {
                $date = new \DateTimeImmutable('-'.$jours.' days 10:30');
                $paiement = (new Paiement())->setAgence($inscription->getAgence())->setMontant($montant)->setMode($mode)
                    ->setReference($reference)->setDatePaiement($date)->setEncaissePar($secretaire)
                    ->setNumeroRecu($this->recus->generer($inscription->getAgence(), $date));
                $inscription->addPaiement($paiement);
                $this->em->persist($paiement);
                $this->em->flush();
                $this->io->writeln('+ Paiement '.$paiement->getNumeroRecu().' '.$inscription->getEleve()->getNomComplet());
            }
        }
    }

    /** Séances de la semaine en cours pour les inscriptions de démonstration qui n'en ont pas. */
    private function seances(): void
    {
        $moniteur = $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => 'moniteur@autoecole.local']);
        $lundi = new \DateTimeImmutable('monday this week');
        $aujourdhui = new \DateTimeImmutable('today');
        $donnees = [
            // téléphone de l'élève => [[jour (0 = lundi), heure, durée h, type, véhicule], ...]
            '+225 05 44 55 66 77' => [[0, 8, 2, TypeSeance::CONDUITE, 'Suzuki Celerio AA-123-CI'], [2, 10, 1, TypeSeance::CONDUITE, 'Suzuki Celerio AA-123-CI'], [4, 15, 2, TypeSeance::CONDUITE, 'Suzuki Celerio AA-123-CI']],
            '+225 07 08 11 22 33' => [[0, 14, 2, TypeSeance::CODE, null], [2, 14, 2, TypeSeance::CODE, null], [5, 9, 2, TypeSeance::CODE, null]],
        ];
        foreach ($donnees as $tel => $creneaux) {
            $inscription = $this->em->getRepository(Eleve::class)->findOneBy(['telephone' => $tel])?->getInscriptions()->first();
            if (!$inscription || !$inscription->getSeances()->isEmpty()) {
                continue;
            }
            $inscription->setMoniteurReferent($moniteur);
            foreach ($creneaux as [$jour, $heure, $duree, $type, $vehicule]) {
                $debut = $lundi->modify("+$jour days")->setTime($heure, 0);
                $seance = (new Seance())->setType($type)->setDebut($debut)->setFin($debut->modify("+$duree hours"))
                    ->setMoniteur($moniteur)->setVehicule($vehicule);
                $inscription->addSeance($seance);
                // Les séances passées sont pointées « effectuée » (heures déduites du forfait).
                if ($debut < $aujourdhui) {
                    $this->planning->changerStatut($seance, StatutSeance::EFFECTUEE);
                }
                $this->em->persist($seance);
            }
            $this->em->flush();
            $this->io->writeln('+ Séances de '.$inscription->getEleve()->getNomComplet());
        }
    }

    /** Quelques examens (passés et à venir) pour les élèves de démonstration qui n'en ont pas. */
    private function examens(): void
    {
        $centre = "Centre d'examen du permis de Bondoukou";
        $donnees = [
            // téléphone de l'élève => [[type, date relative, heure, résultat], ...]
            '+225 05 44 55 66 77' => [[TypeExamen::CODE, '-21 days', '07:30', ResultatExamen::ADMIS]],
            '+225 07 08 11 22 33' => [[TypeExamen::CODE, '-14 days', '07:30', ResultatExamen::AJOURNE], [TypeExamen::CODE, '+10 days', '07:30', ResultatExamen::EN_ATTENTE]],
        ];
        foreach ($donnees as $tel => $liste) {
            $inscription = $this->em->getRepository(Eleve::class)->findOneBy(['telephone' => $tel])?->getInscriptions()->first();
            if (!$inscription || !$inscription->getExamens()->isEmpty()) {
                continue;
            }
            foreach ($liste as [$type, $quand, $heure, $resultat]) {
                [$h, $m] = array_map('intval', explode(':', $heure));
                $examen = (new Examen())->setType($type)->setCentre($centre)
                    ->setDateExamen((new \DateTimeImmutable($quand))->setTime($h, $m))->setResultat($resultat);
                $inscription->addExamen($examen);
                $this->em->persist($examen);
            }
            $this->em->flush();
            $this->io->writeln('+ Examens de '.$inscription->getEleve()->getNomComplet());
        }
    }
}
