<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

/**
 * What an action will do, as shown in its dialog (X-04): a title and the lines of the text. Not runnable: there is
 * nothing to carry out (e.g. no plugin set up); the dialog then only closes, and the core refuses carrying it out.
 */
final readonly class ActionPreview
{
    /** @param list<string> $lines */
    public function __construct(public string $title, public array $lines, public bool $runnable = true) {}
}
