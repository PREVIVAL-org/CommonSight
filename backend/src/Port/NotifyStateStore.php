<?php

declare(strict_types=1);

namespace CommonSight\Port;

use CommonSight\Model\Notify\NotifyState;

/** Remembers what the operator was last told about failing sources. */
interface NotifyStateStore
{
    /** Nothing reported yet if there is no state. */
    public function read(): NotifyState;

    public function write(NotifyState $state): void;
}
