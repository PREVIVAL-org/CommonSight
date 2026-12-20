<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

/**
 * One paragraph of the first post: plain text, optionally followed by a link (the forum package escapes both). Without
 * an address the text of the link stays as plain text. `label` names the beginning of the text that is the label of a
 * field ("Warnstufe:"): the forum package writes it in bold (X-WT-15), a package that does not know it posts the same
 * text without bold.
 */
final readonly class Paragraph implements \JsonSerializable
{
    public function __construct(
        public string $text,
        public ?string $linkText = null,
        public ?string $href = null,
        public ?string $label = null,
    ) {}

    /** A field on one line: "Warnstufe: Gelb". */
    public static function field(string $label, string $value): self
    {
        return new self($label . ' ' . $value, label: $label);
    }

    /** A field with its texts below the label, each on a line of its own: "Warninhalt:" and the texts. */
    public static function block(string $label, string ...$texts): self
    {
        return new self(implode("\n", [$label, ...$texts]), label: $label);
    }

    /** A field whose value is a link: "Originalquelle: " and the name of the source, linked where it has an address. */
    public static function linked(string $label, string $linkText, ?string $href): self
    {
        return new self($label . ' ', $linkText, $href, $label);
    }

    /** How the paragraph reads in the preview and in the post: the text and the text of its link. */
    public function line(): string
    {
        return $this->text . (string) $this->linkText;
    }

    /** @return array{text: string, link?: array{text: string, href: string}, label?: string} */
    public function jsonSerialize(): array
    {
        $paragraph = $this->href === null
            ? ['text' => $this->line()]
            : ['text' => $this->text, 'link' => ['text' => (string) $this->linkText, 'href' => $this->href]];

        return $this->label === null ? $paragraph : $paragraph + ['label' => $this->label];
    }
}
