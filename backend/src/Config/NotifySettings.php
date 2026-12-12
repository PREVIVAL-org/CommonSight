<?php

declare(strict_types=1);

namespace CommonSight\Config;

/**
 * Mail to the operator about sources that keep failing (`notify`, Architecture 12.3): who gets it, from which address,
 * through which mail server, and how long a source must be without success before it counts as failing.
 */
final readonly class NotifySettings
{
    /** @param list<string> $to */
    public function __construct(
        public array $to,
        public string $from,
        public SmtpSettings $smtp,
        /** names the installation in the subject, e.g. 'CommonSight Lagezentrum' */
        public string $label = 'CommonSight',
        /** without success for this long with an error that does not pass by itself (HTTP 404, unreadable answer) */
        public int $permanentAfterSec = 3600,
        /** without success for this long with an error that often passes by itself (timeout, HTTP 5xx) */
        public int $transientAfterSec = 21600,
        /** while sources keep failing, a reminder after this long */
        public int $reminderSec = 86400,
    ) {
        if ($to === []) {
            throw new ConfigError('notify.to must name at least one address, e.g. [\'admin@example.org\']');
        }
        foreach ([...$to, $from] as $address) {
            if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
                throw new ConfigError(sprintf('notify: \'%s\' is no e-mail address (to, from)', $address));
            }
        }
        if ($label === '' || preg_match('/[\x00-\x1f\x7f]/', $label) === 1) {
            throw new ConfigError('notify.label must be a short name without line breaks');
        }
        if (min($permanentAfterSec, $transientAfterSec, $reminderSec) < 1) {
            throw new ConfigError('notify: permanentAfterSec, transientAfterSec and reminderSec must be positive integers');
        }
    }
}
