<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

/** An action as the browser learns it from the status (X-01): integration, action, items, texts. */
final readonly class IntegrationAction implements \JsonSerializable
{
    public function __construct(public string $integration, public ActionDescription $action) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'integration' => $this->integration,
            'id' => $this->action->id,
            'layer' => $this->action->layer,
            'kind' => $this->action->kind,
            'label' => $this->action->label,
        ] + ($this->action->confirmLabel === null ? [] : ['confirmLabel' => $this->action->confirmLabel]);
    }
}
