<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\Support\AppTestCase;
use League\Flysystem\FilesystemOperator;

final class StorageTest extends AppTestCase
{
    public function testDefaultStorageWritesReadsAndDeletes(): void
    {
        $storage = static::getContainer()->get('default.storage');
        self::assertInstanceOf(FilesystemOperator::class, $storage);

        $path = 'tests/'.bin2hex(random_bytes(8)).'.txt';
        $storage->write($path, 'conteudo');

        self::assertTrue($storage->fileExists($path));
        self::assertSame('conteudo', $storage->read($path));

        $storage->delete($path);
        self::assertFalse($storage->fileExists($path));
    }
}
