<?php

declare(strict_types=1);

namespace CommonSight\Plugin\PlaceholderIntegration\Tests;

use CommonSight\Model\Decoded;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Plugin\PlaceholderIntegration\PlaceholderFactory;
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Sdk\Integration\Integration;
use CommonSight\Sdk\Integration\IntegrationEnvironment;
use CommonSight\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\TestCase;

/** The placeholder integration: a button on warnings and on IT security entries that only says that no plugin is available. */
final class PlaceholderTest extends TestCase
{
    public function testOffersOneActionOnWarningsAndOneOnItSecurityEntries(): void
    {
        $description = (new PlaceholderFactory())->describe();

        self::assertSame('placeholder', $description->id);
        self::assertCount(2, $description->actions);
        $action = $description->actions[0];
        self::assertSame(['placeholder', 'warnings', 'warning', 'integration.placeholder.label'], [$action->id, $action->layer, $action->kind, $action->label->key]);
        self::assertNull($action->confirmLabel, 'the dialog says "Absenden"');
        $advisory = $description->actions[1];
        self::assertSame(['placeholder-advisory', 'itsecurity', 'advisory', 'integration.placeholder.label'], [$advisory->id, $advisory->layer, $advisory->kind, $advisory->label->key]);
    }

    public function testIsAlwaysAvailable(): void
    {
        self::assertSame(ActionState::AVAILABLE, $this->integration()->state('placeholder', $this->subject())->state);
    }

    public function testThePreviewSaysThatNoPluginIsAvailableAndThereIsNothingToCarryOut(): void
    {
        $preview = $this->integration()->preview('placeholder', $this->subject());

        self::assertSame('Kein Plugin verfügbar', $preview->title);
        self::assertSame(['Für diese Meldung ist noch kein Plugin eingerichtet, das eine Aktion ausführt.'], $preview->lines);
        self::assertFalse($preview->runnable);
    }

    public function testSendsNothing(): void
    {
        $http = new FakeHttpClient();
        $integration = (new PlaceholderFactory())->create(new IntegrationEnvironment(Decoded::of([]), $http));
        $integration->state('placeholder', $this->subject());
        $integration->preview('placeholder', $this->subject());

        self::assertSame([], $http->requests);
    }

    private function integration(): Integration
    {
        return (new PlaceholderFactory())->create(new IntegrationEnvironment(Decoded::of([]), new FakeHttpClient()));
    }

    private function subject(): ActionSubject
    {
        return new ActionSubject(LayerId::from('warnings'), Scope::AT, Decoded::of(['id' => 'w1', 'kind' => 'warning']), [], 'https://lagezentrum.example/');
    }
}
