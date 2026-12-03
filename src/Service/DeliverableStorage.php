<?php

namespace App\Service;

use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class DeliverableStorage
{
    public function __construct(
        private Filesystem $filesystem,
        private string $directory,
    ) {
    }

    public function store(UploadedFile $file): string
    {
        $extension = $file->guessExtension();
        if ($extension === null) {
            throw new RuntimeException('Impossible de déterminer le type du fichier reçu.');
        }

        $this->filesystem->mkdir($this->directory);
        $name = bin2hex(random_bytes(16)).'.'.$extension;
        $file->move($this->directory, $name);

        return $name;
    }

    public function copyLegacyFile(string $sourcePath): string
    {
        if (!is_file($sourcePath)) {
            throw new RuntimeException(sprintf('Le fichier historique est introuvable : %s', $sourcePath));
        }

        $extension = pathinfo($sourcePath, PATHINFO_EXTENSION);
        $extension = preg_match('/^[a-zA-Z0-9]{1,10}$/', $extension) ? '.'.$extension : '';
        $this->filesystem->mkdir($this->directory);
        $name = bin2hex(random_bytes(16)).$extension;
        $this->filesystem->copy($sourcePath, $this->directory.DIRECTORY_SEPARATOR.$name);

        return $name;
    }

    public function getPath(string $storedName): string
    {
        if ($storedName === '' || basename($storedName) !== $storedName) {
            throw new RuntimeException('Le chemin du livrable stocké est invalide.');
        }

        return $this->directory.DIRECTORY_SEPARATOR.$storedName;
    }

    public function remove(string $storedName): void
    {
        $path = $this->getPath($storedName);
        if (is_file($path)) {
            $this->filesystem->remove($path);
        }
    }
}
