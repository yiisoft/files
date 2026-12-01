<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests;

use RuntimeException;
use Yiisoft\Files\File;
use Yiisoft\Files\Tests\Support\ChmodFailStreamWrapper;
use Yiisoft\Files\Tests\Support\FailStreamWrapper;
use Yiisoft\Files\Tests\Support\SilentFailStreamWrapper;

final class FileCoverageTest extends FileSystemTestCase
{
    public function testOpenReturnsFalseAfterSuppressedWarning(): void
    {
        $protocol = 'failfopen' . getmypid();
        stream_wrapper_register($protocol, SilentFailStreamWrapper::class);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Failed to open a file "' . $protocol . '://x". ');
            File::open($protocol . '://x', 'r');
        } finally {
            stream_wrapper_unregister($protocol);
        }
    }

    public function testOpenThrowsWithHandlerMessage(): void
    {
        $protocol = 'failfopenhandler' . getmypid();
        stream_wrapper_register($protocol, FailStreamWrapper::class);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/^Failed to open a file/');
            File::open($protocol . '://x', 'r');
        } finally {
            stream_wrapper_unregister($protocol);
        }
    }

    public function testCopyThrowsWhenCopyFails(): void
    {
        $dir = $this->testFilePath . '/copy-fail';
        mkdir($dir);
        $source = $dir . '/source.txt';
        file_put_contents($source, 'content');
        $destDir = $dir . '/dest';
        mkdir($destDir);
        chmod($destDir, 0555);

        set_error_handler(static fn(): bool => true);
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Failed to copy the file.');
            File::copy($source, $destDir . '/target.txt');
        } finally {
            restore_error_handler();
            chmod($destDir, 0755);
        }
    }

    public function testCopyThrowsWhenChmodFails(): void
    {
        $dir = $this->testFilePath . '/copy-chmod-fail';
        mkdir($dir);
        $source = $dir . '/source.txt';
        file_put_contents($source, 'content');

        $protocol = 'chmodfail' . getmypid();
        stream_wrapper_register($protocol, ChmodFailStreamWrapper::class);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/^Unable to set mode/');
            File::copy($source, $protocol . '://target.txt', ['fileMode' => 0644]);
        } finally {
            stream_wrapper_unregister($protocol);
        }
    }
}
