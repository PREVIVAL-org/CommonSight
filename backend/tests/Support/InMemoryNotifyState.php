<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Model\Notify\NotifyState;
use CommonSight\Port\NotifyStateStore;

/** What the operator was last told, in memory. */
final class InMemoryNotifyState implements NotifyStateStore
{
    public ?NotifyState $state = null;

    public function read(): NotifyState
    {
        return $this->state ?? new NotifyState();
    }

    public function write(NotifyState $state): void
    {
        $this->state = $state;
    }
}
