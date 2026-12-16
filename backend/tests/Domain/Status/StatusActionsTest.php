<?php

declare(strict_types=1);

namespace CommonSight\Tests\Domain\Status;

use CommonSight\Domain\Schedule\StalenessPolicy;
use CommonSight\Domain\Status\StatusView;
use CommonSight\Model\Msg;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Integration\ActionDescription;
use CommonSight\Sdk\Integration\IntegrationAction;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** X-01: the status names the active actions, so that the browser knows them without asking api/action.php. */
#[Group('X-01')]
final class StatusActionsTest extends TestCase
{
    public function testX01AC01WithoutIntegrationTheStatusNamesNoActions(): void
    {
        $response = (new StatusView(new StalenessPolicy(3.0)))->response(Scope::AT, ['layers' => []], UtcInstant::fromIso('2026-12-16T12:00:00Z'));

        self::assertArrayNotHasKey('actions', $response);
    }

    /** X-01.AC04.TC01: an action without confirm label carries only its label. */
    public function testX01AC04TC01TheStatusNamesTheActiveActionsWithOnlyTheirLabel(): void
    {
        $action = new IntegrationAction('test-actions', new ActionDescription('note', 'warnings', 'warning', new Msg('integration.test-actions.note.label')));

        $response = (new StatusView(new StalenessPolicy(3.0), actions: [$action]))->response(Scope::AT, ['layers' => []], UtcInstant::fromIso('2026-12-16T12:00:00Z'));

        self::assertSame([[
            'integration' => 'test-actions',
            'id' => 'note',
            'layer' => 'warnings',
            'kind' => 'warning',
            'label' => ['key' => 'integration.test-actions.note.label'],
        ]], json_decode(json_encode($response['actions'], JSON_THROW_ON_ERROR), true));
    }

    public function testTheVersionOfTheStatusChangesWithTheActions(): void
    {
        $action = new IntegrationAction('test-actions', new ActionDescription('note', 'warnings', 'warning', new Msg('integration.test-actions.note.label')));
        $layers = ['layers' => []];

        self::assertNotEquals(
            (new StatusView(new StalenessPolicy(3.0)))->versioned($layers),
            (new StatusView(new StalenessPolicy(3.0), actions: [$action]))->versioned($layers),
            'switching an integration on must not answer 304 to a cached status',
        );
    }
}
