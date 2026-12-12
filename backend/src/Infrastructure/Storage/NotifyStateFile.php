<?php

declare(strict_types=1);

namespace CommonSight\Infrastructure\Storage;

use CommonSight\Model\Decoded;
use CommonSight\Model\Notify\NotifyState;
use CommonSight\Model\Notify\Outage;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\NotifyStateStore;

/** What the operator was last told, in state/notify.json; a missing or unreadable file counts as "nothing told yet". */
final class NotifyStateFile implements NotifyStateStore
{
    public function __construct(private readonly string $stateDir, private readonly AtomicFile $files) {}

    public function read(): NotifyState
    {
        $contents = $this->files->read($this->path());
        if ($contents === null) {
            return new NotifyState();
        }
        try {
            $data = Decoded::of(json_decode($contents, true, 8, JSON_THROW_ON_ERROR));
            $outages = [];
            foreach ($data->get('outages')->list() as $entry) {
                $outage = $this->outage($entry);
                $outages[$outage->key] = $outage;
            }

            return new NotifyState($outages, $this->instant($data->get('mailedAt')));
        } catch (\JsonException|\InvalidArgumentException) {
            return new NotifyState();
        }
    }

    public function write(NotifyState $state): void
    {
        $this->files->write($this->path(), json_encode($state, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    }

    private function outage(Decoded $entry): Outage
    {
        return new Outage(
            $entry->get('key')->string() ?? throw new \InvalidArgumentException('key missing'),
            $entry->get('sourceName')->string() ?? '',
            $entry->get('layer')->string() ?? '',
            $entry->get('reason')->string() ?? '',
            $this->instant($entry->get('since')),
            $entry->get('failures')->int() ?? 0,
            $this->instant($entry->get('reportedAt')) ?? throw new \InvalidArgumentException('reportedAt missing'),
        );
    }

    private function path(): string
    {
        return $this->stateDir . '/notify.json';
    }

    private function instant(Decoded $value): ?UtcInstant
    {
        $iso = $value->string();

        return $iso === null ? null : UtcInstant::fromIso($iso);
    }
}
