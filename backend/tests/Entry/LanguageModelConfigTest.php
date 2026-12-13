<?php

declare(strict_types=1);

namespace CommonSight\Tests\Entry;

use CommonSight\Config\Config;
use CommonSight\Config\ConfigError;
use CommonSight\Entry\EnvironmentCheck;
use CommonSight\Entry\LanguageModelLoader;
use CommonSight\Entry\LayerLoader;
use CommonSight\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** F-21, F-22, Q-NE-11: the section languageModel of config.php, its check, and the choice of the news layer. */
final class LanguageModelConfigTest extends TestCase
{
    private const PATHS = ['data' => '/srv/data', 'state' => '/srv/state', 'cache' => '/srv/cache', 'locks' => '/srv/locks', 'logs' => '/srv/logs'];
    private const KEY = 'test-key-123';

    /** @return iterable<string, array{array<string, mixed>, string}> section languageModel, key named in the refusal */
    public static function refused(): iterable
    {
        yield 'F-21.AC05.TC01 no ://' => [['model' => 'claude-haiku-5-5', 'settings' => ['apiKey' => self::KEY]], 'languageModel.model'];
        yield 'F-21.AC05.TC02 unknown API' => [['model' => 'foo://bar', 'settings' => ['apiKey' => self::KEY]], 'languageModel.model'];
        yield 'F-21.AC05.TC03 empty model' => [['model' => 'claude://', 'settings' => ['apiKey' => self::KEY]], 'languageModel.model'];
        yield 'F-21.AC05.TC04 settings refused by the plugin' => [['model' => 'claude://claude-haiku-5-5'], 'languageModel.settings.apiKey'];
    }

    /** @param array<string, mixed> $section */
    #[Group('F-21')]
    #[DataProvider('refused')]
    public function testF21AC05TheCheckRefusesTheConfiguration(array $section, string $key): void
    {
        try {
            $config = Config::fromArray(['paths' => self::PATHS, 'languageModel' => $section]);
            (new LanguageModelLoader(Fixtures::generated()))->api($config->languageModel);
            self::fail('accepted: ' . json_encode($section));
        } catch (ConfigError $e) {
            self::assertStringContainsString($key, $e->getMessage());
        }
    }

    #[Group('F-21')]
    public function testF21AC06TC01TheCheckShowsApiAndModelButNotTheKey(): void
    {
        $config = Config::fromArray(['paths' => self::PATHS, 'languageModel' => ['model' => 'claude://claude-haiku-5-5', 'settings' => ['apiKey' => self::KEY]]]);
        self::assertNotNull((new LanguageModelLoader(Fixtures::generated()))->api($config->languageModel));

        [$passed, $line] = EnvironmentCheck::languageModel($config->languageModel);

        self::assertTrue($passed);
        self::assertStringContainsString('claude', $line);
        self::assertStringContainsString('claude-haiku-5-5', $line);
        self::assertStringContainsString('apiKey set', $line);
        self::assertStringNotContainsString(self::KEY, $line);
    }

    #[Group('F-22')]
    public function testF22AC01TheTimeoutIsTheLimitOfTheModelRequests(): void
    {
        $config = Config::fromArray(['paths' => self::PATHS, 'languageModel' => ['model' => 'claude://claude-haiku-5-5', 'settings' => ['apiKey' => self::KEY], 'timeoutSec' => 2]]);

        self::assertNotNull($config->languageModel);
        self::assertSame(2, $config->languageModel->httpLimits($config->http)->requestTimeoutFor('language-model'));
        self::assertSame(18, $config->languageModel->httpLimits($config->http)->requestTimeoutFor('news-orf'), 'other sources keep theirs');
    }

    #[Group('F-21')]
    public function testF21AC02OneRequestWithoutARetry(): void
    {
        $config = Config::fromArray(['paths' => self::PATHS, 'languageModel' => ['model' => 'claude://claude-haiku-5-5', 'settings' => ['apiKey' => self::KEY]]]);

        self::assertNotNull($config->languageModel);
        $limits = $config->languageModel->httpLimits($config->http);
        self::assertSame(1, $limits->attemptsFor('language-model'), 'a retry would be billed twice and counted once (F-22)');
        self::assertSame(2, $limits->attemptsFor('news-orf'), 'other sources keep their retry');
    }

    #[Group('F-22')]
    public function testF22AC03TC01Defaults(): void
    {
        $settings = Config::fromArray(['paths' => self::PATHS, 'languageModel' => ['model' => 'claude://claude-haiku-5-5', 'settings' => ['apiKey' => self::KEY]]])->languageModel;

        self::assertNotNull($settings);
        self::assertSame(30, $settings->timeoutSec);
        self::assertSame(1000, $settings->maxRequestsPerDay);
        self::assertStringContainsString('30 s', EnvironmentCheck::languageModel($settings)[1]);
        self::assertStringContainsString('1000 requests', EnvironmentCheck::languageModel($settings)[1]);
    }

    #[Group('F-21')]
    public function testWithoutTheSectionThereIsNoModel(): void
    {
        $config = Config::fromArray(['paths' => self::PATHS]);

        self::assertNull($config->languageModel);
        self::assertNull((new LanguageModelLoader(Fixtures::generated()))->api(null));
        self::assertStringContainsString('none', EnvironmentCheck::languageModel(null)[1]);
    }

    #[Group('Q-NE-11')]
    public function testQNE11AC04TC01TheDefaultIsAll(): void
    {
        self::assertSame('all', $this->layers([])->settingsOf('news')->choice('modelScope'));
        self::assertSame('keywordMatches', $this->layers(['modelScope' => 'keywordMatches'])->settingsOf('news')->choice('modelScope'));
    }

    #[Group('Q-NE-11')]
    public function testQNE11AC04TC02AnotherValueIsRefused(): void
    {
        $this->expectException(ConfigError::class);
        $this->expectExceptionMessage('layers.news.settings.modelScope');

        $this->layers(['modelScope' => 'alle'])->settingsOf('news');
    }

    /** @param array<string, mixed> $settings of the news layer */
    private function layers(array $settings): LayerLoader
    {
        $config = Config::fromArray(['paths' => self::PATHS, 'layers' => $settings === [] ? [] : ['news' => ['settings' => $settings]]]);

        return new LayerLoader(Fixtures::generated(), dirname(Fixtures::backendDir()) . '/plugins', $config);
    }
}
