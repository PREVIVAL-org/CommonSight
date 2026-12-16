<?php

declare(strict_types=1);

namespace CommonSight\Domain\Action;

use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;

/** What the browser asks of an action (X-05): which action for which item. Nothing else is taken. */
final readonly class ActionCall
{
    public function __construct(
        public string $action,
        public LayerId $layer,
        public Scope $scope,
        public string $itemId,
    ) {}
}
