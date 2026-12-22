<?php

declare(strict_types=1);

namespace CommonSight\Plugin\CertAt;

use CommonSight\Model\Value\Scope;
use CommonSight\Sdk\Advisory\AdvisoryFeed;
use CommonSight\Sdk\Advisory\AdvisoryFeedRequest;
use CommonSight\Sdk\Advisory\AdvisoryMapper;
use CommonSight\Sdk\News\NewsFeedParser;
use CommonSight\Sdk\Plugin\Attribution;
use CommonSight\Sdk\Plugin\License;
use CommonSight\Sdk\Plugin\PluginEnvironment;
use CommonSight\Sdk\Plugin\SourceDescription;
use CommonSight\Sdk\Plugin\SourcePlugin;
use CommonSight\Sdk\Plugin\SourcePluginFactory;
use CommonSight\Sdk\Plugin\SourceSchedule;
use CommonSight\Sdk\Source\RequestParseMap;
use CommonSight\Sdk\Source\SourceExpectations;
use CommonSight\Sdk\Source\SourceParts;
use CommonSight\Sdk\Source\StandardSourcePlugin;
use CommonSight\Sdk\Text\SafeUrl;
use CommonSight\Sdk\Text\TextCleaner;
use CommonSight\Sdk\Text\UtcTimeParser;

/** Warnings of CERT.at from its RSS feed: headline, link and time only, as CERT.at publishes no terms for reuse (Q-IT-05). */
final class CertAtFactory implements SourcePluginFactory
{
    /** Every 30 minutes, one request per run (Q-IT-09). */
    private const INTERVAL_SEC = 1800;

    public function describe(): SourceDescription
    {
        return new SourceDescription(
            id: self::feed()->sourceId,
            name: 'CERT.at · Warnungen',
            attribution: new Attribution('IT security: CERT.at', 'https://www.cert.at/de/warnungen/', new License('no terms for reuse published (all rights reserved)', 'https://www.cert.at/de/ueber-uns/impressum')),
            layer: 'itsecurity',
            // Every country: what a product advisory says holds in all of them (Q-IT-18).
            scopes: Scope::countries(),
            schedule: new SourceSchedule(self::INTERVAL_SEC),
            expectations: SourceExpectations::events(),
            order: 10,
        );
    }

    public function create(PluginEnvironment $environment): SourcePlugin
    {
        return new StandardSourcePlugin(new RequestParseMap($environment->http, new SourceParts(
            new AdvisoryFeedRequest(self::feed()),
            // The feed reader of the SDK: RSS entries with id, headline, description, link and time.
            new NewsFeedParser($environment->xml, new UtcTimeParser(), new TextCleaner()),
            new AdvisoryMapper(new SafeUrl(), self::feed()),
        )));
    }

    private static function feed(): AdvisoryFeed
    {
        return new AdvisoryFeed('cert-at', 'CERT.at', 'https://www.cert.at/cert-at.de.warnings.rss_2.0.xml', Scope::AT);
    }
}
