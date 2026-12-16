<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

use CommonSight\Model\Decoded;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;

/**
 * What an action is about: the item from the current snapshot of the core (X-05), and the request it comes with.
 * CommonSight knows no identity of the visitor (X-06): an integration that needs to know who acts learns it itself,
 * e.g. from a session cookie of its own system.
 */
final readonly class ActionSubject
{
    public function __construct(
        public LayerId $layer,
        public Scope $scope,
        /** the item as in the snapshot (contract: item.schema.json) */
        public Decoded $item,
        /** @var array<string, string> the cookies of the request, by name */
        public array $cookies,
        /** the address of the start page, e.g. for a link back */
        public string $pageUrl,
    ) {}
}
