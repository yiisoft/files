<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests;

use InvalidArgumentException;
use RuntimeException;
use Yiisoft\Files\Directory;
use Yiisoft\Files\PathMatcher\PathMatcher;

final class DirectoryTest extends FileSystemTestCase
{
    public function testEnsure(): void
    {
        $basePath = $this->testFilePath;
        $directory = $basePath . '/test_dir_level_1/test_dir_level_2';
        Directory::ensure($directory);
        $this->assertFileExists($directory, 'Unable to create directory recursively!');
        Directory::ensure($directory);
    }

    public function testEnsurePermissions(): void
    {
        if (!$this->isChmodReliable()) {
            $this->markTestSkipped('Skipping test since chmod is not reliable in this environment.');
        }

        $basePath = $this->testFilePath;
        $dirName = $basePath . '/test_dir_perms';

        Directory::ensure($dirName, 0700);
        $this->assertFileMode(0700, $dirName);
    }

    public function testEnsureException(): void
    {
        $this->createFileStructure([
            'test_dir' => [
                'file.txt' => 'file content',
            ],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Failed to create directory/');
        Directory::ensure($this->testFilePath . '/test_dir/file.txt');
    }

    public function testRemove(): void
    {
        $dirName = 'test_dir_for_remove';

        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'file 1 content',
                'file2.txt' => 'file 2 content',
                'test_sub_dir' => [
                    'sub_dir_file_1.txt' => 'sub dir file 1 content',
                    'sub_dir_file_2.txt' => 'sub dir file 2 content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath;
        $dirName = $basePath . '/' . $dirName;

        Directory::remove($dirName);

        $this->assertFileDoesNotExist($dirName, 'Unable to remove directory!');

        // should be silent about non-existing directories
        Directory::remove($basePath . '/nonExisting');
    }

    public function testRemoveSymlinks1(): void
    {
        $dirName = 'remove-directory-symlinks-1';

        $this->createFileStructure([
            $dirName => [
                'file' => 'Symlinked file.',
                'directory' => [
                    'standard-file-1' => 'Standard file 1.',
                ],
                'symlinks' => [
                    'standard-file-2' => 'Standard file 2.',
                    'symlinked-file' => ['symlink', '../file'],
                    'symlinked-directory' => ['symlink', '../directory'],
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName . '/';

        $this->assertFileExists($basePath . 'file');
        $this->assertDirectoryExists($basePath . 'directory');
        $this->assertFileExists($basePath . 'directory/standard-file-1');
        $this->assertDirectoryExists($basePath . 'symlinks');
        $this->assertFileExists($basePath . 'symlinks/standard-file-2');
        $this->assertFileExists($basePath . 'symlinks/symlinked-file');
        $this->assertDirectoryExists($basePath . 'symlinks/symlinked-directory');
        $this->assertFileExists($basePath . 'symlinks/symlinked-directory/standard-file-1');

        Directory::remove($basePath . 'symlinks');

        $this->assertFileExists($basePath . 'file');
        $this->assertDirectoryExists($basePath . 'directory');
        $this->assertFileExists($basePath . 'directory/standard-file-1');
        $this->assertDirectoryDoesNotExist($basePath . 'symlinks');
        $this->assertFileDoesNotExist($basePath . 'symlinks/standard-file-2');
        $this->assertFileDoesNotExist($basePath . 'symlinks/symlinked-file');
        $this->assertDirectoryDoesNotExist($basePath . 'symlinks/symlinked-directory');
        $this->assertFileDoesNotExist($basePath . 'symlinks/symlinked-directory/standard-file-1');
    }

    public function testRemoveSymlinks2(): void
    {
        $dirName = 'remove-directory-symlinks-2';

        $this->createFileStructure([
            $dirName => [
                'file' => 'Symlinked file.',
                'directory' => [
                    'standard-file-1' => 'Standard file 1.',
                ],
                'symlinks' => [
                    'standard-file-2' => 'Standard file 2.',
                    'symlinked-file' => ['symlink', '../file'],
                    'symlinked-directory' => ['symlink', '../directory'],
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName . '/';

        $this->assertFileExists($basePath . 'file');
        $this->assertDirectoryExists($basePath . 'directory');
        $this->assertFileExists($basePath . 'directory/standard-file-1');
        $this->assertDirectoryExists($basePath . 'symlinks');
        $this->assertFileExists($basePath . 'symlinks/standard-file-2');
        $this->assertFileExists($basePath . 'symlinks/symlinked-file');
        $this->assertDirectoryExists($basePath . 'symlinks/symlinked-directory');
        $this->assertFileExists($basePath . 'symlinks/symlinked-directory/standard-file-1');

        Directory::remove($basePath . 'symlinks', ['traverseSymlinks' => true]);

        $this->assertFileExists($basePath . 'file');
        $this->assertDirectoryExists($basePath . 'directory');
        $this->assertFileDoesNotExist($basePath . 'directory/standard-file-1');
        $this->assertDirectoryDoesNotExist($basePath . 'symlinks');
        $this->assertFileDoesNotExist($basePath . 'symlinks/standard-file-2');
        $this->assertFileDoesNotExist($basePath . 'symlinks/symlinked-file');
        $this->assertDirectoryDoesNotExist($basePath . 'symlinks/symlinked-directory');
        $this->assertFileDoesNotExist($basePath . 'symlinks/symlinked-directory/standard-file-1');
    }

    public function testClear(): void
    {
        $dirName = 'test_dir_for_remove';

        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'file 1 content',
                'test_sub_dir' => [
                    'sub_dir_file_1.txt' => 'sub dir file 1 content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath;
        $dirName = $basePath . '/' . $dirName;

        Directory::clear($dirName);

        $this->assertDirectoryExists($dirName);
        $this->assertFileDoesNotExist($dirName . '/file1.txt');
        $this->assertDirectoryDoesNotExist($dirName . '/test_sub_dir');

        $this->expectException(InvalidArgumentException::class);
        Directory::clear($this->testFilePath . '/nonExisting');
    }

    public function testClearWithFilter(): void
    {
        $dirName = 'test_dir_for_remove';

        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'file 1 content',
                'test_sub_dir' => [
                    'sub_dir_file_1.txt' => 'sub dir file 1 content',
                    'sub_dir_file_2-local.txt' => 'sub dir file 2 content',
                ],
                'test_sub_dir_2' => [
                    'sub_dir_2_file_1-local.txt' => 'sub dir 2 file 2 content',
                ],
                'file2-local.txt' => 'file 2 content',
                'file.txt' => 'File',
                'symlinks_dir' => [
                    'standard-file-2.txt' => 'Standard file 2.',
                    'symlinked-file.txt' => ['symlink', '../file1.txt'],
                    'symlinked-file-local.txt' => ['symlink', '../file.txt'],
                    'symlinked-directory' => ['symlink', '../test_sub_dir_2'],
                ],
                'readme' => [
                    'readme-local.txt' => 'Readme content',
                ],
            ],
        ]);

        $dirName = $this->testFilePath . '/' . $dirName;

        Directory::clear($dirName, [
            'filter' => (new PathMatcher())
                ->only('**-local.txt')
                ->except('**readme/'),
        ]);

        $this->assertDirectoryExists($dirName);
        $this->assertDirectoryExists($dirName . '/symlinks_dir');
        $this->assertDirectoryExists($dirName . '/readme');

        $this->assertDirectoryDoesNotExist($dirName . '/test_sub_dir_2');
        $this->assertDirectoryDoesNotExist($dirName . '/symlinks_dir/symlinked-directory');

        $this->assertFileExists($dirName . '/file1.txt');
        $this->assertFileExists($dirName . '/file.txt');
        $this->assertFileExists($dirName . '/test_sub_dir/sub_dir_file_1.txt');
        $this->assertFileExists($dirName . '/symlinks_dir/symlinked-file.txt');
        $this->assertFileExists($dirName . '/readme/readme-local.txt');

        $this->assertFileDoesNotExist($dirName . '/file2-local.txt');
        $this->assertFileDoesNotExist($dirName . '/test_sub_dir/sub_dir_file_2-local.txt');
        $this->assertFileDoesNotExist($dirName . '/symlinks_dir/symlinked-file-local.txt');
    }

    public function testIsEmpty(): void
    {
        $this->createFileStructure([
            'not-empty' => [
                'file.txt' => '42',
            ],
            'empty' => [],
        ]);

        $this->assertTrue(Directory::isEmpty($this->testFilePath . '/empty'));
        $this->assertFalse(Directory::isEmpty($this->testFilePath . '/not-empty'));
        $this->assertFalse(Directory::isEmpty($this->testFilePath . '/not-exists'));
    }
}
