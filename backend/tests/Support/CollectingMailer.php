<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Model\Notify\Mail;
use CommonSight\Port\Mailer;
use CommonSight\Port\MailError;

/** Keeps the mails instead of sending them; can refuse like a mail server that is down. */
final class CollectingMailer implements Mailer
{
    /** @var list<Mail> */
    public array $mails = [];
    public bool $down = false;

    public function send(Mail $mail): void
    {
        if ($this->down) {
            throw new MailError('Cannot connect to mail.example.org:587');
        }
        $this->mails[] = $mail;
    }
}
