<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

/** Who an integration is: its id (the folder name, the key in `integrations`), its name and its actions (X-01). */
final readonly class IntegrationDescription
{
    /** @param list<ActionDescription> $actions */
    public function __construct(public string $id, public string $name, public array $actions)
    {
        if (preg_match('/^[a-z][a-z0-9-]{1,30}$/', $id) !== 1 || trim($name) === '' || $actions === []) {
            throw new \InvalidArgumentException('Invalid integration: ' . $id);
        }
        $ids = array_map(static fn(ActionDescription $a): string => $a->id, $actions);
        if (count(array_unique($ids)) !== count($ids)) {
            throw new \InvalidArgumentException('Integration ' . $id . ': action ids must be unique');
        }
    }
}
