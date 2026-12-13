<?php

declare(strict_types=1);

namespace CommonSight\Domain\Notify;

use CommonSight\Model\Notify\Mail;
use CommonSight\Model\Notify\Outage;
use CommonSight\Model\Value\UtcInstant;

/** Writes the mail of a digest: the subject names what changed, the body lists new, ongoing and resolved outages. */
final readonly class OutageMail
{
    /** More names than this would make the subject unreadable. */
    private const NAMES_IN_SUBJECT = 3;

    public function __construct(private string $label) {}

    public function compose(OutageDigest $digest, UtcInstant $now): Mail
    {
        $sections = [
            $this->section('Failing, reported for the first time', $digest->new, $now),
            $this->section('Still failing', $digest->ongoing, $now),
            $this->section('Resolved (working again, switched off or removed)', $digest->resolved, null),
        ];
        $body = implode("\n", array_filter($sections, static fn(string $s): bool => $s !== ''))
            . "\nAll sources with their state: fetcher.php sources\nSwitch a source off: sources.<id>.enabled in config.php\n";

        return new Mail(sprintf('[%s] %s', $this->label, $this->subject($digest)), $body);
    }

    /** A mail that only shows that sending works (`fetcher.php notify --test`). */
    public function test(UtcInstant $now): Mail
    {
        return new Mail(
            sprintf('[%s] Test of the notifications', $this->label),
            sprintf("This is a test sent by `fetcher.php notify --test` at %s.\nMails about failing sources will arrive like this one.\n", $now->toIso()),
        );
    }

    private function subject(OutageDigest $digest): string
    {
        if ($digest->new !== []) {
            return $this->counted($digest->new, 'Source failing', 'sources failing');
        }
        if ($digest->resolved !== []) {
            return $this->counted($digest->resolved, 'Source resolved', 'sources resolved');
        }

        return $this->counted($digest->ongoing, 'Source still failing', 'sources still failing');
    }

    /** @param list<Outage> $outages */
    private function counted(array $outages, string $one, string $many): string
    {
        $names = array_map(static fn(Outage $o): string => $o->key, array_slice($outages, 0, self::NAMES_IN_SUBJECT));
        $more = count($outages) - count($names);
        $list = implode(', ', $names) . ($more > 0 ? sprintf(' and %d more', $more) : '');

        return count($outages) === 1 ? $one . ': ' . $list : sprintf('%d %s: %s', count($outages), $many, $list);
    }

    /**
     * @param list<Outage> $outages
     * @param UtcInstant|null $now null for outages that are over: they are listed without their duration
     */
    private function section(string $title, array $outages, ?UtcInstant $now): string
    {
        if ($outages === []) {
            return '';
        }
        $lines = [$title . ':'];
        foreach ($outages as $outage) {
            // Not every outage belongs to a layer: the language model (F-23) serves several.
            $lines[] = $outage->layer === ''
                ? sprintf('- %s (%s)', $outage->key, $outage->sourceName)
                : sprintf('- %s (%s, layer %s)', $outage->key, $outage->sourceName, $outage->layer);
            if ($now !== null) {
                $lines[] = '    ' . $this->duration($outage, $now) . sprintf(', %d failed attempts in a row', $outage->failures);
                $lines[] = '    last error: ' . $outage->reason;
            }
            $lines[] = '    first reported: ' . $outage->reportedAt->toIso();
        }

        return implode("\n", $lines) . "\n";
    }

    private function duration(Outage $outage, UtcInstant $now): string
    {
        if ($outage->since === null) {
            return 'never succeeded';
        }
        $hours = intdiv($now->secondsSince($outage->since), 3600);

        return sprintf('no success since %s (%s)', $outage->since->toIso(), $hours >= 48 ? intdiv($hours, 24) . ' days' : $hours . ' hours');
    }
}
