<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

/**
 * One paragraph of the first post: plain text, optionally followed by a link (the forum package escapes both). Without
 * an address the text of the link stays as plain text.
 */
final readonly class Paragraph implements \JsonSerializable
{
    public function __construct(public string $text, public ?string $linkText = null, public ?string $href = null) {}

    /** How the paragraph reads in the preview and in the post: the text and the text of its link. */
    public function line(): string
    {
        return $this->text . (string) $this->linkText;
    }

    /** @return array{text: string, link?: array{text: string, href: string}} */
    public function jsonSerialize(): array
    {
        return $this->href === null
            ? ['text' => $this->line()]
            : ['text' => $this->text, 'link' => ['text' => (string) $this->linkText, 'href' => $this->href]];
    }
}
