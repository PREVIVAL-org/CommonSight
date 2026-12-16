<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Msg;
use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\Integration;
use CommonSight\Sdk\Integration\IntegrationDescription;
use CommonSight\Sdk\Integration\IntegrationEnvironment;
use CommonSight\Sdk\Integration\IntegrationFactory;

/**
 * Integration `woltlab-thread` (REQUIREMENTS 13.2): "Thema im Forum erstellen" on every warning, carried out by the
 * forum package in `forum-package/` that the forum's administrator installs. Settings: see ForumSettings.
 */
final class WoltlabThreadFactory implements IntegrationFactory
{
    public const ID = 'woltlab-thread';

    public function describe(): IntegrationDescription
    {
        return new IntegrationDescription(self::ID, 'WoltLab-Forum', [new ActionDescription(
            'thread',
            'warnings',
            'warning',
            new Msg('integration.woltlab-thread.label'),
            new Msg('integration.woltlab-thread.confirm'),
        )]);
    }

    public function create(IntegrationEnvironment $environment): Integration
    {
        $settings = ForumSettings::from($environment->settings);

        return new WoltlabThread(new ForumClient($environment->http, $settings, static fn(): int => time()), $settings);
    }
}
