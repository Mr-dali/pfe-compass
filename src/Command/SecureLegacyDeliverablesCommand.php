<?php

namespace App\Command;

use App\Repository\DeliverableRepository;
use App\Service\DeliverableStorage;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(
    name: 'app:deliverables:secure-legacy-files',
    description: 'Move existing public deliverables to private storage',
)]
class SecureLegacyDeliverablesCommand extends Command
{
    public function __construct(
        private DeliverableRepository $deliverables,
        private DeliverableStorage $storage,
        private EntityManagerInterface $entityManager,
        private KernelInterface $kernel,
        private Filesystem $filesystem,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        foreach ($this->deliverables->findLegacyPublicFiles() as $deliverable) {
            $legacyPath = $deliverable->getFilePath();
            if ($legacyPath === null || !str_starts_with($legacyPath, 'uploads/deliverables/')) {
                throw new RuntimeException('Le chemin historique du livrable est invalide.');
            }

            $fileName = substr($legacyPath, strlen('uploads/deliverables/'));
            if ($fileName === '' || basename($fileName) !== $fileName) {
                throw new RuntimeException('Le chemin historique du livrable est invalide.');
            }

            $sourcePath = $this->kernel->getProjectDir().DIRECTORY_SEPARATOR.'public'
                .DIRECTORY_SEPARATOR.$legacyPath;
            $privateName = $this->storage->copyLegacyFile($sourcePath);
            $deliverable->setFilePath($privateName);
            $this->entityManager->flush();
            $this->filesystem->remove($sourcePath);
            ++$count;
        }

        $output->writeln(sprintf('%d fichier(s) déplacé(s) vers le stockage privé.', $count));

        return Command::SUCCESS;
    }
}
