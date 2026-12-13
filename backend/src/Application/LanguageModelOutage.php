<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Model\Notify\Outage;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\LanguageModelStateStore;

/**
 * The configured language model as an outage (F-23): it counts as failing after two failed requests in a row, a
 * reached limit of the day included; it is resolved with the next success.
 */
final class LanguageModelOutage implements OutageProbe
{
    public const KEY = 'language-model';
    private const MIN_FAILURES = 2;

    public function __construct(private readonly LanguageModelStateStore $state, private readonly string $label) {}

    public function outage(UtcInstant $now): ?Outage
    {
        $state = $this->state->read();
        if ($state->consecutiveFailures < self::MIN_FAILURES || $state->lastFailure === null) {
            return null;
        }

        return new Outage(self::KEY, $this->label, '', $state->lastFailure, $state->lastSuccessAt, $state->consecutiveFailures, $now);
    }
}
