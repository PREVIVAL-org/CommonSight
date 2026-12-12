<?php

declare(strict_types=1);

namespace CommonSight\Infrastructure\Mail;

use CommonSight\Model\Notify\Mail;

/**
 * A mail as it goes over the line (RFC 5322): headers and the body as base64, so no line of the text can be too long,
 * end the mail early (a single dot) or break on a server without 8-bit support.
 */
final class MailMessage
{
    /** @param list<string> $to */
    public static function format(Mail $mail, string $from, array $to, int $timestamp, string $messageId): string
    {
        // A line break in the subject would start a header of its own.
        $subject = trim((string) preg_replace('/[\x00-\x1f\x7f]+/', ' ', $mail->subject));
        $headers = [
            'Date: ' . gmdate('D, d M Y H:i:s', $timestamp) . ' +0000',
            'From: ' . $from,
            'To: ' . implode(', ', $to),
            'Subject: ' . (preg_match('/[^\x20-\x7e]/', $subject) === 1 ? self::encodedWords($subject) : $subject),
            'Message-ID: <' . $messageId . '>',
            'Auto-Submitted: auto-generated',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        return implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($mail->body), 76, "\r\n"));
    }

    /**
     * Text with other characters than ASCII as encoded words (RFC 2047): each at most 75 characters long and cut between
     * characters, on a line of its own.
     */
    private static function encodedWords(string $text): string
    {
        $words = [];
        for ($rest = $text; $rest !== '';) {
            // 45 bytes are 60 characters of base64, 72 with the frame of the word.
            $part = mb_strcut($rest, 0, 45, 'UTF-8');
            if ($part === '') {
                $part = $rest; // Not UTF-8: nothing to cut between.
            }
            $words[] = '=?UTF-8?B?' . base64_encode($part) . '?=';
            $rest = substr($rest, strlen($part));
        }

        return implode("\r\n ", $words);
    }
}
