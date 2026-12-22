<?php

declare(strict_types=1);

namespace CommonSight\Plugin\CertBund;

use CommonSight\Model\Http\HttpFailure;
use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Item\AdvisoryItem;
use CommonSight\Model\Item\AdvisoryLevel;
use CommonSight\Model\Item\ItemCommon;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Plugin\CertBund\Record\Advisory;
use CommonSight\Port\HttpClient;
use CommonSight\Sdk\Plugin\SourceOutcome;
use CommonSight\Sdk\Plugin\SourcePlugin;
use CommonSight\Sdk\Plugin\SourceRun;
use CommonSight\Sdk\Source\Deficit;
use CommonSight\Sdk\Source\DeficitKind;
use CommonSight\Sdk\Source\DetailEnrichment;
use CommonSight\Sdk\Source\ParseCounter;
use CommonSight\Sdk\Source\UnreadableResponse;

/**
 * The critical CERT-Bund advisories of the last 7 days (Q-IT-11), each with the short text of its CSAF document
 * (Q-IT-16). The list has no filter, so its pages are read
 * newest first until one reaches back beyond the 7 days, at most three per run; whether a further page is needed is
 * only known after the one before, which is why this source does not have the common shape. A page that fails or
 * cannot be read fails the run: half a list would look like a quiet week.
 */
final class CertBundPlugin implements SourcePlugin
{
    public const SOURCE_ID = 'cert-bund';
    public const SOURCE_NAME = 'CERT-Bund';
    /** The country of the issuer; in the other countries its advisories come from abroad (Q-IT-18). */
    private const COUNTRY = Scope::DE;
    private const LIST = 'https://wid.cert-bund.de/content/public/securityAdvisory?size=1000&sort=published%2Cdesc&page=';
    private const ADVISORY = 'https://wid.cert-bund.de/portal/wid/securityadvisory?name=';
    private const WINDOW_SEC = 7 * 86400;
    /** 1000 advisories were one to two weeks on 2026-12-20. */
    private const MAX_PAGES = 3;
    /** The only level shown; the highest of niedrig, mittel, hoch, kritisch. */
    private const SHOWN = 'kritisch';

    public function __construct(
        private readonly HttpClient $http,
        private readonly CertBundParser $parser,
        private readonly DetailEnrichment $details,
        private readonly CertBundSummary $summary,
    ) {}

    public function fetch(SourceRun $run): SourceOutcome
    {
        $oldest = $run->now->plusSeconds(-self::WINDOW_SEC);
        $counter = new ParseCounter();
        /** @var array<string, Advisory> $shown by number; an advisory seen twice keeps its later date */
        $shown = [];
        for ($number = 0; $number < self::MAX_PAGES; $number++) {
            $response = $this->http->fetchAll([new HttpRequest(self::LIST . $number, 'application/json', self::SOURCE_ID)])[0];
            if ($response instanceof HttpFailure) {
                return SourceOutcome::failure($response->kind->value . ': ' . $response->reason, $response->retryAfterSec);
            }
            try {
                $page = $this->parser->parse($response);
            } catch (UnreadableResponse $e) {
                return SourceOutcome::failure('unreadable: ' . $e->getMessage());
            }
            foreach ($page->advisories as $advisory) {
                $shown = $this->counted($advisory, $shown, $oldest, $counter);
            }
            if ($page->last || ($page->oldest !== null && $page->oldest->isBefore($oldest))) {
                break;
            }
        }
        $statistics = $counter->statistics();
        $deficits = $statistics->rejected > 0 ? [new Deficit(DeficitKind::InvalidRecords, ['count' => $statistics->rejected])] : [];

        // The short text from the document of each advisory, newest first while the requests of a run last (Q-IT-16).
        [$advisories, $diagnostics] = $this->details->enrich($this->summary, array_values($shown), $run->now);
        $abroad = $run->scope !== self::COUNTRY;
        $items = array_map(fn(Advisory $advisory): AdvisoryItem => $this->item($advisory, $abroad), array_values(array_filter($advisories, static fn(object $a): bool => $a instanceof Advisory)));

        return SourceOutcome::success($items, $statistics, null, $deficits)->withDiagnostics($diagnostics);
    }

    /**
     * Counts one entry of the list and adds it to the shown ones if it is critical, usable and recent.
     *
     * @param array<string, Advisory> $shown
     * @return array<string, Advisory>
     */
    private function counted(Advisory $advisory, array $shown, UtcInstant $oldest, ParseCounter $counter): array
    {
        if ($advisory->classification !== self::SHOWN) {
            $counter->skipped();

            return $shown;
        }
        if ($advisory->name === '' || $advisory->title === '' || $advisory->published === null) {
            $counter->rejected($advisory->name === '' ? 'missingName' : ($advisory->title === '' ? 'missingTitle' : 'missingTime'));

            return $shown;
        }
        $known = $shown[$advisory->name] ?? null;
        if ($advisory->published->isBefore($oldest) || ($known?->published !== null && !$advisory->published->isAfter($known->published))) {
            $counter->skipped();

            return $shown;
        }
        if ($known === null) {
            $counter->valid();
        }
        $shown[$advisory->name] = $advisory;

        return $shown;
    }

    private function item(Advisory $advisory, bool $abroad): AdvisoryItem
    {
        return new AdvisoryItem(
            new ItemCommon(
                id: $advisory->name,
                title: $advisory->title,
                url: self::ADVISORY . rawurlencode($advisory->name),
                source: self::SOURCE_NAME,
                time: $advisory->published,
                lang: 'de',
            ),
            $advisory->summary,
            $advisory->name,
            new AdvisoryLevel(AdvisoryLevel::HIGHEST, $advisory->classification),
            abroad: $abroad,
        );
    }
}
