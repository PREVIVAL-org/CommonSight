<?php

declare(strict_types=1);

namespace CommonSight\Entry;

use CommonSight\Application\FallbackTrigger;
use CommonSight\Application\SituationQuery;
use CommonSight\Application\StatusQuery;
use CommonSight\Config\Config;
use CommonSight\Domain\Schedule\StalenessPolicy;
use CommonSight\Domain\Status\AdvisorySituationView;
use CommonSight\Domain\Status\ConditionalResponse;
use CommonSight\Domain\Status\ScopeParameter;
use CommonSight\Domain\Status\SituationView;
use CommonSight\Domain\Status\StatusView;
use CommonSight\Infrastructure\Contract\GeneratedData;
use CommonSight\Infrastructure\Http\ResponseCompletion;
use CommonSight\Infrastructure\Storage\AtomicFile;
use CommonSight\Infrastructure\Storage\SnapshotFileReader;
use CommonSight\Model\Value\LayerId;

/** Builds the objects of the status endpoint; the fallback only after the response has been sent (Architecture 6.3). */
final class StatusEndpointFactory
{
    public function __construct(private readonly Config $config, private readonly GeneratedData $data) {}

    public function endpoint(): StatusEndpoint
    {
        return new StatusEndpoint(new ScopeParameter(), $this->statusQuery(), new ResponseCompletion(), $this);
    }

    public function statusQuery(): StatusQuery
    {
        $fetcher = new FetcherFactory($this->config, $this->data, 'status', microtime(true));

        return new StatusQuery(
            $fetcher->stateReader(),
            new StatusView($this->stalenessPolicy(), 'data/v1/', Vicinity::km($this->config, $this->data), $this->actions()),
            new ConditionalResponse(),
            $this->data->layerMetas(),
        );
    }

    /** The situation level per country comes from the key figures of the layer of official warnings (L-D4). */
    public function situationEndpoint(): SituationEndpoint
    {
        $fetcher = new FetcherFactory($this->config, $this->data, 'situation', microtime(true));
        $query = new SituationQuery(
            $fetcher->stateReader(),
            new SnapshotFileReader($this->config->paths->data, new AtomicFile()),
            new SituationView($this->stalenessPolicy()),
            new ConditionalResponse(),
            LayerId::from('warnings'),
            new AdvisorySituationView($this->stalenessPolicy()),
            LayerId::from('itsecurity'),
        );

        return new SituationEndpoint($query, $this->config->situation);
    }

    /**
     * The actions of the active integrations, named in the status for the browser (X-01).
     *
     * @return list<\CommonSight\Sdk\Integration\IntegrationAction>
     */
    private function actions(): array
    {
        return $this->config->integrations === [] ? [] : (new IntegrationLoader($this->data->plugins()))->actions($this->config->integrations);
    }

    public function stalenessPolicy(): StalenessPolicy
    {
        return new StalenessPolicy($this->config->staleFactor);
    }

    /** Time limit of a request that runs the fallback: the longest fallback budget of the lanes. */
    public function fallbackBudgetSec(): int
    {
        return $this->config->lanes->maxFallbackSec();
    }

    public function fallbackTrigger(): FallbackTrigger
    {
        return (new FetcherFactory($this->config, $this->data, 'fallback', microtime(true) + $this->fallbackBudgetSec()))->fallbackTrigger();
    }
}
