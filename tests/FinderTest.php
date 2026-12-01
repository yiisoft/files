<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests;

use FilesystemIterator;
use InvalidArgumentException;
use LogicException;
use RecursiveDirectoryIterator;
use Yiisoft\Files\Finder;
use Yiisoft\Files\PathMatcher\PathMatcher;

final class FinderTest extends FileSystemTestCase
{
    public function testLastModifiedTime(): void
    {
        $dirName = 'assets';
        $basePath = $this->testFilePath . '/' . $dirName;

        $this->createFileStructure(
            [
                $dirName => [
                    'css' => [
                        'stub.css' => 'testMe',
                    ],
                    'js' => [
                        'stub.js' => 'testMe',
                    ],
                ],
            ],
        );

        $this->assertIsInt(Finder::lastModifiedTime($basePath));
        $this->assertIsInt(Finder::lastModifiedTime($basePath . '/css/stub.css'));
        $this->assertIsInt(Finder::lastModifiedTime($basePath . '/css', $basePath . '/js'));
    }

    public function testLastModifiedTimeIterator(): void
    {
        $dirName = 'assets';
        $basePath = $this->testFilePath . '/' . $dirName;

        $this->createFileStructure(
            [
                $dirName => [
                    'css' => [
                        'stub.css' => 'testMe',
                    ],
                    'js' => [
                        'stub.js' => 'testMe',
                    ],
                ],
            ],
        );

        $filemtime = Finder::lastModifiedTime($basePath);
        $iterator = new RecursiveDirectoryIterator($basePath, FilesystemIterator::SKIP_DOTS);

        $this->assertNotNull($filemtime);
        $this->assertSame($filemtime, Finder::lastModifiedTime($iterator));
    }

    public function testLastModifiedTimeWithoutArguments(): void
    {
        $this->expectException(LogicException::class);
        Finder::lastModifiedTime();
    }

    public function testFilesSimple(): void
    {
        $dirName = 'find-files-simple-test';
        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'content',
                'file2.txt' => 'content',
                'subdir' => [
                    'file3.txt' => 'content',
                    'file4.txt' => 'content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;
        $this->assertEqualsPaths(
            [
                $basePath . '/file1.txt',
                $basePath . '/file2.txt',
                $basePath . '/subdir/file3.txt',
                $basePath . '/subdir/file4.txt',
            ],
            Finder::files($basePath),
        );
    }

    public function testFilesFilter(): void
    {
        $dirName = 'find-files-filter-test';
        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'content',
                'file1-local.txt' => 'content',
                'subdir' => [
                    'file2.txt' => 'content',
                    'file2-local.txt' => 'content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;
        $this->assertEqualsPaths(
            [
                $basePath . '/file1.txt',
                $basePath . '/subdir/file2.txt',
            ],
            Finder::files($basePath, [
                'filter' => (new PathMatcher())->except('**-local.txt'),
            ]),
        );
    }

    public function testFilesInvalidFilter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Filter should be an instance of PathMatcherInterface');
        Finder::files('', [
            'filter' => 'wrong_type',
        ]);
    }

    public function testFilesNotRecursive(): void
    {
        $dirName = 'find-files-not-recursive-test';
        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'content',
                'file2.txt' => 'content',
                'subdir' => [
                    'file3.txt' => 'content',
                    'file4.txt' => 'content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;
        $this->assertEqualsPaths(
            [
                $basePath . '/file1.txt',
                $basePath . '/file2.txt',
            ],
            Finder::files($basePath, [
                'recursive' => false,
            ]),
        );
    }

    public function testFilesWithSymLink(): void
    {
        $dirName = 'find-files-with-symlink-test';
        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'content',
                'dir' => [
                    'file2.txt' => 'content',
                ],
                'symdir' => ['symlink', 'dir'],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;
        $this->assertEqualsPaths(
            [
                $basePath . '/file1.txt',
                $basePath . '/dir/file2.txt',
                $basePath . '/symdir/file2.txt',
            ],
            Finder::files($basePath),
        );
    }

    public function testFilesIncorrectDirectory(): void
    {
        $dirName = 'find-files-incorrect-directory-test';
        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'content',
            ],
        ]);

