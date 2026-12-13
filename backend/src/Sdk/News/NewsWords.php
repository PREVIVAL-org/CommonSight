<?php

declare(strict_types=1);

namespace CommonSight\Sdk\News;

use CommonSight\Model\Item\NewsMatch;

/**
 * The words a language model named as decisive, as they occur in the notice (Q-NE-07.AC09, AC10): only whole words of the
 * text count (a word is the longest run of letters, digits and hyphens, without leading or trailing hyphens), in any
 * letter case; listed in reading order (title, then description) with the spelling of their first occurrence, without
 * duplicates, at most 5.
 */
final class NewsWords
{
    private const MAX = 5;

    /**
     * @param list<string> $named
     * @return list<NewsMatch> empty if none of the named words occurs as a word
     */
    public function matching(string $title, string $description, array $named): array
    {
        $wanted = [];
        foreach ($named as $word) {
            $wanted[mb_strtolower(trim($word, '-'))] = true;
        }
        $found = [];
        $seen = [];
        foreach ([NewsMatch::IN_TITLE => $title, NewsMatch::IN_DESCRIPTION => $description] as $in => $text) {
            preg_match_all('/[\p{L}\p{M}\p{N}-]+/u', $text, $runs);
            foreach ($runs[0] as $run) {
                $word = trim($run, '-');
                $lower = mb_strtolower($word);
                if ($word === '' || !isset($wanted[$lower]) || isset($seen[$lower])) {
                    continue;
                }
                $seen[$lower] = true;
                $found[] = new NewsMatch($word, $in);
                if (count($found) === self::MAX) {
                    return $found;
                }
            }
        }

        return $found;
    }
}
