<?php

namespace App\Tests\Service;

use App\Service\DeliverableStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class DeliverableStorageTest extends TestCase
{
    public function testUploadedFilesAreStoredUnderRandomPrivateNames(): void
    {
        $filesystem = new Filesystem();
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pfe-deliverables-'.bin2hex(random_bytes(8));
        $source = tempnam(sys_get_temp_dir(), 'pfe-upload-');
        file_put_contents($source, "private deliverable\n");

        try {
            $storage = new DeliverableStorage($filesystem, $directory);
            $name = $storage->store(new UploadedFile($source, 'report.txt', 'text/plain', null, true));

            self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.txt$/', $name);
            self::assertFileExists($directory.DIRECTORY_SEPARATOR.$name);
            self::assertFileDoesNotExist($source);
        } finally {
            $filesystem->remove($directory);
            if (is_file($source)) {
                $filesystem->remove($source);
            }
        }
    }
}
