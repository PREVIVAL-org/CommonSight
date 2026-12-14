<?php

declare(strict_types=1);

namespace CommonSight\Plugin\BfsOdl;

use CommonSight\Model\Value\Scope;
use CommonSight\Sdk\Plugin\Attribution;
use CommonSight\Sdk\Plugin\License;
use CommonSight\Sdk\Plugin\PluginEnvironment;
use CommonSight\Sdk\Plugin\SourceDescription;
use CommonSight\Sdk\Plugin\SourcePlugin;
use CommonSight\Sdk\Plugin\SourcePluginFactory;
use CommonSight\Sdk\Plugin\SourceSchedule;
use CommonSight\Sdk\Source\JsonBody;
use CommonSight\Sdk\Source\RequestParseMap;
use CommonSight\Sdk\Source\SourceExpectations;
use CommonSight\Sdk\Source\SourceParts;
use CommonSight\Sdk\Source\StandardSourcePlugin;
use CommonSight\Sdk\Text\UtcTimeParser;

/** Ambient dose rate of the German ODL network of the Federal Office for Radiation Protection (BfS/IMIS, Q-RA-*). */
final class BfsOdlFactory implements SourcePluginFactory
{
    /** Info page of the probes: the ODL-Info of the BfS (Appendix A). */
    private const INFO_URL = 'https://odlinfo.bfs.de/';

    public function describe(): SourceDescription
    {
        return new SourceDescription(
            id: ImisRequest::SOURCE_ID,
            name: 'BfS ODL',
            // The source note of the BfS metadata ("Quelle: © Bundesamt für Strahlenschutz"), and the licence: the Geoportal
            // terms name dl-de/by-2-0 or GeoNutzV per dataset, both ask for the source (checked 2026-12-14).
            attribution: new Attribution('Radiation – Quelle: © Bundesamt für Strahlenschutz, ODL network (Datenlizenz Deutschland – Namensnennung – 2.0)', 'https://odlinfo.bfs.de/', new License('BfS Geoportal terms (dl-de/by-2-0 or GeoNutzV)', 'https://www.imis.bfs.de/geoportal/resources/sitepolicy.html')),
            layer: 'radiation',
            scopes: [Scope::DE],
            schedule: new SourceSchedule(600),
            expectations: SourceExpectations::measurements(1000),
            order: 10,
        );
    }

    public function create(PluginEnvironment $environment): SourcePlugin
    {
        return new StandardSourcePlugin(new RequestParseMap($environment->http, new SourceParts(
            new ImisRequest(),
            new ImisParser(new JsonBody()),
            new ImisMapper(new UtcTimeParser(), ['DE' => self::INFO_URL]),
        )));
    }
}
