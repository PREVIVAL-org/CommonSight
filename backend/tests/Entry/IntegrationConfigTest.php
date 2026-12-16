<?php

declare(strict_types=1);

namespace CommonSight\Tests\Entry;

use CommonSight\Config\Config;
use CommonSight\Config\ConfigError;
use CommonSight\Entry\IntegrationLoader;
use CommonSight\Infrastructure\Plugin\PluginDiscovery;
use CommonSight\Tests\Support\FakeHttpClient;
use CommonSight\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** X-01: the section integrations of config.php, its check, and the kind of plugin. */
#[Group('X-01')]
final class IntegrationConfigTest extends TestCase
{
    private const PATHS = ['data' => '/srv/data', 'state' => '/srv/state', 'cache' => '/srv/cache', 'locks' => '/srv/locks', 'logs' => '/srv/logs'];

    /** @return iterable<string, array{array<mixed>, string}> section integrations, key named in the refusal */
    public static function refused(): iterable
    {
        yield 'X-01.AC03.TC01 invalid setting' => [['test-actions' => ['settings' => ['answer' => 7]]], 'integrations.test-actions.settings.answer'];
        yield 'X-01.AC03.TC02 unknown integration' => [['does-not-exist' => ['settings' => []]], 'integrations.does-not-exist'];
        yield 'not a list of integrations' => [['test-actions' => 'yes'], 'integrations.test-actions'];
    }

    /** @param array<mixed> $section */
    #[DataProvider('refused')]
    public function testX01AC03TheCheckRefusesTheConfiguration(array $section, string $key): void
    {
        try {
            $config = Config::fromArray(['paths' => self::PATHS, 'integrations' => $section]);
            (new IntegrationLoader(self::plugins(), new FakeHttpClient()))->catalog($config->integrations);
            self::fail('accepted: ' . json_encode($section));
        } catch (ConfigError $e) {
            self::assertStringContainsString($key, $e->getMessage());
        }
    }

    public function testX01AC01WithoutIntegrationsTheCatalogIsEmpty(): void
    {
        foreach ([[], ['integrations' => []]] as $extra) {
            $config = Config::fromArray(['paths' => self::PATHS, ...$extra]);

            self::assertTrue((new IntegrationLoader(self::plugins(), new FakeHttpClient()))->catalog($config->integrations)->isEmpty());
        }
    }

    /** X-01.AC04.TC02: label and confirm label, nothing else. */
    #[\PHPUnit\Framework\Attributes\Group('X-01')]
    public function testX01AC04TC02AnActiveIntegrationOffersItsActionsWithLabelAndConfirmLabel(): void
    {
        $config = Config::fromArray(['paths' => self::PATHS, 'integrations' => ['test-actions' => ['settings' => ['answer' => 'ja']]]]);

        $catalog = (new IntegrationLoader(self::plugins(), new FakeHttpClient()))->catalog($config->integrations);

        self::assertSame([[
            'integration' => 'test-actions',
            'id' => 'note',
            'layer' => 'warnings',
            'kind' => 'warning',
            'label' => ['key' => 'integration.test-actions.note.label'],
            'confirmLabel' => ['key' => 'integration.test-actions.note.confirm'],
        ]], json_decode(json_encode($catalog->descriptions(), JSON_THROW_ON_ERROR), true));
    }

    public function testIntegrationsLieInTheirGroupWithoutFrontend(): void
    {
        $plugins = self::plugins();

        self::assertSame(PluginDiscovery::INTEGRATION, $plugins['test-actions']['kind']);
        self::assertSame('integrations/test-actions', $plugins['test-actions']['dir']);
    }

    /** @return array<string, array{kind: string, factory: string, dir: string}> */
    private static function plugins(): array
    {
        return (new PluginDiscovery(['warnings']))->discover(Fixtures::backendDir() . '/tests/Fixtures/plugins-integrations');
    }
}
