<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Infrastructure\Storage\StorageError;
use CommonSight\Port\PluginStore;

/** Store of a plugin that fails like a file store without permission: on read, on write or on both. */
final class FailingPluginStore implements PluginStore
{
    public function __construct(private readonly bool $read, private readonly bool $write) {}

    public function read(string $key): ?string
    {
        if ($this->read) {
            throw new StorageError('Cannot read file cache/plugins/news-test/' . $key . '.json');
        }

        return null;
    }

    public function write(string $key, string $value, ?int $ttlSec = null): void
    {
        if ($this->write) {
            throw new StorageError('Cannot write file cache/plugins/news-test/' . $key . '.json');
        }
    }

    public function delete(string $key): void {}
}
