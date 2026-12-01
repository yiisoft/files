<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests\Support;

final class SilentFailStreamWrapper
{
    /** @var resource|null */
    public $context;

    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool
    {
        return false;
    }

    public function url_stat(string $path, int $flags): array|false
    {
        return false;
    }
}
