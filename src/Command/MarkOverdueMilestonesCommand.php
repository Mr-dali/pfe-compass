<?php

namespace App\Command;

use App\Repository\MilestoneRepository;
use App\Service\MilestoneWorkflow;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:milestones:mark-overdue',
    description: 'Move open milestones with a past due date to OVERDUE',
)]
class MarkOverdueMilestonesCommand extends Command
{
    public function __construct(
        private MilestoneRepository $milestones,
        private MilestoneWorkflow $workflow,
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $milestones = $this->milestones->findOpenPastDue(new \DateTimeImmutable('today'));
        foreach ($milestones as $milestone) {
            $this->workflow->markOverdue($milestone);
        }

        $this->entityManager->flush();
        $output->writeln(sprintf('%d jalon(s) marqué(s) en retard.', count($milestones)));

        return Command::SUCCESS;
    }
}
