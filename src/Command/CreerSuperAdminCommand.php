<?php

namespace App\Command;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(
    name: 'app:creer-super-admin',
    description: 'Crée un utilisateur super administrateur (accès à toutes les agences).',
)]
class CreerSuperAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Email (identifiant de connexion)')
            ->addArgument('motdepasse', InputArgument::REQUIRED, 'Mot de passe en clair (8 caractères minimum)')
            ->addOption('nom', null, InputOption::VALUE_REQUIRED, 'Nom', 'Administrateur')
            ->addOption('prenom', null, InputOption::VALUE_REQUIRED, 'Prénom', 'Super');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower(trim((string) $input->getArgument('email')));
        $motDePasse = (string) $input->getArgument('motdepasse');

        if (mb_strlen($motDePasse) < 8) {
            $io->error('Le mot de passe doit contenir au moins 8 caractères.');

            return Command::FAILURE;
        }

        if ($this->utilisateurs->findOneBy(['email' => $email])) {
            $io->error(sprintf('Un utilisateur "%s" existe déjà.', $email));

            return Command::FAILURE;
        }

        $utilisateur = (new Utilisateur())
            ->setEmail($email)
            ->setNom((string) $input->getOption('nom'))
            ->setPrenom((string) $input->getOption('prenom'))
            ->setRoles([Utilisateur::ROLE_SUPER_ADMIN])
            ->setActif(true)
            ->setAgence(null);
        $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $motDePasse));

        $erreurs = $this->validator->validate($utilisateur);
        if (count($erreurs) > 0) {
            foreach ($erreurs as $erreur) {
                $io->error($erreur->getPropertyPath().' : '.$erreur->getMessage());
            }

            return Command::FAILURE;
        }

        $this->em->persist($utilisateur);
        $this->em->flush();

        $io->success(sprintf('Super administrateur "%s" créé.', $email));

        return Command::SUCCESS;
    }
}
