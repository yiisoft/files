<p align="center">
    <a href="https://github.com/yiisoft" target="_blank">
        <img src="https://yiisoft.github.io/docs/images/yii_logo.svg" height="100px" alt="Yii">
    </a>
    <h1 align="center">Yii Files</h1>
    <br>
</p>

[![Latest Stable Version](https://poser.pugx.org/yiisoft/files/v)](https://packagist.org/packages/yiisoft/files)
[![Total Downloads](https://poser.pugx.org/yiisoft/files/downloads)](https://packagist.org/packages/yiisoft/files)
[![Build status](https://github.com/yiisoft/files/actions/workflows/build.yml/badge.svg)](https://github.com/yiisoft/files/actions/workflows/build.yml)
[![Code Coverage](https://codecov.io/gh/yiisoft/files/graph/badge.svg?token=LpKH0C8PYc)](https://codecov.io/gh/yiisoft/files)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fyiisoft%2Ffiles%2Fmaster)](https://dashboard.stryker-mutator.io/reports/github.com/yiisoft/files/master)
[![static analysis](https://github.com/yiisoft/files/workflows/static%20analysis/badge.svg)](https://github.com/yiisoft/files/actions?query=workflow%3A%22static+analysis%22)

The package provides useful methods to manage files and directories.

## Requirements

- PHP 8.0 - 8.6.

## Installation

The package could be installed with [Composer](https://getcomposer.org):

```shell
composer require yiisoft/files
```

## Usage

The package provides focused static APIs for common filesystem tasks:

- `Path` - path normalization.
- `File` - file operations.
- `Directory` - directory operations.
- `Finder` - searching files/directories and getting last modified time.

`FileHelper` is still available as a legacy API.

### Paths

Normalize a path:

```php
use Yiisoft\Files\Path;

$path = '/home/samdark/./test/..///dev\yii/';
echo Path::normalize($path);
// outputs:
// /home/samdark/dev/yii
```

### Files

Open a file. Same as PHP's `fopen()` but throws exceptions:

```php
use Yiisoft\Files\File;

$handler = File::open('/path/to/file', 'rb');
```

Copy a file:

```php
use Yiisoft\Files\File;

$source = '/path/to/file';
$destination = '/path/to/destination';
File::copy($source, $destination);
```

Additional options can be passed as the third argument, such as `beforeCopy`, `afterCopy`, `dirMode`, and `fileMode`.
Check the method phpdoc for the full list of options.

### Directories

Ensure a directory exists:

```php
use Yiisoft\Files\Directory;

$directory = '/path/to/dir';
Directory::ensure($directory);
```

Ensure a directory exists, and permission specified is set:

```php
use Yiisoft\Files\Directory;

$directory = '/path/to/dir';
Directory::ensure($directory, 0775);
```

Remove a directory:

```php
use Yiisoft\Files\Directory;

$directory = '/path/to/dir';
Directory::remove($directory);
```

Clear directory contents without removing the directory itself:

```php
use Yiisoft\Files\Directory;
use Yiisoft\Files\PathMatcher\PathMatcher;

$directory = '/path/to/dir';
Directory::clear($directory, [
    'traverseSymlinks' => false,
    'filter' => (new PathMatcher())
        ->only('**.png', '**.jpg')
        ->except('**/logo.png'),
]);
```

Check if directory is empty:

```php
use Yiisoft\Files\Directory;

$directory = '/path/to/dir';
Directory::isEmpty($directory);
```

Copy a directory:

```php
use Yiisoft\Files\Directory;

$source = '/path/to/source';
$destination = '/path/to/destination';
Directory::copy($source, $destination);
```

Additional options can be passed as the third argument, such as `filter`, `recursive`, `copyEmptyDirectories`, `beforeCopy`, and `afterCopy`.
Check the method phpdoc for the full list of options.

Remove a file or symlink:

```php
use Yiisoft\Files\Directory;

$file = '/path/to/file.txt';
Directory::unlink($file);
```

### Finder

Search for files:

```php
use Yiisoft\Files\Finder;
use Yiisoft\Files\PathMatcher\PathMatcher;

$files = Finder::files('/path/to/where/to/search', [
    'filter' => (new PathMatcher())
        ->only('**.png', '**.jpg')
        ->except('**/logo.png'),
]);
```

Search for directories:

```php
use Yiisoft\Files\Finder;
use Yiisoft\Files\PathMatcher\PathMatcher;

$directories = Finder::directories('/path/to/where/to/search', [
    'filter' => (new PathMatcher())->except('**meta'),
]);
```

Get the last modified time for files/directories:

```php
use Yiisoft\Files\Finder;

$directory = '/path/to/dir';
$time = Finder::lastModifiedTime($directory);
```

This method differs from PHP's `filemtime()` because it scans a directory and selects the latest modification time from all files.

### Path matchers

A `PathMatcherInterface` can be passed by `filter` key in the `options` argument of a method.
Both `PathMatcher` and `CompositeMatcher` implement the `PathMatcherInterface`. `CompositeMatcher` allows
using a list of `PathMatcherInterface` sequentially.

Pattern matching is based on `yiisoft/strings` package [and is described in its readme](https://github.com/yiisoft/strings#wildcardpattern-usage).

### FileHelper (legacy)

`FileHelper` remains available for backward compatibility. New code should prefer `Path`, `File`, `Directory`, and `Finder`.

## Documentation

- [Internals](docs/internals.md)

If you need help or have a question, the [Yii Forum](https://forum.yiiframework.com/c/yii-3-0/63) is a good place for that.
You may also check out other [Yii Community Resources](https://www.yiiframework.com/community).

## License

The Yii Files is free software. It is released under the terms of the BSD License.
Please see [`LICENSE`](./LICENSE.md) for more information.

Maintained by [Yii Software](https://www.yiiframework.com/).

## Support the project

[![Open Collective](https://img.shields.io/badge/Open%20Collective-sponsor-7eadf1?logo=open%20collective&logoColor=7eadf1&labelColor=555555)](https://opencollective.com/yiisoft)

## Follow updates

[![Official website](https://img.shields.io/badge/Powered_by-Yii_Framework-green.svg?style=flat)](https://www.yiiframework.com/)
[![Twitter](https://img.shields.io/badge/twitter-follow-1DA1F2?logo=twitter&logoColor=1DA1F2&labelColor=555555?style=flat)](https://twitter.com/yiiframework)
[![Telegram](https://img.shields.io/badge/telegram-join-1DA1F2?style=flat&logo=telegram)](https://t.me/yii3en)
[![Facebook](https://img.shields.io/badge/facebook-join-1DA1F2?style=flat&logo=facebook&logoColor=ffffff)](https://www.facebook.com/groups/yiitalk)
[![Slack](https://img.shields.io/badge/slack-join-1DA1F2?style=flat&logo=slack)](https://yiiframework.com/go/slack)
