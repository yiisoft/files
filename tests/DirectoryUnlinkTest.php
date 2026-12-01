<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests;

use RuntimeException;
use Yiisoft\Files\Directory;

final class DirectoryUnlinkTest extends FileSystemTestCase
{
    public function testUnlinkSymlink(): void
    {
        $dirName = 'unlink';
        $basePath = $this->testFilePath . '/' . $dirName . '/';
        $symlinkedFilePath = $basePath . 'symlinks/symlinked-file';

        $this->createFileStructure([
            $dirName => [
                'file' => 'Symlinked file.',
                'symlinks' => [
                    'symlinked-file' => ['symlink', '../file'],
                ],
            ],
        ]);

        Directory::unlink($symlinkedFilePath);

        $this->assertFileDoesNotExist($symlinkedFilePath);
    }

    public function testUnlinkSymlinkToNonExistingDirectory(): void
    {
        $dirName = 'unlink-symlink-to-non-existing-directory';
        $this->createFileStructure([
            $dirName => [
                'dir' => [
                    'file.txt' => 'content',
                ],
                'symlink' => ['symlink', 'dir'],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;

        unlink($basePath . '/dir/file.txt');
        rmdir($basePath . '/dir');
        $this->assertDirectoryDoesNotExist($basePath . '/dir');

        Directory::unlink($basePath . '/symlink');
        $this->assertFalse(is_link($basePath . '/symlink'));
    }

    public function testUnlinkSymlinkToNonExistingFile(): void
    {
        $dirName = 'unlink-symlink-to-non-existing-file';
        $this->createFileStructure([
            $dirName => [
                'file.txt' => 'content',
                'symlink.txt' => ['symlink', 'file.txt'],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;

        unlink($basePath . '/file.txt');
        $this->assertFileDoesNotExist($basePath . '/file.txt');

        Directory::unlink($basePath . '/symlink.txt');
        $this->assertFalse(is_link($basePath . '/symlink.txt'));
    }

    public function testUnlinkFile777(): void
    {
        $dirName = 'unlink';
        $basePath = $this->testFilePath . '/' . $dirName . '/';
        $filePath = $basePath . 'file.txt';

        $this->createFileStructure([
            $dirName => [
                'file.txt' => 'test',
            ],
        ]);
        chmod($filePath, 777);

        Directory::unlink($filePath);

        $this->assertFileDoesNotExist($filePath);
    }

    public function testDirectory(): void
    {
        $dirName = 'unlink';
        $basePath = $this->testFilePath . '/' . $dirName . '/';

        $symlinkedDirectoryPath = $basePath . 'symlinks/symlinked-directory';

        $this->createFileStructure([
            $dirName => [
                'directory' => [
                    'file_in_directory' => 'File in directory.',
                ],
                'symlinks' => [
                    'symlinked-directory' => ['symlink', '../directory'],
                ],
            ],
        ]);

        Directory::unlink($symlinkedDirectoryPath);

        $this->assertDirectoryDoesNotExist($symlinkedDirectoryPath);
    }

    public function testUnlinkNonexistentFile(): void
    {
        $this->expectException(RuntimeException::class);
        Directory::unlink($this->testFilePath . '/not-exists-file.txt');
    }
}
