<?php

declare(strict_types=1);

namespace CommonSight\Sdk\News;

use CommonSight\Model\Item\CatalogTerm;
use CommonSight\Model\Item\NewsMatch;

/**
 * Assigns a message to a topic by keyword; the order of the checks is the precedence (Q-NE-04). Keywords match inside
 * words, because German compounds carry them (Drohnenangriff, Bürgerkrieg); only short names that hide in other words
 * are bound to a word start (Senator, Tirana). Some stems carry ordinary words too and are excluded where they do: the
 * football club Sturm Graz and the Ansturm are no storm, kriegen (to get) is no war, a Kosten- or Preisexplosion no
 * blast, a Tarif- or Handelskonflikt no armed conflict.
 *
 * Along with the topic it names the words that led to it (Q-NE-07): the whole word around each keyword of the assigned
 * topic, title before description, without duplicates, at most 5.
 */
final class NewsTopicClassifier
{
    private const PATTERNS = [
        'infrastructure' => '/sabotage|cyberangriff|hackerangriff|stromausfall|blackout|netzausfall|versorgungsausfall|(?<!kosten|preis)explosion/iu',
        'weather' => '/unwetter|starkregen|hochwasser|überschwemm|überflut|(?<!an)sturm(?!\\s*graz)|hurrikan|orkan|taifun|tornado|lawine|erdbeben|waldbrand|dürre|trockenperiode|hitze/iu',
        'conflict' => '/krieg(?!en\\b|t\\b|st\\b)|ukrain|russland|russisch|rakete|drohnen|angriff|israel|\\biran|gaza|\\bnato\\b|terror|(?<!tarif|handels)konflikt|waffen/iu',
    ];

    private const MAX_MATCHES = 5;

    /** A word: letters (with combining marks, e.g. a decomposed ü), digits and hyphens; hyphens at its ends are trimmed. */
    private const WORD_BEFORE = '/[\\p{L}\\p{M}\\p{N}-]*$/u';
    private const WORD_AFTER = '/^[\\p{L}\\p{M}\\p{N}-]*/u';

    public function classify(string $text): ?CatalogTerm
    {
        return $this->assign($text, '')?->category;
    }

    public function assign(string $title, string $description): ?NewsTopic
    {
        foreach (self::PATTERNS as $category => $pattern) {
            $matches = $this->matches($pattern, [NewsMatch::IN_TITLE => $title, NewsMatch::IN_DESCRIPTION => $description]);
            if ($matches !== []) {
                return new NewsTopic(new CatalogTerm($category), $matches);
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $parts text per part, in reading order
     * @return list<NewsMatch>
     */
    private function matches(string $pattern, array $parts): array
    {
        $matches = [];
        foreach ($parts as $in => $text) {
            // On a PCRE error the part counts as without keyword, as preg_match did before Q-NE-07.
            if (preg_match_all($pattern, $text, $found, PREG_OFFSET_CAPTURE) === false) {
                continue;
            }
            foreach ($found[0] as [$keyword, $offset]) {
                $word = $this->wordAround($text, $keyword, $offset);
                $key = mb_strtolower($word);
                if ($word !== '' && !isset($matches[$key])) {
                    $matches[$key] = new NewsMatch($word, $in);
                }
            }
        }

        return array_slice(array_values($matches), 0, self::MAX_MATCHES);
    }

    /** @param int $offset byte offset of the keyword in the text */
    private function wordAround(string $text, string $keyword, int $offset): string
    {
        preg_match(self::WORD_BEFORE, substr($text, 0, $offset), $before);
        preg_match(self::WORD_AFTER, substr($text, $offset + strlen($keyword)), $after);

        return trim(($before[0] ?? '') . $keyword . ($after[0] ?? ''), '-');
    }
}
