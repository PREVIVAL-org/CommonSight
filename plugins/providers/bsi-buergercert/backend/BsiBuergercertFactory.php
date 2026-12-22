<?php

declare(strict_types=1);

namespace CommonSight\Plugin\BsiBuergercert;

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

/** Warnings of the BSI Bürger-CERT (Warn- und Informationsdienst) from its RSS feed, with short text and number (Q-IT-04). */
final class BsiBuergercertFactory implements SourcePluginFactory
{
    /** Every 30 minutes, one request per run (Q-IT-09). */
    private const INTERVAL_SEC = 1800;

    public function describe(): SourceDescription
    {
        return new SourceDescription(
            id: self::feed()->sourceId,
            name: 'BSI · Bürger-CERT',
            attribution: new Attribution('IT security: BSI Bürger-CERT (Warn- und Informationsdienst)', 'https://wid.cert-bund.de/', new License('BSI terms of use: non-commercial use serving IT security, source named', 'https://www.bsi.bund.de/DE/Service/Nutzungsbedingungen/Nutzungsbedingungen_node.html')),
            layer: 'itsecurity',
            // Every country: what a product advisory says holds in all of them (Q-IT-18).
            scopes: Scope::countries(),
            schedule: new SourceSchedule(self::INTERVAL_SEC),
            expectations: SourceExpectations::events(),
            order: 20,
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
        return new AdvisoryFeed('bsi-buergercert', 'BSI Bürger-CERT', 'https://wid.cert-bund.de/content/public/buergercert/rss', Scope::DE, withSummary: true, idIsReference: true);
    }
}
