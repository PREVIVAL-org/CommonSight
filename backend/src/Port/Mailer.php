<?php

declare(strict_types=1);

namespace CommonSight\Port;

use CommonSight\Model\Notify\Mail;

/** Hands a mail to the operator's mail server. */
interface Mailer
{
    /** @throws MailError if the mail server did not accept the mail */
    public function send(Mail $mail): void;
}
