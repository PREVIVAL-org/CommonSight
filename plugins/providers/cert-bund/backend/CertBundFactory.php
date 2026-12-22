<?php

declare(strict_types=1);

namespace CommonSight\Plugin\CertBund;

use CommonSight\Model\Value\Scope;
use CommonSight\Sdk\Plugin\Attribution;
use CommonSight\Sdk\Plugin\License;
use CommonSight\Sdk\Plugin\PluginEnvironment;
use CommonSight\Sdk\Plugin\SourceDescription;
use CommonSight\Sdk\Plugin\SourcePlugin;
use CommonSight\Sdk\Plugin\SourcePluginFactory;
use CommonSight\Sdk\Plugin\SourceSchedule;
use CommonSight\Sdk\Source\DetailEnrichment;
use CommonSight\Sdk\Source\DetailPlan;
use CommonSight\Sdk\Source\JsonBody;
use CommonSight\Sdk\Source\SourceExpectations;
use CommonSight\Sdk\Text\TextCleaner;
use CommonSight\Sdk\Text\UtcTimeParser;

/** The critical advisories of CERT-Bund (BSI Warn- und Informationsdienst) of the last 7 days, with their level (Q-IT-11). */
final class CertBundFactory implements SourcePluginFactory
{
    /** Every 30 minutes, up to three pages per run (Q-IT-09). */
    private const INTERVAL_SEC = 1800;
    /** Short texts read per run; the others follow in the next runs (Q-IT-16). */
    private const DOCUMENTS_PER_RUN = 10;

    public function describe(): SourceDescription
    {
        return new SourceDescription(
            id: CertBundPlugin::SOURCE_ID,
            name: 'BSI · CERT-Bund',
            attribution: new Attribution('IT security: CERT-Bund (BSI Warn- und Informationsdienst)', 'https://wid.cert-bund.de/portal/wid/securityadvisory', new License('BSI terms of use: non-commercial use serving IT security, source named', 'https://www.bsi.bund.de/DE/Service/Nutzungsbedingungen/Nutzungsbedingungen_node.html')),
            layer: 'itsecurity',
            // Every country: what a product advisory says holds in all of them (Q-IT-18).
            scopes: Scope::countries(),
            schedule: new SourceSchedule(self::INTERVAL_SEC),
            expectations: SourceExpectations::events(),
            order: 30,
        );
    }

    public function create(PluginEnvironment $environment): SourcePlugin
    {
        return new CertBundPlugin(
            $environment->http,
            new CertBundParser(new JsonBody(), new UtcTimeParser(), new TextCleaner()),
            new DetailEnrichment($environment->http, $environment->store, new DetailPlan(self::DOCUMENTS_PER_RUN)),
            new CertBundSummary(new JsonBody(), new TextCleaner()),
        );
    }
}
