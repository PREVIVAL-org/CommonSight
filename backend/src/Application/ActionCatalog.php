<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\Integration;
use CommonSight\Sdk\Integration\IntegrationAction;

/** The actions of the active integrations, each with its integration (X-01). Action ids are unique across them. */
final class ActionCatalog
{
    /**
     * @param array<string, array{ActionDescription, Integration}> $actions by action id
     * @param array<string, string> $owners integration id by action id
     */
    private function __construct(private readonly array $actions, private readonly array $owners) {}

    /**
     * @param array<string, array{list<ActionDescription>, Integration}> $integrations by integration id
     * @throws \InvalidArgumentException when two integrations name the same action
     */
    public static function of(array $integrations): self
    {
        $actions = [];
        $owners = [];
        foreach ($integrations as $id => [$descriptions, $integration]) {
            foreach ($descriptions as $description) {
                if (isset($actions[$description->id])) {
                    throw new \InvalidArgumentException(sprintf('action %s of %s is also an action of %s', $description->id, $id, $owners[$description->id]));
                }
                $actions[$description->id] = [$description, $integration];
                $owners[$description->id] = $id;
            }
        }

        return new self($actions, $owners);
    }

    public static function none(): self
    {
        return new self([], []);
    }

    public function isEmpty(): bool
    {
        return $this->actions === [];
    }

    /** @return array{string, ActionDescription, Integration}|null integration id, description, integration */
    public function find(string $action): ?array
    {
        return isset($this->actions[$action]) ? [$this->owners[$action], ...$this->actions[$action]] : null;
    }

    /** @return list<IntegrationAction> */
    public function descriptions(): array
    {
        return array_values(array_map(fn(string $id): IntegrationAction => new IntegrationAction($this->owners[$id], $this->actions[$id][0]), array_keys($this->actions)));
    }
}
