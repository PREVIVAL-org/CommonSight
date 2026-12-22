<?php

declare(strict_types=1);

namespace CommonSight\Plugin\Bacs;

use CommonSight\Model\Value\Scope;
use CommonSight\Sdk\Advisory\AdvisoryFeed;
use CommonSight\Sdk\Advisory\AdvisoryFeedRequest;
use CommonSight\Sdk\Advisory\AdvisoryMapper;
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

/**
 * Entries of the page "Aktuelle Vorfälle" of the Swiss Bundesamt für Cybersicherheit (BACS), which offers no feed:
 * headline, link and date only, as the federal legal notice requires written consent for reproduction (Q-IT-06).
 */
final class BacsFactory implements SourcePluginFactory
{
    /** Every 30 minutes, one request per run (Q-IT-09). */
    private const INTERVAL_SEC = 1800;

    public function describe(): SourceDescription
    {
        return new SourceDescription(
            id: self::page()->sourceId,
            name: 'BACS · Aktuelle Vorfälle',
            attribution: new Attribution('IT security: Bundesamt für Cybersicherheit BACS', 'https://www.bacs.admin.ch/de/aktuelle-vorfaelle', new License('Legal notice of the federal authorities: reproduction only with prior written consent', 'https://www.admin.ch/de/rechtliches')),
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
            new AdvisoryFeedRequest(self::page(), 'text/html, application/xhtml+xml;q=0.9, */*;q=0.1'),
            new BacsParser(new UtcTimeParser(), new TextCleaner()),
            new AdvisoryMapper(new SafeUrl(), self::page()),
        )));
    }

    private static function page(): AdvisoryFeed
    {
        return new AdvisoryFeed('bacs', 'BACS', 'https://www.bacs.admin.ch/de/aktuelle-vorfaelle', Scope::CH);
    }
}
