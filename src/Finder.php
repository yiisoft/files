<?php

declare(strict_types=1);

namespace Yiisoft\Files;

use FilesystemIterator;
use InvalidArgumentException;
use LogicException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Yiisoft\Files\PathMatcher\PathMatcherInterface;

use function array_key_exists;
use function closedir;
use function filemtime;
use function get_debug_type;
use function is_file;
use function is_string;
use function readdir;

final class Finder
{
    /**
     * Returns the last modification time for the given paths.
     *
     * If the path is a directory, any nested files/directories will be checked as well.
     *
     * @param RecursiveDirectoryIterator|string ...$paths The directories to be checked.
     *
     * @throws LogicException If path is not set.
     *
     * @return int|null Unix timestamp representing the last modification time.
     */
    public static function lastModifiedTime(string|RecursiveDirectoryIterator ...$paths): ?int
    {
        if (empty($paths)) {
            throw new LogicException('Path is required.');
        }

        $time = null;

        foreach ($paths as $path) {
            if (is_string($path)) {
                $timestamp = self::modifiedTime($path);

                if ($timestamp > $time) {
                    $time = $timestamp;
                }

                if (is_file($path)) {
                    continue;
                }

                $path = new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS);
            }

            /** @var iterable<string, string> $iterator */
            $iterator = new RecursiveIteratorIterator(
                $path,
                RecursiveIteratorIterator::SELF_FIRST,
            );

            foreach ($iterator as $path => $_info) {
                $timestamp = self::modifiedTime($path);

                if ($timestamp > $time) {
                    $time = $timestamp;
                }
            }
        }

        return $time;
    }

    /**
     * Returns the files found under the specified directory and subdirectories.
     *
     * @param string $directory The directory under which the files will be looked for.
     * @param array{
     *   filter?: PathMatcherInterface,
     *   recursive?: bool,
     * } $options Options for file searching. Valid options are:
     *
     * - filter: a filter to apply while looked files. It should be an instance of {@see PathMatcherInterface}.
     * - recursive: boolean, whether the files under the subdirectories should also be looked for. Defaults to `true`.
     *
     * @throws InvalidArgumentException If the directory is invalid.
     *
     * @return string[] Files found under the directory specified, in no particular order.
     * Ordering depends on the files system used.
     */
    public static function files(string $directory, array $options = []): array
    {
        $filter = self::getFilter($options);
        $recursive = !array_key_exists('recursive', $options) || $options['recursive'];

        $directory = Path::normalize($directory);

        $result = [];

        $handle = Directory::open($directory);
        while (false !== $file = readdir($handle)) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $path = $directory . '/' . $file;

            if (is_file($path)) {
                if ($filter === null || $filter->match($path)) {
                    $result[] = $path;
                }
                continue;
            }

            if ($recursive) {
                $result = array_merge($result, self::files($path, $options));
            }
        }
        closedir($handle);

        return $result;
    }

    /**
     * Returns the directories found under the specified directory and subdirectories.
     *
     * @param string $directory The directory under which the files will be looked for.
     * @param array{
     *   filter?: PathMatcherInterface,
     *   recursive?: bool,
     * } $options Options for directory searching. Valid options are:
     *
     * - filter: a filter to apply while looked directories. It should be an instance of {@see PathMatcherInterface}.
     * - recursive: boolean, whether the subdirectories should also be looked for. Defaults to `true`.
     *
     * @throws InvalidArgumentException If the directory is invalid.
     *
     * @return string[] Directories found under the directory specified, in no particular order.
     * Ordering depends on the file system used.
     */
    public static function directories(string $directory, array $options = []): array
    {
        $filter = self::getFilter($options);
        $recursive = !array_key_exists('recursive', $options) || $options['recursive'];
        $directory = Path::normalize($directory);

        $result = [];

        $handle = Directory::open($directory);
        while (false !== $file = readdir($handle)) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $path = $directory . '/' . $file;
            if (is_file($path)) {
                continue;
            }

            if ($filter === null || $filter->match($path)) {
                $result[] = $path;
            }

            if ($recursive) {
                $result = array_merge($result, self::directories($path, $options));
            }
        }
        closedir($handle);

        return $result;
    }

    /**
     * @see https://www.php.net/manual/function.filemtime.php
     */
    private static function modifiedTime(string $path): ?int
    {
        $timestamp = @filemtime($path);
        return $timestamp === false ? null : $timestamp;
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
