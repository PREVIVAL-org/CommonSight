<?php

declare(strict_types=1);

namespace CommonSight\Plugin\CertBund;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Plugin\CertBund\Record\Advisory;
use CommonSight\Sdk\Source\DetailSource;
use CommonSight\Sdk\Source\JsonBody;
use CommonSight\Sdk\Source\UnreadableResponse;
use CommonSight\Sdk\Text\TextCleaner;

/**
 * The short text of a CERT-Bund advisory (Q-IT-16): the list has none, the CSAF document of the advisory holds it as
 * the note of the category "summary" ("Angriff"). A document that cannot be read leaves the advisory without it.
 */
final class CertBundSummary implements DetailSource
{
    private const DOCUMENTS = 'https://wid.cert-bund.de/.well-known/csaf/white/';
    /** WID-SEC-2026-5413: year and number; the document is wid-sec-w-2026-5413.json in the folder of the year. */
    private const NAME = '~^WID-SEC-(\d{4})-(\d{1,8})$~';

    public function __construct(
        private readonly JsonBody $json,
        private readonly TextCleaner $text,
    ) {}

    public function cacheName(): string
    {
        return 'cert-bund-summaries';
    }

    /** Number and time: an updated advisory has a later time, and its document is read again. */
    public function cacheKey(object $record): ?string
    {
        return $record instanceof Advisory && $this->request($record) !== null ? $record->name . '|' . ($record->published?->toIso() ?? '') : null;
    }

    public function request(object $record): ?HttpRequest
    {
        if (!$record instanceof Advisory || preg_match(self::NAME, $record->name, $match) !== 1) {
            return null;
        }

        return new HttpRequest(self::DOCUMENTS . $match[1] . '/wid-sec-w-' . $match[1] . '-' . $match[2] . '.json', 'application/json', CertBundPlugin::SOURCE_ID);
    }

    public function extract(object $record, HttpResponse $response): ?array
    {
        try {
            $notes = $this->json->decode($response)->get('document', 'notes');
        } catch (UnreadableResponse) {
            return null;
        }
        foreach ($notes->isList() ? $notes->list() : [] as $note) {
            if ($note->get('category')->string() === 'summary') {
                return ['summary' => $this->text->clean($note->get('text')->string())];
            }
        }

        // A document that was read and has no such note is an answer too: kept, not asked every run.
        return ['summary' => ''];
    }

    public function apply(object $record, array $detail): object
    {
        $summary = $detail['summary'] ?? null;

        return $record instanceof Advisory && is_string($summary) && $summary !== '' ? $record->withSummary($summary) : $record;
    }

    /** No end of its own: the text is kept for the default time and then read again. */
    public function expiresAt(object $record): ?UtcInstant
    {
        return null;
    }
}
