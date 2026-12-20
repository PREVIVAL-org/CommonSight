<?php

declare(strict_types=1);

namespace CommonSight\Domain\Action;

use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;

/** What the browser asks for the cards of a list (X-10): the states of one action for several items of one scope. */
final readonly class StatesCall
{
    /** At most this many items per request (X-10); the browser splits a longer list. */
    public const MAX_ITEMS = 50;

    /** @param non-empty-list<string> $itemIds */
    public function __construct(
        public string $action,
        public LayerId $layer,
        public Scope $scope,
        public array $itemIds,
    ) {}
}
