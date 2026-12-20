<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

/** The thread as it will be posted (X-WT-05, X-WT-06, X-WT-11, X-WT-12) and as the dialog shows it, as plain text (X-WT-07). */
final readonly class ThreadDraft
{
    /** @param list<Paragraph> $paragraphs */
    public function __construct(public string $title, public array $paragraphs) {}

    /** @return list<string> */
    public function lines(): array
    {
        return array_map(static fn(Paragraph $paragraph): string => $paragraph->line(), $this->paragraphs);
    }
}
