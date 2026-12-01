<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests\Support;

final class ChmodFailStreamWrapper
{
    /** @var resource|null */
    public $context;

    /** @var resource|null */
    private $handle;

    private static function path(string $path): string
    {
        return sys_get_temp_dir() . '/chmodfail_' . md5($path);
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool
    {
        $this->handle = fopen(self::path($path), $mode);
        return $this->handle !== false;
    }

    public function stream_write(string $data): int
    {
        return fwrite($this->handle, $data);
    }

    public function stream_read(int $count): string|false
    {
        return fread($this->handle, $count);
    }

    public function stream_eof(): bool
    {
        return feof($this->handle);
    }

    public function stream_stat(): array|false
    {
        return fstat($this->handle);
    }

    public function stream_close(): void
    {
        if (is_resource($this->handle)) {
            fclose($this->handle);
        }
    }

    public function url_stat(string $path, int $flags): array|false
    {
        $real = self::path($path);
        if (file_exists($real)) {
            return stat($real);
        }
        return false;
    }

    public function unlink(string $path): bool
    {
        $real = self::path($path);
        if (file_exists($real)) {
            return unlink($real);
        }
        return false;
    }

    public function stream_metadata(string $path, int $option, mixed $value): bool
    {
        if ($option === STREAM_META_ACCESS) {
            return false;
        }

        return true;
    }
}