        $this->expectException(InvalidArgumentException::class);
        Finder::files($this->testFilePath . '/not-exists-directory');
    }

    public function testDirectoriesSimple(): void
    {
        $dirName = 'find-directory-simple-test';
        $this->createFileStructure([
            $dirName => [
                'dir1' => [
                    'file1.txt' => 'content',
                    'file2.txt' => 'content',
                    'subdir' => [
                        'file3.txt' => 'content',
                    ],
                ],
                'dir2' => [
                    'file4.txt' => 'content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;
        $this->assertEqualsPaths(
            [
                $basePath . '/dir1',
                $basePath . '/dir1/subdir',
                $basePath . '/dir2',
            ],
            Finder::directories($basePath),
        );
    }

    public function testDirectoriesNotRecursive(): void
    {
        $dirName = 'find-directory-recursive-test';
        $this->createFileStructure([
            $dirName => [
                'dir1' => [
                    'file1.txt' => 'content',
                    'file2.txt' => 'content',
                    'subdir' => [
                        'file3.txt' => 'content',
                    ],
                ],
                'dir2' => [
                    'file4.txt' => 'content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;
        $this->assertEqualsPaths(
            [
                $basePath . '/dir1',
                $basePath . '/dir2',
            ],
            Finder::directories($basePath, ['recursive' => false]),
        );
    }

    public function testDirectoriesFilter(): void
    {
        $dirName = 'find-directory-filter-test';
        $this->createFileStructure([
            $dirName => [
                'dir1' => [
                    'file1.txt' => 'content',
                    'file2.txt' => 'content',
                    'subdir' => [
                        'file3.txt' => 'content',
                    ],
                    'subdir-local' => [
                        'file4.txt' => 'content',
                    ],
                ],
                'dir2' => [
                    'file5.txt' => 'content',
                ],
                'dir2-local' => [
                    'file6.txt' => 'content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;
        $this->assertEqualsPaths(
            [
                $basePath . '/dir1',
                $basePath . '/dir1/subdir',
                $basePath . '/dir2',
            ],
            Finder::directories($basePath, [
                'filter' => (new PathMatcher())->except('**-local/'),
            ]),
        );
    }

    public function testDirectoriesInvalidFilter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Filter should be an instance of PathMatcherInterface');
        Finder::directories('', [
            'filter' => 'wrong_type',
        ]);
    }

    public function testDirectoriesDeepFilter(): void
    {
        $dirName = 'find-directory-deep-filter-test';
        $this->createFileStructure([
            $dirName => [
                'dir1' => [
                    'file1.txt' => 'content',
                    'file2.txt' => 'content',
                    'subdir' => [
                        'file3.txt' => 'content',
                        'subdir-local' => [
                            'file4.txt' => 'content',
                        ],
                    ],
                ],
                'dir2' => [
                    'file5.txt' => 'content',
                ],
                'dir2-local' => [
                    'file6.txt' => 'content',
                ],
            ],
        ]);

        $basePath = $this->testFilePath . '/' . $dirName;
        $this->assertEqualsPaths(
            [
                $basePath . '/dir1/subdir/subdir-local',
                $basePath . '/dir2-local',
            ],
            Finder::directories($basePath, [
                'filter' => (new PathMatcher())->only('**-local/'),
            ]),
        );
    }

    public function testDirectoriesIncorrectDirectory(): void
    {
        $dirName = 'find-directory-incorrect-directory-test';
        $this->createFileStructure([
            $dirName => [
                'file1.txt' => 'content',
            ],
        ]);

        $this->expectException(InvalidArgumentException::class);
        Finder::directories($this->testFilePath . '/' . $dirName . '/file1.txt');
    }
}
