<?php

declare(strict_types=1);

namespace Yiisoft\Files;

use FilesystemIterator;
use InvalidArgumentException;
use RuntimeException;
use Yiisoft\Files\PathMatcher\PathMatcherInterface;

use function array_key_exists;
use function chmod;
use function closedir;
use function file_exists;
use function get_debug_type;
use function is_dir;
use function is_file;
use function is_link;
use function is_writable;
use function mkdir;
use function opendir;
use function readdir;
use function restore_error_handler;
use function rmdir;
use function set_error_handler;
use function sprintf;
use function str_starts_with;
use function unlink;

use const DIRECTORY_SEPARATOR;

final class Directory
{
    /**
     * Open directory handle.
     *
     * @param string $directory Path to directory.
     *
     * @return resource
     *@throws InvalidArgumentException if argument is not a directory.
     *
     * @throws RuntimeException if unable to open directory.
     */
    public static function open(string $directory)
    {
        if (!file_exists($directory)) {
            throw new InvalidArgumentException("\"$directory\" does not exist.");
        }

        if (!is_dir($directory)) {
            throw new InvalidArgumentException("\"$directory\" is not a directory.");
        }

        set_error_handler(static function (int $errorNumber, string $errorString) use ($directory): bool {
            throw new RuntimeException(
                sprintf('Unable to open directory "%s". ', $directory) . $errorString,
                $errorNumber,
            );
        });

        try {
            $handle = opendir($directory);
            if ($handle === false) {
                throw new RuntimeException(sprintf('Unable to open directory "%s". ', $directory));
            }
        } finally {
            restore_error_handler();
        }

        return $handle;
    }

    /**
     * Ensures directory exists and has specific permissions.
     *
     * This method is similar to the PHP {@see mkdir()} function with some differences:
     *
     * - It does not fail if directory already exists.
     * - It uses {@see chmod()} to set the permission of the created directory in order to avoid the impact
     *   of the `umask` setting.
     * - It throws exceptions instead of returning false and emitting {@see E_WARNING}.
     *
     * @param string $path Path of the directory to be created.
     * @param int $mode The permission to be set for the created directory.
     */
    public static function ensure(string $path, int $mode = 0775): void
    {
        $path = Path::normalize($path);

        if (!is_dir($path)) {
            set_error_handler(static function (int $errorNumber, string $errorString) use ($path): bool {
                // Handle race condition.
                // See https://github.com/kalessil/phpinspectionsea/blob/master/docs/probable-bugs.md#mkdir-race-condition
                if (!is_dir($path)) {
                    throw new RuntimeException(
                        sprintf('Failed to create directory "%s". ', $path) . $errorString,
                        $errorNumber,
                    );
                }
                return true;
            });

            try {
                mkdir($path, $mode, true);
            } finally {
                restore_error_handler();
            }
        }

        if (!chmod($path, $mode)) {
            throw new RuntimeException(sprintf('Unable to set mode "%s" for "%s".', $mode, $path));
        }
    }

    /**
     * Removes a directory (and all its content) recursively. Does nothing if directory does not exist.
     *
     * @param string $directory The directory to be deleted recursively.
     * @param array{
     *     traverseSymlinks?:bool,
     * } $options Options for directory remove. Valid options are:
     *
     * - traverseSymlinks: boolean, whether symlinks to the directories should be traversed too.
     *   Defaults to `false`, meaning the content of the symlinked directory would not be deleted.
     *   Only symlink would be removed in that default case.
     *
     * @throw RuntimeException When unable to remove directory.
     */
    public static function remove(string $directory, array $options = []): void
    {
        if (!file_exists($directory)) {
            return;
        }

        self::clear(
            $directory,
            ['traverseSymlinks' => $options['traverseSymlinks'] ?? false],
        );

        self::removeLinkOrEmpty($directory);
    }

    /**
     * Clears all directory content.
     *
     * @param string $directory The directory to be cleared.
     * @param array{
     *     traverseSymlinks?:bool,
     *     filter?:PathMatcherInterface
     * } $options Options for directory clear. Valid options are:
     *
     * - traverseSymlinks: boolean, whether symlinks to the directories should be traversed too.
     *   Defaults to `false`, meaning the content of the symlinked directory would not be deleted.
     *   Only symlink would be removed in that default case.
     * - filter: a filter to apply while deleting files. It should be an instance of {@see PathMatcherInterface}.
     *
     * @throws RuntimeException if unable to open directory.
     */
    public static function clear(string $directory, array $options = []): void
    {
        $filter = self::getFilter($options);
        $handle = self::open($directory);
        if (!empty($options['traverseSymlinks']) || !is_link($directory)) {
            while (($file = readdir($handle)) !== false) {
                if ($file === '.' || $file === '..') {
                    continue;
                }

                $path = $directory . '/' . $file;

                if ($filter === null || $filter->match($path)) {
                    if (is_dir($path)) {
                        self::clear($path, $options);
                        if (is_link($path) || self::isEmpty($path)) {
                            self::removeLinkOrEmpty($path);
                        }
                    } else {
                        self::unlink($path);
                    }
                }
            }
            closedir($handle);
        }
    }

    /**
     * Removes a link or an empty directory.
     *
     * @param string $directory The empty directory or the link to be deleted.
     *
     * @throw RuntimeException When unable to remove directory or link.
     */
    private static function removeLinkOrEmpty(string $directory): void
    {
        if (is_link($directory)) {
            self::unlink($directory);
        } else {
            set_error_handler(static function (int $errorNumber, string $errorString) use ($directory): bool {
                throw new RuntimeException(
                    sprintf('Failed to remove directory "%s". ', $directory) . $errorString,
                    $errorNumber,
                );
            });
            try {
                rmdir($directory);
            } finally {
                restore_error_handler();
            }
        }
    }

