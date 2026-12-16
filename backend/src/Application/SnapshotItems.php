<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Model\Decoded;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Port\SnapshotReader;
use CommonSight\Port\StateReader;

/** Finds an item in the current snapshot of its layer and scope (X-05): what an action is about comes only from here. */
final class SnapshotItems
{
    public function __construct(private readonly StateReader $states, private readonly SnapshotReader $snapshots) {}

    public function find(LayerId $layer, Scope $scope, string $itemId): ?Decoded
    {
        $state = $this->states->read($layer, $scope);
        $json = $state?->file === null ? null : $this->snapshots->read($state->file);
        if ($json === null) {
            return null;
        }
        foreach (Decoded::of(json_decode($json, true))->get('items')->list() as $item) {
            if ($item->get('id')->string() === $itemId) {
                return $item;
            }
        }

        return null;
    }
}
