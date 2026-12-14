<?php

declare(strict_types=1);

namespace CommonSight\Plugin\NazNadam;

use CommonSight\Model\Value\Scope;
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
use CommonSight\Sdk\Station\DoseRateReadingMapper;
use CommonSight\Sdk\Station\StationDirectory;
use CommonSight\Sdk\Station\StationList;

/**
 * Ambient dose rate of Switzerland: the NADAM probes of the Nationale Alarmzentrale (NAZ), read from its pages with
 * the hourly means of each probe (Q-RA-*). The pages have no positions, they come from data/stations.json
 * (tools/stations/build.mjs, ADR 0038).
 */
final class NazNadamFactory implements SourcePluginFactory
{
    public function describe(): SourceDescription
    {
        return new SourceDescription(
            id: NazNadamRequest::SOURCE_ID,
            name: 'NADAM',
            attribution: new Attribution('Radiation: National Emergency Operations Centre NEOC (NADAM)', 'https://www.naz.ch/', new License('No licence; legal notice of the federal administration', 'https://www.admin.ch/gov/de/start/rechtliches.html')),
            layer: 'radiation',
            scopes: [Scope::CH],
            schedule: new SourceSchedule(3600),
            expectations: SourceExpectations::measurements(60),
            order: 10,
        );
    }

    public function create(PluginEnvironment $environment): SourcePlugin
    {
        $stations = new StationDirectory((new StationList())->read($environment->data->readOwnJson('stations.json')));

        return new StandardSourcePlugin(new RequestParseMap($environment->http, new SourceParts(
            new NazNadamRequest($stations),
            new NazNadamParser($stations),
            new DoseRateReadingMapper(),
        )));
    }
}
