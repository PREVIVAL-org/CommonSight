<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Plugin;

/**
 * The licence or terms of use under which a source's data are used, with a link to their text; shown in the licence
 * section of the data sources. Where the provider names no licence, the name says so and the link goes to the terms
 * or the legal notice that apply (README, terms of use of the data sources).
 */
final readonly class License
{
    public function __construct(public string $name, public string $url)
    {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('License without name');
        }
        if (preg_match('#^https?://#i', $url) !== 1) {
            throw new \InvalidArgumentException('License link must be http(s): ' . $url);
        }
    }

    public static function ccBy4(): self
    {
        return new self('CC BY 4.0', 'https://creativecommons.org/licenses/by/4.0/');
    }

    public static function cc0(): self
    {
        return new self('CC0 1.0', 'https://creativecommons.org/publicdomain/zero/1.0/');
    }
}
