<?php

declare(strict_types=1);

namespace CommonSight\Entry;

use CommonSight\Model\Decoded;

/** The start page of the site, one level above api/, from the server variables of a request to api/*.php. */
final class PageAddress
{
    public static function of(Decoded $server): string
    {
        $https = $server->get('HTTPS')->string() === 'on' || $server->get('REQUEST_SCHEME')->string() === 'https';
        $path = (string) strtok($server->get('REQUEST_URI')->string() ?? '/', '?');

        return ($https ? 'https' : 'http') . '://' . ($server->get('HTTP_HOST')->string() ?? 'localhost') . rtrim(dirname($path, 2), '/') . '/';
    }
}
