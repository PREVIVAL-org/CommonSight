<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration;

use CommonSight\Model\Decoded;
use CommonSight\Model\Msg;
use CommonSight\Sdk\Integration\ActionChoice;
use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\Integration;
use CommonSight\Sdk\Integration\IntegrationDescription;
use CommonSight\Sdk\Integration\IntegrationEnvironment;
use CommonSight\Sdk\Integration\IntegrationFactory;

/**
 * Integration `woltlab-thread` (REQUIREMENTS 13.2, 13.3): "Thema im Forum erstellen" on every warning and, with the
 * setting `advisoryBoard`, on every IT security entry (X-WT-10), carried out by the forum package in `forum-package/`
 * that the forum's administrator installs. Settings: see ForumSettings.
 */
final class WoltlabThreadFactory implements IntegrationFactory, ActionChoice
{
    public const ID = 'woltlab-thread';
    public const THREAD = 'thread';
    public const ADVISORY_THREAD = 'advisory-thread';

    public function describe(): IntegrationDescription
    {
        $label = new Msg('integration.woltlab-thread.label');
        $confirm = new Msg('integration.woltlab-thread.confirm');

        return new IntegrationDescription(self::ID, 'WoltLab-Forum', [
            new ActionDescription(self::THREAD, 'warnings', 'warning', $label, $confirm),
            new ActionDescription(self::ADVISORY_THREAD, 'itsecurity', 'advisory', $label, $confirm),
        ]);
    }

    /** The action for IT security entries only with a board for them (X-WT-10.AC01, AC02). */
    public function offered(Decoded $settings): array
    {
        return ForumSettings::from($settings)->advisoryBoard === null ? [self::THREAD] : [self::THREAD, self::ADVISORY_THREAD];
    }

    public function create(IntegrationEnvironment $environment): Integration
    {
        $settings = ForumSettings::from($environment->settings);

        return new WoltlabThread(new ForumClient($environment->http, $settings, static fn(): int => time()), $settings);
    }
}
