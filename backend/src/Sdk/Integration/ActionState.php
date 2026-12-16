<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

use CommonSight\Model\Msg;

/**
 * State of an action for an item and a visitor (X-03): available, done with its result, or unavailable.
 *
 * The result of a done action (X-04): a confirmation message, a result link (http or https; the core refuses any other
 * as a failure) and its link text, each optional; the texts are keys of the plugin's messages/de.json.
 */
final readonly class ActionState
{
    public const AVAILABLE = 'available';
    public const DONE = 'done';
    public const UNAVAILABLE = 'unavailable';

    private function __construct(
        public string $state,
        public ?string $resultLink,
        public ?Msg $linkText,
        public ?Msg $confirmationMessage,
        /** why carrying out was refused, for the visitor */
        public ?Msg $message,
    ) {}

    public static function available(): self
    {
        return new self(self::AVAILABLE, null, null, null, null);
    }

    public static function done(?string $resultLink = null, ?Msg $linkText = null, ?Msg $confirmationMessage = null): self
    {
        return new self(self::DONE, $resultLink, $linkText, $confirmationMessage, null);
    }

    /** @param Msg|null $message why, for the visitor, when carrying out was refused */
    public static function unavailable(?Msg $message = null): self
    {
        return new self(self::UNAVAILABLE, null, null, null, $message);
    }
}
