<?php

declare(strict_types=1);

namespace Yiisoft\Files;

use InvalidArgumentException;
use RuntimeException;

use function chmod;
use function copy;
use function dirname;
use function fopen;
use function is_dir;
use function is_file;
use function restore_error_handler;
use function set_error_handler;
use function sprintf;

final class File
{
    /**
     * Opens a file or URL.
     *
     * This method is similar to the PHP {@see fopen()} function, except that it suppresses the {@see E_WARNING}
     * level error and throws the {@see RuntimeException} exception if it can't open the file.
     *
     * @param string $filename The file or URL.
     * @param string $mode The type of access.
     * @param bool $useIncludePath Whether to search for a file in the include path.
     * @param resource|null $context The stream context or `null`.
     *
     * @throws RuntimeException If the file could not be opened.
     *
     * @return resource The file pointer resource.
     */
    public static function open(string $filename, string $mode, bool $useIncludePath = false, $context = null)
    {
        set_error_handler(static function (int $errorNumber, string $errorString) use ($filename): bool {
            throw new RuntimeException(
                sprintf('Failed to open a file "%s". ', $filename) . $errorString,
                $errorNumber,
            );
        });
        try {
            $filePointer = fopen($filename, $mode, $useIncludePath, $context);
        } finally {
            restore_error_handler();
        }

        if ($filePointer === false) {
            throw new RuntimeException(sprintf('Failed to open a file "%s". ', $filename));
        }

        return $filePointer;
    }

    /**
     * Copies files with some options.
     *
     * - dirMode: integer or null, the permission to be set for newly copied directories. Defaults to null.
     *   When null - directory will be not created
     * - fileMode: integer, the permission to be set for newly copied files. Defaults to the current environment
     *   setting.
     * - beforeCopy: callback, a PHP callback that is called before copying file. If the callback
     *   returns false, the copy operation for file will be cancelled. The signature of the
     *   callback should be: `function ($from, $to)`, where `$from` is the file to be copied from,
     *   while `$to` is the copy target.
     * - afterCopy: callback, a PHP callback that is called after file if successfully copied.
     *   The signature of the callback should be: `function ($from, $to)`, where `$from` is the file
     *   copied from, while `$to` is the copy target.
     *
     * @param string $source The source file
     * @param string $destination The destination filename
     *
     * @param array{
     *   dirMode?: int,
     *   fileMode?: int,
     *   beforeCopy?: callable,
     *   afterCopy?: callable,
     * } $options
     */
    public static function copy(string $source, string $destination, array $options = []): void
    {
        if (!is_file($source)) {
            throw new InvalidArgumentException('Argument $source must be an existing file.');
        }

        if (self::processCallback($options['beforeCopy'] ?? null, $source, $destination) === false) {
            return;
        }

        $dirname = dirname($destination);
        $dirMode = $options['dirMode'] ?? 0755;
        $fileMode = $options['fileMode'] ?? null;

        if (!is_dir($dirname)) {
            Directory::ensure($dirname, $dirMode);
        }

        if (!copy($source, $destination)) {
            throw new RuntimeException('Failed to copy the file.');
        }

        if ($fileMode !== null && !chmod($destination, $fileMode)) {
            throw new RuntimeException(sprintf('Unable to set mode "%s" for "%s".', $fileMode, $destination));
        }

        self::processCallback($options['afterCopy'] ?? null, $source, $destination);
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function processCallback(?callable $callback, mixed ...$arguments): mixed
    {
        return $callback ? $callback(...$arguments) : null;
    }
}
