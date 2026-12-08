<?php

namespace App\Command;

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

/**
 * Réinitialise le mot de passe d'un compte existant (super-admin compris).
 * Le mot de passe est demandé en saisie masquée pour ne pas rester dans
 * l'historique du terminal.
 */
#[AsCommand(
    name: 'app:changer-mot-de-passe',
    description: 'Change le mot de passe d\'un utilisateur existant (saisie masquée).',
)]
class ChangerMotDePasseCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'E-mail du compte')
            ->addOption('provisoire', null, InputOption::VALUE_NONE, 'Obliger l\'utilisateur à changer ce mot de passe à sa prochaine connexion');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower(trim((string) $input->getArgument('email')));

        $utilisateur = $this->utilisateurs->findOneBy(['email' => $email]);
        if (!$utilisateur) {
            $io->error(sprintf('Aucun utilisateur "%s".', $email));

            return Command::FAILURE;
        }

        $motDePasse = (string) $io->askHidden('Nouveau mot de passe (8 caractères minimum)');
        if (mb_strlen($motDePasse) < 8) {
            $io->error('Le mot de passe doit contenir au moins 8 caractères.');

            return Command::FAILURE;
        }
        if ($motDePasse !== (string) $io->askHidden('Confirmez le mot de passe')) {
            $io->error('Les deux saisies ne correspondent pas.');

            return Command::FAILURE;
        }

        $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $motDePasse));
        $utilisateur->setMotDePasseProvisoire((bool) $input->getOption('provisoire'));
        $this->em->flush();

        $io->success(sprintf('Mot de passe de "%s" modifié.', $email));
        if (!$utilisateur->isActif()) {
            $io->warning('Ce compte est désactivé : il ne pourra pas se connecter tant qu\'il n\'est pas réactivé.');
        }

        return Command::SUCCESS;
    }
}
