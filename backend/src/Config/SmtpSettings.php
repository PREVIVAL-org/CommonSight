<?php

declare(strict_types=1);

namespace CommonSight\Config;

/**
 * The mail server the notifications are handed to (`notify.smtp`): host, port, how the connection is secured and the
 * login. Without a user the server is used without login (e.g. a local mail catcher).
 */
final readonly class SmtpSettings
{
    public const ENCRYPTIONS = ['starttls', 'ssl', 'none'];

    public function __construct(
        public string $host,
        public int $port = 587,
        /** 'starttls' (port 587), 'ssl' (TLS from the first byte, port 465) or 'none' */
        public string $encryption = 'starttls',
        public ?string $user = null,
        public ?string $password = null,
    ) {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9.-]{0,252}$/D', $host) !== 1) {
            throw new ConfigError('notify.smtp.host must be the name of the mail server, e.g. \'mail.example.org\'');
        }
        if ($port < 1 || $port > 65535) {
            throw new ConfigError('notify.smtp.port must be a port number, e.g. 587');
        }
        if (!in_array($encryption, self::ENCRYPTIONS, true)) {
            throw new ConfigError('notify.smtp.encryption must be one of ' . implode(', ', self::ENCRYPTIONS));
        }
        if (($user === null) !== ($password === null)) {
            throw new ConfigError('notify.smtp: user and password belong together');
        }
        if ($user !== null && $encryption === 'none') {
            throw new ConfigError('notify.smtp: a login needs encryption (starttls or ssl), the password would travel in the clear');
        }
    }
}
