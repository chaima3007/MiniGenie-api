<?php

// src/Command/InitializeDailyScreenTimeCommand.php
namespace App\Command;

use App\Entity\Child;
use App\Entity\ScreenTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class InitializeDailyScreenTimeCommand extends Command
{
    protected static $defaultName = 'app:initialize-daily-screen-time';

    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct();
        $this->em = $em;
    }

    protected function configure()
    {
        $this->setDescription('Initialize daily screen time for all children');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $today = new \DateTime();
        $children = $this->em->getRepository(Child::class)->findAll();

        foreach ($children as $child) {
            $existing = $this->em->getRepository(ScreenTime::class)->findOneBy([
                'child' => $child,
                'date' => $today,
            ]);

            if (!$existing) {
                $screenTime = new ScreenTime();
                $screenTime->setChild($child);
                $screenTime->setDate($today);
                $screenTime->setTimeAllowed(60);
                $screenTime->setTimeSpent(0);

                $this->em->persist($screenTime);
            }
        }

        $this->em->flush();
        $output->writeln('Daily screen time initialized for all children');

        return Command::SUCCESS;
    }
}