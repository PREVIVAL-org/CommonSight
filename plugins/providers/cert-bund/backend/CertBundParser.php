<?php

declare(strict_types=1);

namespace CommonSight\Plugin\CertBund;

use CommonSight\Model\Decoded;
use CommonSight\Model\Http\HttpResponse;
use CommonSight\Plugin\CertBund\Record\Advisory;
use CommonSight\Plugin\CertBund\Record\AdvisoryPage;
use CommonSight\Sdk\Source\JsonBody;
use CommonSight\Sdk\Source\UnreadableResponse;
use CommonSight\Sdk\Text\TextCleaner;
use CommonSight\Sdk\Text\UtcTimeParser;

/**
 * Reads one page of the CERT-Bund list: `{"content": [{name, title, classification, published, …}], "page": {number,
 * totalPages, …}}`. An answer without the list `content` is not the interface (e.g. the portal's own error as JSON).
 */
final class CertBundParser
{
    public function __construct(
        private readonly JsonBody $json,
        private readonly UtcTimeParser $time,
        private readonly TextCleaner $text,
    ) {}

    public function parse(HttpResponse $response): AdvisoryPage
    {
        $data = $this->json->decode($response);
        $content = $data->get('content');
        if (!$content->isList()) {
            throw new UnreadableResponse('CERT-Bund answer without the list of advisories');
        }
        $advisories = [];
        $oldest = null;
        foreach ($content->list() as $entry) {
            $advisory = $this->advisory($entry);
            $advisories[] = $advisory;
            if ($advisory->published !== null && ($oldest === null || $advisory->published->isBefore($oldest))) {
                $oldest = $advisory->published;
            }
        }
        $number = $data->get('page', 'number')->int();
        $pages = $data->get('page', 'totalPages')->int();

        return new AdvisoryPage($advisories, $oldest, $advisories === [] || ($number !== null && $pages !== null && $number + 1 >= $pages));
    }

    private function advisory(Decoded $entry): Advisory
    {
        return new Advisory(
            trim($entry->get('name')->string() ?? ''),
            $this->text->clean($entry->get('title')->string()),
            trim($entry->get('classification')->string() ?? ''),
            $this->time->parseUtc($entry->get('published')->string()),
        );
    }
}
