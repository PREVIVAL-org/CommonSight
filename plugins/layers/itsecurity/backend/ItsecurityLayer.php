<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ItsecurityLayer;

use CommonSight\Model\Decoded;
use CommonSight\Model\Msg;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Sdk\Layer\ItemDeduplicator;
use CommonSight\Sdk\Layer\LayerDefinition;
use CommonSight\Sdk\Layer\LayerPlugin;
use CommonSight\Sdk\Layer\LayerSources;
use CommonSight\Sdk\Layer\NewestFirstSorter;
use CommonSight\Sdk\Layer\RecentItemFilter;

/**
 * The advisories of the last 30 days that concern private persons (Q-IT-12, Q-IT-13), newest first (Q-IT-07); no regions,
 * an advisory has no location (Q-IT-02). Every country gets the advisories of all authorities (Q-IT-18); one on payment
 * or accounts names the country of its issuer as the one it concerns (Q-IT-19).
 */
final class ItsecurityLayer implements LayerPlugin
{
    private const WINDOW_SEC = 30 * 86400;

    public function __construct(
        private readonly Decoded $names,
    ) {}

    public function definition(Scope $scope, LayerSources $sources): LayerDefinition
    {
        [$name, $url] = $sources->nameAndLink($scope, $this->names);
        $steps = [new PrivateUseFilter(new CategoryKeywords()), new CountryRelated(), new RecentItemFilter(self::WINDOW_SEC), new ItemDeduplicator(), new NewestFirstSorter()];

        return new LayerDefinition(LayerId::from('itsecurity'), $scope, $name, $url, new Msg('layer.itsecurity.note'), $steps, new OverviewStatsBuilder($scope));
    }
}
