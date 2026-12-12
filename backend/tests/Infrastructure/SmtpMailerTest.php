<?php

declare(strict_types=1);

namespace CommonSight\Tests\Infrastructure;

use CommonSight\Config\NotifySettings;
use CommonSight\Config\SmtpSettings;
use CommonSight\Infrastructure\Mail\SmtpMailer;
use CommonSight\Infrastructure\Mail\SmtpSession;
use CommonSight\Infrastructure\Storage\AtomicFile;
use CommonSight\Infrastructure\Storage\NotifyStateFile;
use CommonSight\Model\Notify\Mail;
use CommonSight\Model\Notify\NotifyState;
use CommonSight\Model\Notify\Outage;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\MailError;
use CommonSight\Tests\Support\CollectingLogger;
use CommonSight\Tests\Support\TempDir;
use PHPUnit\Framework\TestCase;

/**
 * The SMTP dialogue of a notification against the answers of a mail server (a socket pair: the answers are queued, what
 * the mailer wrote is read afterwards), and the state file of what the operator was told.
 */
final class SmtpMailerTest extends TestCase
{
    public function testSpeaksSmtpAndSendsTheMailAsBase64(): void
    {
        [$mailer, $server] = $this->mailer(['220 mail.example.org ESMTP', '250-mail.example.org', '250 AUTH LOGIN', '250 OK', '250 OK', '250 OK', '354 Go ahead', '250 Queued']);

        $mailer->send(new Mail("[CommonSight] Störung:\r\nBcc: x@example.org", "Zeile 1\n.\nGrüße\n"));

        $sent = (string) stream_get_contents($server);
        [$commands, $message] = explode("DATA\r\n", $sent);
        self::assertSame("EHLO example.org\r\nMAIL FROM:<cs@example.org>\r\nRCPT TO:<admin@example.org>\r\nRCPT TO:<ops@example.org>\r\n", $commands);
        self::assertStringContainsString("From: cs@example.org\r\nTo: admin@example.org, ops@example.org\r\n", $message);
        self::assertStringContainsString('Subject: =?UTF-8?B?' . base64_encode('[CommonSight] Störung: Bcc: x@example.org') . "?=\r\n", $message, 'no header of its own from a line break');
        self::assertMatchesRegularExpression('/^Message-ID: <[0-9a-f]{24}@example\.org>\r$/m', $message);
        self::assertStringEndsWith("\r\n\r\n" . base64_encode("Zeile 1\n.\nGrüße\n") . "\r\n.\r\nQUIT\r\n", $message);
    }

    public function testARefusalOfTheMailServerIsAMailError(): void
    {
        // The server's end is kept: without it the connection would be closed before the mailer writes.
        [$mailer, $server] = $this->mailer(['220 mail.example.org ESMTP', '250 OK', '250 OK', '550 5.1.1 User unknown', '550 5.1.1 User unknown']);
        self::assertIsResource($server);

        $this->expectException(MailError::class);
        $this->expectExceptionMessage('No recipient accepted: Mail server refused: 550 5.1.1 User unknown');

        $mailer->send(new Mail('x', 'y'));
    }

    public function testARefusedRecipientDoesNotKeepTheMailFromTheOthers(): void
    {
        $log = new CollectingLogger();
        [$mailer, $server] = $this->mailer(['220 mail.example.org ESMTP', '250 OK', '250 OK', '550 5.1.1 User unknown', '251 User not local; will forward', '354 Go ahead', '250 Queued'], null, $log);

        $mailer->send(new Mail('x', 'y'));

        self::assertStringContainsString("RCPT TO:<ops@example.org>\r\nDATA\r\n", (string) stream_get_contents($server));
        self::assertSame(['notify.recipientRefused'], $log->events());
    }

    public function testLogsInWithPlainWhereTheServerOffersOnlyThat(): void
    {
        $smtp = new SmtpSettings('mail.example.org', 465, 'ssl', 'cs', 'secret');
        [$mailer, $server] = $this->mailer(['220 mail.example.org ESMTP', '250-mail.example.org', '250 AUTH PLAIN CRAM-MD5', '235 OK', '250 OK', '250 OK', '250 OK', '354 Go ahead', '250 Queued'], $smtp);

        $mailer->send(new Mail('x', 'y'));

        self::assertStringContainsString('AUTH PLAIN ' . base64_encode("\0cs\0secret") . "\r\nMAIL FROM", (string) stream_get_contents($server));
    }

    public function testStartTlsThatTheServerDoesNotOfferIsNamed(): void
    {
        [$mailer, $server] = $this->mailer(['220 mail.example.org ESMTP', '250-mail.example.org', '250 AUTH LOGIN'], new SmtpSettings('mail.example.org'));

        self::assertIsResource($server);
        $this->expectException(MailError::class);
        $this->expectExceptionMessage('does not offer STARTTLS');

        $mailer->send(new Mail('x', 'y'));
    }

    public function testKeepsWhatTheOperatorWasTold(): void
    {
        $dir = TempDir::create('notify');
        try {
            $store = new NotifyStateFile($dir, new AtomicFile());
            self::assertSame([], $store->read()->outages, 'nothing told yet');
            $at = UtcInstant::fromIso('2026-12-10T12:00:00Z');
            $state = new NotifyState(['ehyd-AT' => new Outage('ehyd-AT', 'eHYD', 'water', 'clientError: HTTP 404', $at, 74, $at->plusSeconds(3600)), 'paa-border' => new Outage('paa-border', 'PAA', 'radiation', 'timeout: x', null, 3, $at)], $at->plusSeconds(3600));

            $store->write($state);

            self::assertEquals($state, $store->read());
            TempDir::write($dir . '/notify.json', '{"outages": [{"sourceName": "x"}]}');
            self::assertSame([], $store->read()->outages, 'a broken file counts as nothing told');
        } finally {
            TempDir::remove($dir);
        }
    }

    /**
     * @param list<string> $answers the answers of the mail server, in order
     * @return array{SmtpMailer, resource} the mailer and the server's end of the connection
     */
    private function mailer(array $answers, ?SmtpSettings $smtp = null, ?CollectingLogger $log = null): array
    {
        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        self::assertIsArray($pair);
        [$client, $server] = $pair;
        fwrite($server, implode("\r\n", $answers) . "\r\n");
        stream_set_blocking($server, false);
        $settings = new NotifySettings(['admin@example.org', 'ops@example.org'], 'cs@example.org', $smtp ?? new SmtpSettings('mail.example.org', 25, 'none'));

        return [new SmtpMailer($settings, $log, static fn(): SmtpSession => new SmtpSession($client)), $server];
    }
}