    /**
     * Copies a whole directory as another one.
     *
     * The files and subdirectories will also be copied over.
     *
     * @param string $source The source directory.
     * @param string $destination The destination directory.
     * @param array{
     *   dirMode?: int,
     *   fileMode?: int,
     *   filter?: PathMatcherInterface,
     *   recursive?: bool,
     *   beforeCopy?: callable,
     *   afterCopy?: callable,
     *   copyEmptyDirectories?: bool,
     * } $options Options for directory copy. Valid options are:
     *
     * - dirMode: integer, the permission to be set for newly copied directories. Defaults to 0775.
     * - fileMode: integer, the permission to be set for newly copied files. Defaults to the current environment
     *   setting.
     * - filter: a filter to apply while copying files. It should be an instance of {@see PathMatcherInterface}.
     * - recursive: boolean, whether the files under the subdirectories should also be copied. Defaults to true.
     * - beforeCopy: callback, a PHP callback that is called before copying each subdirectory or file. If the callback
     *   returns false, the copy operation for the subdirectory or file will be cancelled. The signature of the
     *   callback should be: `function ($from, $to)`, where `$from` is the subdirectory or file to be copied from,
     *   while `$to` is the copy target.
     * - afterCopy: callback, a PHP callback that is called after each subdirectory or file is successfully copied.
     *   The signature of the callback should be: `function ($from, $to)`, where `$from` is the subdirectory or file
     *   copied from, while `$to` is the copy target.
     * - copyEmptyDirectories: boolean, whether to copy empty directories. Set this to false to avoid creating
     *   directories that do not contain files. This affects directories that do not contain files initially as well as
     *   directories that do not contain files at the target destination because files have been filtered via `only` or
     *   `except`. Defaults to true.
     *
     * @throws RuntimeException if unable to open directory
     */
    public static function copy(string $source, string $destination, array $options = []): void
    {
        $source = Path::normalize($source);
        $destination = Path::normalize($destination);

        self::assertNotSelfDirectory($source, $destination);

        if (self::processCallback($options['beforeCopy'] ?? null, $source, $destination) === false) {
            return;
        }

        $filter = self::getFilter($options);
        $recursive = !array_key_exists('recursive', $options) || $options['recursive'];
        $copyEmptyDirectories = !array_key_exists('copyEmptyDirectories', $options) || $options['copyEmptyDirectories'];

        $options['dirMode'] ??= 0755;

        if ($copyEmptyDirectories && !is_dir($destination)) {
            self::ensure($destination, $options['dirMode']);
        }

        $handle = self::open($source);

        while (($file = readdir($handle)) !== false) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $from = $source . '/' . $file;
            $to = $destination . '/' . $file;

            if ($filter === null || $filter->match($from)) {
                if (is_file($from)) {
                    File::copy($from, $to, $options);
                } elseif ($recursive) {
                    self::copy($from, $to, $options);
                }
            }
        }

        closedir($handle);

        self::processCallback($options['afterCopy'] ?? null, $source, $destination);
    }

    /**
     * Tells whether the path is an empty directory.
     *
     * @param string $path Path to check for being an empty directory.
     */
    public static function isEmpty(string $path): bool
    {
        if (!is_dir($path)) {
            return false;
        }

        return !(new FilesystemIterator($path))->valid();
    }

    /**
     * Removes a file or symlink in a cross-platform way.
     *
     * @param string $path Path to unlink.
     */
    public static function unlink(string $path): void
    {
        set_error_handler(static function (int $errorNumber, string $errorString) use ($path): bool {
            throw new RuntimeException(
                sprintf('Failed to unlink "%s". ', $path) . $errorString,
                $errorNumber,
            );
        });

        try {
            if (!self::isWindows()) {
                unlink($path);
                return;
            }

            if (is_link($path)) {
                try {
                    unlink($path);
                } catch (RuntimeException) {
                    rmdir($path);
                }
                return;
            }

            if (file_exists($path) && !is_writable($path)) {
                chmod($path, 0777);
            }
            unlink($path);
        } finally {
            restore_error_handler();
        }
    }

    private static function isWindows(): bool
    {
        return DIRECTORY_SEPARATOR === '\\';
    }

    /**
     * Assert that destination is not within the source directory.
     *
     * @param string $source Path to source.
     * @param string $destination Path to destination.
     *
     * @throws InvalidArgumentException
     */
    private static function assertNotSelfDirectory(string $source, string $destination): void
    {
        if ($source === $destination || str_starts_with($destination, $source . '/')) {
            throw new InvalidArgumentException('Trying to copy a directory to itself or a subdirectory.');
        }
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function processCallback(?callable $callback, mixed ...$arguments): mixed
    {
        return $callback ? $callback(...$arguments) : null;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function getFilter(array $options): ?PathMatcherInterface
    {
        if (!array_key_exists('filter', $options)) {
            return null;
        }

        if (!$options['filter'] instanceof PathMatcherInterface) {
            $type = get_debug_type($options['filter']);
            throw new InvalidArgumentException(
                sprintf('Filter should be an instance of PathMatcherInterface, %s given.', $type),
            );
        }

        return $options['filter'];
    }
}
