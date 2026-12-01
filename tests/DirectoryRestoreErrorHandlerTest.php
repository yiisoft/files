<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;
use Yiisoft\Files\Directory;
use Yiisoft\Files\Tests\Support\StubErrorHandler;

final class DirectoryRestoreErrorHandlerTest extends TestCase
{
    private StubErrorHandler $errorHandler;

    protected function setUp(): void
    {
        $this->errorHandler = new StubErrorHandler();
        set_error_handler($this->errorHandler);
    }

    protected function tearDown(): void
    {
        restore_error_handler();
    }

    public function testEnsure(): void
    {
        $fn = function () {
            try {
                Directory::ensure((new ReflectionClass($this))->getFileName());
            } catch (RuntimeException) {
                return 42;
            }
            return 0;
        };

        $result = $fn();
        $this->assertSame(42, $result);
        $this->assertErrorHandler();
    }

    public function testUnlink(): void
    {
        $fn = function () {
            try {
                Directory::unlink(__DIR__ . '/non-exist-file');
            } catch (RuntimeException) {
                return 42;
            }
            return 0;
        };

        $result = $fn();
        $this->assertSame(42, $result);
        $this->assertErrorHandler();
    }

    private function assertErrorHandler(): void
    {
        $errorHandler = set_error_handler(null);
        restore_error_handler();
        $this->assertSame($this->errorHandler, $errorHandler);
    }
}
