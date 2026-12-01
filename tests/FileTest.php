<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests;

use RuntimeException;
use Yiisoft\Files\File;

final class FileTest extends FileSystemTestCase
{
    public function testOpenWithFile(): void
    {
        $resource = File::open(tempnam($this->testFilePath, 'test'), 'rb', true);
        $this->assertIsResource($resource);
        fclose($resource);
    }

    public function testOpenWithUrl(): void
    {
        $resource = File::open('php://output', 'wb');
        $this->assertIsResource($resource);
        fclose($resource);
    }

    public function testOpenException(): void
    {
        $this->expectException(RuntimeException::class);
        File::open('invalid://uri', 'rb');
    }
}
