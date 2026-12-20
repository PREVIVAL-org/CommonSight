<?php

namespace wbb\system\commonsight;

/**
 * A call of CommonSight, checked (X-WT-02): POST, signed with the shared secret (option `commonsight_thread_secret`)
 * as HMAC-SHA256 over "<time>\n<body>" in the header X-CommonSight-Signature, the time stamp in X-CommonSight-Time
 * at most 5 minutes off. The same scheme as ForumClient in the CommonSight plugin.
 */
final class SignedCall
{
    private const MAX_SKEW = 300;
    private const MAX_BODY = 65536;
    private const MIN_SECRET = 32;

    /** @param array<string, mixed> $data */
    private function __construct(private readonly array $data) {}

    public static function fromRequest(): self
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            throw new CallRefused(405, 'POST only');
        }
        $secret = \defined('COMMONSIGHT_THREAD_SECRET') ? (string) \COMMONSIGHT_THREAD_SECRET : '';
        if (\strlen($secret) < self::MIN_SECRET) {
            throw new CallRefused(503, 'no secret configured');
        }
        $body = (string) \file_get_contents('php://input', false, null, 0, self::MAX_BODY + 1);
        if (\strlen($body) > self::MAX_BODY) {
            throw new CallRefused(413, 'body too large');
        }
        $time = (string) ($_SERVER['HTTP_X_COMMONSIGHT_TIME'] ?? '');
        $signature = (string) ($_SERVER['HTTP_X_COMMONSIGHT_SIGNATURE'] ?? '');
        $expected = \hash_hmac('sha256', $time . "\n" . $body, $secret);
        if (!\hash_equals($expected, $signature)) {
            throw new CallRefused(401, 'signature refused');
        }
        if (!\ctype_digit($time) || \abs(\TIME_NOW - (int) $time) > self::MAX_SKEW) {
            throw new CallRefused(401, 'time stamp too old');
        }
        $data = \json_decode($body, true);
        if (!\is_array($data)) {
            throw new CallRefused(400, 'body is not a JSON object');
        }

        return new self($data);
    }

    public function string(string $name): string
    {
        $value = $this->data[$name] ?? null;
        if (!\is_string($value) || $value === '') {
            throw new CallRefused(400, $name . ' missing');
        }

        return $value;
    }

    public function int(string $name): int
    {
        $value = $this->data[$name] ?? null;
        if (!\is_int($value) || $value < 1) {
            throw new CallRefused(400, $name . ' missing');
        }

        return $value;
    }

    /**
     * A list of 1 to $max texts, e.g. the keys of op `states` (X-WT-13).
     *
     * @return list<string>
     */
    public function strings(string $name, int $max): array
    {
        $values = $this->data[$name] ?? null;
        if (!\is_array($values) || $values === [] || \count($values) > $max) {
            throw new CallRefused(400, $name . ': 1 to ' . $max . ' entries');
        }
        foreach ($values as $value) {
            if (!\is_string($value) || $value === '') {
                throw new CallRefused(400, $name . ': texts only');
            }
        }

        return \array_values(\array_unique($values));
    }

    /** Text that may be empty, e.g. the session of a visitor without one (X-WT-13). */
    public function text(string $name): string
    {
        $value = $this->data[$name] ?? '';
        if (!\is_string($value)) {
            throw new CallRefused(400, $name . ' is not a text');
        }

        return $value;
    }

    /** @return list<array{text: string, linkText: ?string, href: ?string, label: ?string}> */
    public function paragraphs(): array
    {
        $paragraphs = [];
        foreach (\is_array($this->data['paragraphs'] ?? null) ? $this->data['paragraphs'] : [] as $paragraph) {
            $link = \is_array($paragraph['link'] ?? null) ? $paragraph['link'] : [];
            $paragraphs[] = [
                'text' => \is_string($paragraph['text'] ?? null) ? $paragraph['text'] : '',
                'linkText' => \is_string($link['text'] ?? null) ? $link['text'] : null,
                'href' => \is_string($link['href'] ?? null) ? $link['href'] : null,
                // The beginning of the text that is the label of a field, written in bold (X-WT-15).
                'label' => \is_string($paragraph['label'] ?? null) ? $paragraph['label'] : null,
            ];
        }
        if ($paragraphs === []) {
            throw new CallRefused(400, 'paragraphs missing');
        }

        return $paragraphs;
    }
}
