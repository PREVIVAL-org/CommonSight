<?php

declare(strict_types=1);

namespace CommonSight\Infrastructure\Mail;

use CommonSight\Config\SmtpSettings;
use CommonSight\Port\MailError;

/** A connection to a mail server: sends a command and reads the answer, which must carry the expected code (RFC 5321). */
final class SmtpSession
{
    private const TIMEOUT_SEC = 15;

    /** @param resource $stream */
    public function __construct(private $stream) {}

    public static function open(SmtpSettings $smtp): self
    {
        $address = ($smtp->encryption === 'ssl' ? 'ssl://' : 'tcp://') . $smtp->host . ':' . $smtp->port;
        // A failed TLS handshake (certificate, no TLS on this port) leaves no message in $message, only PHP warnings; the
        // first of them names the cause.
        $warnings = [];
        set_error_handler(static function (int $level, string $warning) use (&$warnings): bool {
            $warnings[] = $warning;

            return true;
        });
        try {
            $stream = stream_socket_client($address, $code, $message, self::TIMEOUT_SEC);
        } finally {
            restore_error_handler();
        }
        if ($stream === false) {
            $cause = $message !== '' ? $message : (string) preg_replace('/^stream_socket_client\(\): /', '', $warnings[0] ?? 'error ' . $code);

            throw new MailError(sprintf('Cannot connect to %s:%d: %s', $smtp->host, $smtp->port, $cause));
        }
        stream_set_timeout($stream, self::TIMEOUT_SEC);

        return new self($stream);
    }

    /** Sends a line (or the lines of the mail) and returns the answer. */
    public function command(string $line, int ...$expected): string
    {
        if (@fwrite($this->stream, $line . "\r\n") === false) {
            throw new MailError('Connection to the mail server lost');
        }

        return $this->expect(...$expected);
    }

    /** Reads an answer, which may span lines ("250-…" continues, "250 …" ends); its code must be one of the expected. */
    public function expect(int ...$expected): string
    {
        $answer = '';
        do {
            $line = fgets($this->stream, 2048);
            if ($line === false) {
                throw new MailError('No answer of the mail server (expected ' . implode(' or ', $expected) . ')');
            }
            $answer .= $line;
        } while (isset($line[3]) && $line[3] === '-');
        if (!in_array((int) substr($line, 0, 3), $expected, true)) {
            throw new MailError('Mail server refused: ' . trim($line));
        }

        return $answer;
    }

    /** Secures the connection after STARTTLS. */
    public function startTls(): void
    {
        if (@stream_socket_enable_crypto($this->stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
            throw new MailError('The mail server offered STARTTLS, but the connection could not be secured');
        }
    }

    public function close(): void
    {
        @fwrite($this->stream, "QUIT\r\n");
        fclose($this->stream);
    }
}
