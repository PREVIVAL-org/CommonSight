<?php

declare(strict_types=1);

namespace CommonSight\Config;

/**
 * The language model of config.php (`languageModel`, F-21, F-22): API and model from `model` (`<api>://<model>`), the
 * settings of the API (validated by its plugin), the time per request and the requests per UTC day.
 */
final readonly class LanguageModelSettings
{
    /** The requests to the model are marked with this id, so that their own timeout applies. */
    private const SOURCE_ID = 'language-model';

    /** @param array<mixed> $settings */
    public function __construct(
        public string $api,
        public string $model,
        public array $settings = [],
        public int $timeoutSec = 30,
        public int $maxRequestsPerDay = 1000,
    ) {}

    /**
     * @param array<mixed> $settings
     * @throws ConfigError if the URI is not `<api>://<model>`
     */
    public static function fromUri(string $uri, array $settings, int $timeoutSec, int $maxRequestsPerDay): self
    {
        if (preg_match('#^([a-z][a-z0-9-]{0,30})://([A-Za-z0-9][A-Za-z0-9._:@/-]*)$#', $uri, $parts) !== 1) {
            throw new ConfigError('languageModel.model must be <api>://<model>, e.g. \'claude://claude-haiku-5-5\'');
        }

        return new self($parts[1], $parts[2], $settings, $timeoutSec, $maxRequestsPerDay);
    }

    /** As in config.php, e.g. claude://claude-haiku-5-5. */
    public function uri(): string
    {
        return $this->api . '://' . $this->model;
    }

    /**
     * The limits of the HTTP client with the timeout of the model for its requests. They are sent once: a retry would be
     * billed twice but counted once against the daily limit (F-21.AC02, F-22).
     */
    public function httpLimits(HttpLimits $limits): HttpLimits
    {
        return $limits->withRequestTimeout(self::SOURCE_ID, $this->timeoutSec)->withoutRetry(self::SOURCE_ID);
    }
}
