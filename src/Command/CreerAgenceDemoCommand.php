<?php

namespace App\Command;

use App\Entity\Agence;
use App\Repository\AgenceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:creer-agence-demo',
    description: 'Crée l\'agence de démonstration « Agence Université de Bondoukou » (AG01, Bondoukou) si elle n\'existe pas.',
)]
class CreerAgenceDemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AgenceRepository $agences,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->agences->findOneBy(['code' => 'AG01'])) {
            $io->note('L\'agence AG01 existe déjà : rien à faire.');

            return Command::SUCCESS;
        }

        $agence = (new Agence())
            ->setNom('Agence Université de Bondoukou')
            ->setCode('AG01')
            ->setVille('Bondoukou')
            ->setAdresse('Université de Bondoukou')
            ->setTelephone('+225 07 10 26 67 64')
            ->setActif(true);

        $this->em->persist($agence);
        $this->em->flush();

        $io->success('Agence « Agence Université de Bondoukou » (AG01, Bondoukou) créée.');

        return Command::SUCCESS;
    }
}
