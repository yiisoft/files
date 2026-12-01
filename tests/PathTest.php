<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests;

use Yiisoft\Files\Path;

final class PathTest extends FileSystemTestCase
{
    public function testNormalize(): void
    {
        $this->assertEquals('/a/b', Path::normalize('//a\\b/'));
        $this->assertEquals('/b/c', Path::normalize('/a/../b/c'));
        $this->assertEquals('/c', Path::normalize('/a\\b/../..///c'));
        $this->assertEquals('/c', Path::normalize('/a/.\\b//../../c'));
        $this->assertEquals('c', Path::normalize('/a/.\\b/../..//../c'));
        $this->assertEquals('../c', Path::normalize('//a/.\\b//..//..//../../c'));

        // relative paths
        $this->assertEquals('.', Path::normalize('.'));
        $this->assertEquals('.', Path::normalize('./'));
        $this->assertEquals('a', Path::normalize('.\\a'));
        $this->assertEquals('a/b', Path::normalize('./a\\b'));
        $this->assertEquals('.', Path::normalize('./a\\../'));
        $this->assertEquals('../../a', Path::normalize('../..\\a'));
        $this->assertEquals('../../a', Path::normalize('../..\\a/../a'));
        $this->assertEquals('../../b', Path::normalize('../..\\a/../b'));
        $this->assertEquals('../a', Path::normalize('./..\\a'));
        $this->assertEquals('../a', Path::normalize('././..\\a'));
        $this->assertEquals('../a', Path::normalize('./..\\a/../a'));
        $this->assertEquals('../b', Path::normalize('./..\\a/../b'));

        // Windows file system may have paths for network shares that start with two backslashes. These two backslashes
        // should not be touched.
        // https://msdn.microsoft.com/en-us/library/windows/desktop/aa365247%28v=vs.85%29.aspx
        // https://github.com/yiisoft/yii2/issues/13034
        $this->assertEquals('\\\\server/share/path/file', Path::normalize('\\\\server\share\path\file'));
        $this->assertEquals('\\\\server/share/path/file', Path::normalize('\\\\server\share\path//file'));
    }
}
