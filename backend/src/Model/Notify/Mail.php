<?php

declare(strict_types=1);

namespace CommonSight\Model\Notify;

/** A plain-text mail to the operator: subject and body; sender and recipients come from the configuration. */
final readonly class Mail
{
    public function __construct(public string $subject, public string $body) {}
}
