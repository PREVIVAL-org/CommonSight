<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Advisory;

use CommonSight\Model\Http\HttpRequest;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Source\SourceRequest;

/** Names the one request to an advisory feed or page (Q-IT-09). */
final class AdvisoryFeedRequest implements SourceRequest
{
    public function __construct(
        private readonly AdvisoryFeed $feed,
        private readonly string $accept = 'application/rss+xml, application/atom+xml, application/xml;q=0.9, */*;q=0.1',
    ) {}

    public function requestsFor(Scope $scope, UtcInstant $now): array
    {
        return [new HttpRequest($this->feed->url, $this->accept, $this->feed->sourceId)];
    }
}
