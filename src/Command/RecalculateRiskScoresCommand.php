<?php

namespace App\Command;

use App\Service\RiskCalculator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:risk:recalculate',
    description: 'Recalculate risk scores for all students',
)]
class RecalculateRiskScoresCommand extends Command
{
    public function __construct(private RiskCalculator $calculator)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->calculator->recalculateAll();
        $output->writeln(sprintf('%d score(s) de risque recalculé(s).', $count));

        return Command::SUCCESS;
    }
}
