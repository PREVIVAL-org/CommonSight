<?php

declare(strict_types=1);

namespace CommonSight\Plugin\BsiWarnings;

use CommonSight\Model\Value\Scope;
use CommonSight\Sdk\Advisory\AdvisoryFeed;
use CommonSight\Sdk\Advisory\AdvisoryFeedRequest;
use CommonSight\Sdk\Advisory\AdvisoryMapper;
use CommonSight\Sdk\Advisory\RecentFeedEntries;
use CommonSight\Sdk\News\NewsFeedParser;
use CommonSight\Sdk\Plugin\Attribution;
use CommonSight\Sdk\Plugin\License;
use CommonSight\Sdk\Plugin\PluginEnvironment;
use CommonSight\Sdk\Plugin\SourceDescription;
use CommonSight\Sdk\Plugin\SourcePlugin;
use CommonSight\Sdk\Plugin\SourcePluginFactory;
use CommonSight\Sdk\Plugin\SourceSchedule;
use CommonSight\Sdk\Source\DetailEnrichment;
use CommonSight\Sdk\Source\DetailPlan;
use CommonSight\Sdk\Source\RequestParseMap;
use CommonSight\Sdk\Source\SourceExpectations;
use CommonSight\Sdk\Source\SourceParts;
use CommonSight\Sdk\Source\StandardSourcePlugin;
use CommonSight\Sdk\Text\SafeUrl;
use CommonSight\Sdk\Text\TextCleaner;
use CommonSight\Sdk\Text\UtcTimeParser;

/** Cyber-Sicherheitswarnungen of the BSI from its RSS feed: headline, link and time (Q-IT-03); the level from the page of each warning (Q-IT-10). */
final class BsiWarningsFactory implements SourcePluginFactory
{
    /** Every 30 minutes: the feed, and one page per warning whose level is not known yet (Q-IT-09). */
    private const INTERVAL_SEC = 1800;
    /** The layer shows the warnings of the last 30 days (Q-IT-07); only their pages are fetched. */
    private const WINDOW_SEC = 30 * 86400;
    /** About 3 warnings a month; more pages than this in one run would be a feed gone wrong. */
    private const PAGES_PER_RUN = 10;

    public function describe(): SourceDescription
    {
        return new SourceDescription(
            id: self::feed()->sourceId,
            name: 'BSI · Cyber-Sicherheitswarnungen',
            attribution: new Attribution('IT security: Bundesamt für Sicherheit in der Informationstechnik (BSI)', 'https://www.bsi.bund.de/', new License('BSI terms of use: non-commercial use serving IT security, source named', 'https://www.bsi.bund.de/DE/Service/Nutzungsbedingungen/Nutzungsbedingungen_node.html')),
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
        return new StandardSourcePlugin(new RequestParseMap(
            $environment->http,
            new SourceParts(
                new AdvisoryFeedRequest(self::feed()),
                // The feed reader of the SDK: RSS entries with id, headline, description, link and time.
                new RecentFeedEntries(new NewsFeedParser($environment->xml, new UtcTimeParser(), new TextCleaner()), self::WINDOW_SEC),
                new AdvisoryMapper(new SafeUrl(), self::feed()),
                detail: new BsiWarningLevel(),
            ),
            new DetailEnrichment($environment->http, $environment->store, new DetailPlan(self::PAGES_PER_RUN)),
        ));
    }

    private static function feed(): AdvisoryFeed
    {
        return new AdvisoryFeed('bsi-warnings', 'BSI', 'https://www.bsi.bund.de/SiteGlobals/Functions/RSSFeed/RSSNewsfeed/RSSNewsfeed_CSW.xml', Scope::DE);
    }
}
