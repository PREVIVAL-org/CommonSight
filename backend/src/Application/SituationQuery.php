<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Domain\Status\AdvisorySituationView;
use CommonSight\Domain\Status\ConditionalResponse;
use CommonSight\Domain\Status\SituationView;
use CommonSight\Model\Decoded;
use CommonSight\Model\State\LayerState;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\SnapshotReader;
use CommonSight\Port\StateReader;

/**
 * Reads the state of the warnings layer of every country and the situation level from its snapshot (concept: situation
 * level, L-D4), and in the same way the key figures of the advisories on IT security for one block over all countries
 * (Q-IT-15). The snapshots are read on every request (DE about 10 KB, CH about 150 KB); the answer may be kept 60 s.
 */
final class SituationQuery
{
    public function __construct(
        private readonly StateReader $states,
        private readonly SnapshotReader $snapshots,
        private readonly SituationView $view,
        private readonly ConditionalResponse $conditional,
        /** the layer whose key figures hold stats.situation */
        private readonly LayerId $layer,
        private readonly AdvisorySituationView $advisoryView,
        /** the layer whose key figures hold stats.overview of the advisories on IT security (Q-IT-15) */
        private readonly LayerId $advisoryLayer,
    ) {}

    public function answer(UtcInstant $now, ?string $ifNoneMatch): StatusAnswer
    {
        $countries = [];
        $advisories = [];
        foreach (Scope::countries() as $country) {
            $state = $this->states->read($this->layer, $country);
            $countries[$country->value] = $this->view->country($state, $this->stats($state, 'situation'), $now);
            $advisoryState = $this->states->read($this->advisoryLayer, $country);
            $advisories[] = [$advisoryState, $this->stats($advisoryState, 'overview')];
        }
        $itSecurity = $this->advisoryView->block($advisories, $now);
        // From what is answered, not from the versions alone: a snapshot that could not be read must not stay cached.
        $etag = $this->conditional->etag(['countries' => $countries, 'itsecurity' => $itSecurity]);
        if ($this->conditional->isNotModified($ifNoneMatch, $etag)) {
            return new StatusAnswer(304, $etag, '', []);
        }
        $body = json_encode($this->view->response($countries, $itSecurity, $now), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return new StatusAnswer(200, $etag, $body, []);
    }

    /** The named key figures of the current snapshot of a layer; null when they cannot be read. */
    private function stats(?LayerState $state, string $name): ?Decoded
    {
        if ($state === null || $state->file === null) {
            return null;
        }
        $json = $this->snapshots->read($state->file);
        if ($json === null) {
            return null;
        }
        // A snapshot of an older release has no such figures; the country is then unknown until the next assembly.
        $stats = Decoded::of(json_decode($json, true))->get('stats', $name);

        return $stats->isArray() ? $stats : null;
    }
}
