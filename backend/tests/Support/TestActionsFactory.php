<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Model\Msg;
use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\Integration;
use CommonSight\Sdk\Integration\IntegrationDescription;
use CommonSight\Sdk\Integration\IntegrationEnvironment;
use CommonSight\Sdk\Integration\IntegrationFactory;

/**
 * The test integration `test-actions` (doc/testcases/X-0*): the action `note` for warnings; its optional setting
 * `answer` must be a string. Its other system is a ScriptedIntegration.
 */
final class TestActionsFactory implements IntegrationFactory
{
    public function describe(): IntegrationDescription
    {
        return new IntegrationDescription('test-actions', 'Test', [new ActionDescription(
            'note',
            'warnings',
            'warning',
            new Msg('integration.test-actions.note.label'),
            new Msg('integration.test-actions.note.confirm'),
        )]);
    }

    public function create(IntegrationEnvironment $environment): Integration
    {
        $answer = $environment->settings->get('answer');
        if (!$answer->isNull() && $answer->string() === null) {
            throw new \InvalidArgumentException('answer: a text');
        }

        return new ScriptedIntegration();
    }
}
