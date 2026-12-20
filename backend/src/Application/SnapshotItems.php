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
        return $this->findAll($layer, $scope, [$itemId])[$itemId] ?? null;
    }

    /**
     * The items of these ids that the current snapshot holds, read once (X-10).
     *
     * @param list<string> $itemIds
     * @return array<string, Decoded> by item id, in the order asked; an item that is not there is left out
     */
    public function findAll(LayerId $layer, Scope $scope, array $itemIds): array
    {
        $state = $this->states->read($layer, $scope);
        $json = $state?->file === null ? null : $this->snapshots->read($state->file);
        if ($json === null) {
            return [];
        }
        $wanted = array_fill_keys($itemIds, null);
        foreach (Decoded::of(json_decode($json, true))->get('items')->list() as $item) {
            $id = $item->get('id')->string();
            if ($id !== null && array_key_exists($id, $wanted) && $wanted[$id] === null) {
                $wanted[$id] = $item;
            }
        }

        return array_filter($wanted, static fn(?Decoded $item): bool => $item !== null);
    }
}
