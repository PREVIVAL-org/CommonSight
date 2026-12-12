<?php

declare(strict_types=1);

namespace CommonSight\Infrastructure\Mail;

use CommonSight\Config\NotifySettings;
use CommonSight\Model\Notify\Mail;
use CommonSight\Port\Logger;
use CommonSight\Port\Mailer;
use CommonSight\Port\MailError;

/**
 * Hands a mail to the mail server of the configuration (`notify.smtp`) over SMTP: secured with STARTTLS or TLS from the
 * first byte, with login if a user is set. The project ships no mail library; this is the small part of SMTP a
 * notification needs.
 */
final class SmtpMailer implements Mailer
{
    /** @var \Closure(): SmtpSession */
    private readonly \Closure $open;

    /** @param (\Closure(): SmtpSession)|null $open another way to the mail server, for tests */
    public function __construct(private readonly NotifySettings $settings, private readonly ?Logger $log = null, ?\Closure $open = null)
    {
        $this->open = $open ?? static fn(): SmtpSession => SmtpSession::open($settings->smtp);
    }

    public function send(Mail $mail): void
    {
        $session = ($this->open)();
        try {
            $this->login($session, $this->greet($session));
            $session->command('MAIL FROM:<' . $this->settings->from . '>', 250);
            $this->recipients($session);
            $session->command('DATA', 354);
            $id = bin2hex(random_bytes(12)) . '@' . $this->domain();
            $session->command(MailMessage::format($mail, $this->settings->from, $this->settings->to, time(), $id) . "\r\n.", 250);
        } finally {
            $session->close();
        }
    }

    /** @return string what the mail server offers (the answer to EHLO on the connection as it is used) */
    private function greet(SmtpSession $session): string
    {
        $session->expect(220);
        $offered = $session->command('EHLO ' . $this->domain(), 250);
        if ($this->settings->smtp->encryption !== 'starttls') {
            return $offered;
        }
        if (preg_match('/^250[ -]STARTTLS\b/mi', $offered) !== 1) {
            throw new MailError('The mail server does not offer STARTTLS on this port; notify.smtp.encryption \'ssl\' (usually port 465) or another port may fit');
        }
        $session->command('STARTTLS', 220);
        $session->startTls();

        return $session->command('EHLO ' . $this->domain(), 250);
    }

    /** Logs in with LOGIN, or with PLAIN where the server offers only that. */
    private function login(SmtpSession $session, string $offered): void
    {
        $smtp = $this->settings->smtp;
        if ($smtp->user === null || $smtp->password === null) {
            return;
        }
        $mechanisms = preg_match('/^250[ -]AUTH[ =](.*)$/mi', $offered, $m) === 1 ? preg_split('/\s+/', strtoupper(trim($m[1]))) ?: [] : ['LOGIN'];
        if (in_array('LOGIN', $mechanisms, true)) {
            $session->command('AUTH LOGIN', 334);
            $session->command(base64_encode($smtp->user), 334);
            $session->command(base64_encode($smtp->password), 235);
        } elseif (in_array('PLAIN', $mechanisms, true)) {
            $session->command('AUTH PLAIN ' . base64_encode("\0" . $smtp->user . "\0" . $smtp->password), 235);
        } else {
            throw new MailError('The mail server offers no login this client knows (LOGIN, PLAIN), only: ' . implode(' ', $mechanisms));
        }
    }

    /**
     * A recipient the server refuses (a mailbox that is gone) must not keep the mail from the others: it is logged, and
     * the mail goes to the rest. Only when nobody is left the mail fails.
     */
    private function recipients(SmtpSession $session): void
    {
        $refused = [];
        foreach ($this->settings->to as $recipient) {
            try {
                $session->command('RCPT TO:<' . $recipient . '>', 250, 251);
            } catch (MailError $e) {
                $refused[$recipient] = $e->getMessage();
            }
        }
        if (count($refused) === count($this->settings->to)) {
            throw new MailError('No recipient accepted: ' . implode('; ', $refused));
        }
        foreach ($refused as $recipient => $reason) {
            $this->log?->log('warning', 'notify.recipientRefused', ['recipient' => $recipient, 'reason' => $reason]);
        }
    }

    /** The domain of the sender names this client to the mail server. */
    private function domain(): string
    {
        return substr((string) strrchr($this->settings->from, '@'), 1);
    }
}
