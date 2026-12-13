<?php

declare(strict_types=1);

namespace CommonSight\Model\Item;

/** A word of a news text in which a keyword of the assigned topic was found, and the part of the text it is in (Q-NE-07). */
final readonly class NewsMatch implements \JsonSerializable
{
    public const IN_TITLE = 'title';
    public const IN_DESCRIPTION = 'description';

    public function __construct(
        public string $word,
        /** self::IN_TITLE or self::IN_DESCRIPTION */
        public string $in,
    ) {
        if ($word === '' || !in_array($in, [self::IN_TITLE, self::IN_DESCRIPTION], true)) {
            throw new \InvalidArgumentException('Invalid news match: ' . $word . ' in ' . $in);
        }
    }

    /** @return array{word: string, in: string} */
    public function jsonSerialize(): array
    {
        return ['word' => $this->word, 'in' => $this->in];
    }
}
