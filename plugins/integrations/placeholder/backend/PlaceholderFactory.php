<?php

declare(strict_types=1);

namespace CommonSight\Plugin\PlaceholderIntegration;

use CommonSight\Model\Msg;
use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\Integration;
use CommonSight\Sdk\Integration\IntegrationDescription;
use CommonSight\Sdk\Integration\IntegrationEnvironment;
use CommonSight\Sdk\Integration\IntegrationFactory;

/**
 * Placeholder integration: one action on every warning and one on every IT security entry; both only say that no plugin
 * is available. For trying the buttons and the dialog of the integrations (REQUIREMENTS 13) before a real integration
 * exists. No settings.
 */
final class PlaceholderFactory implements IntegrationFactory
{
    public const ID = 'placeholder';

    public function describe(): IntegrationDescription
    {
        return new IntegrationDescription(self::ID, 'Platzhalter', [
            new ActionDescription('placeholder', 'warnings', 'warning', new Msg('integration.placeholder.label')),
            new ActionDescription('placeholder-advisory', 'itsecurity', 'advisory', new Msg('integration.placeholder.label')),
        ]);
    }

    public function create(IntegrationEnvironment $environment): Integration
    {
        return new Placeholder();
    }
}
