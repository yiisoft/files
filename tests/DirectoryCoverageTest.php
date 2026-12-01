<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests;

use InvalidArgumentException;
use RuntimeException;
use Yiisoft\Files\Directory;

final class DirectoryCoverageTest extends FileSystemTestCase
{
    public function testOpenThrowsWhenOpendirFails(): void
    {
        $dir = $this->testFilePath . '/no-read-dir';
        mkdir($dir);
        chmod($dir, 0000);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/^Unable to open directory/');
            Directory::open($dir);
        } finally {
            chmod($dir, 0755);
        }
    }

    public function testEnsureHandlesChmodFailure(): void
    {
        $dir = $this->testFilePath . '/uchg-dir';
        mkdir($dir);
        exec('chflags uchg ' . escapeshellarg($dir));

        set_error_handler(static fn(): bool => true);
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/^Unable to set mode/');
            Directory::ensure($dir, 0755);
        } finally {
            restore_error_handler();
            exec('chflags nouchg ' . escapeshellarg($dir));
        }
    }

    public function testRemoveLinkOrEmptyThrowsOnRmdirFailure(): void
    {
        $dir = $this->testFilePath . '/rmdir-fail';
        mkdir($dir);
        file_put_contents($dir . '/file.txt', 'content');

        $ref = new \ReflectionClass(Directory::class);
        $method = $ref->getMethod('removeLinkOrEmpty');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^Failed to remove directory/');
        $method->invoke(null, $dir);
    }

    public function testGetFilterThrowsOnInvalidFilter(): void
    {
        $ref = new \ReflectionClass(Directory::class);
        $method = $ref->getMethod('getFilter');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Filter should be an instance of PathMatcherInterface, string given.');
        $method->invoke(null, ['filter' => 'wrong_type']);
    }
}
