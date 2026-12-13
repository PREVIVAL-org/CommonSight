<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Domain\Notify\OutageDigest;
use CommonSight\Domain\Notify\OutageMail;
use CommonSight\Domain\Notify\OutagePolicy;
use CommonSight\Domain\Schedule\SourcePlan;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Port\Logger;
use CommonSight\Port\Mailer;
use CommonSight\Port\MailError;
use CommonSight\Port\NotifyStateStore;
use CommonSight\Port\SourceHealthStore;

/**
 * Tells the operator by mail about sources that keep failing (`fetcher.php notify`, Architecture 12.3): one mail when a
 * source starts to count as failing, one when it is resolved, and a reminder while outages go on. What was told is only
 * remembered once the mail server accepted the mail, so a mail that could not be sent is tried again with the next run.
 */
final class OutageNotifier
{
    public function __construct(
        private readonly SourceHealthStore $health,
        private readonly NotifyStateStore $states,
        private readonly OutagePolicy $policy,
        private readonly OutageMail $text,
        private readonly Mailer $mailer,
        private readonly Logger $log,
        private readonly int $reminderSec,
        /** @var list<OutageProbe> what is reported besides the sources, e.g. the language model (F-23) */
        private readonly array $probes = [],
    ) {}

    /**
     * @param list<SourcePlan> $plans every source in every scope
     * @return array{failing: int, new: int, resolved: int, mailed: bool}
     */
    public function run(array $plans, UtcInstant $now): array
    {
        $previous = $this->states->read();
        $current = [];
        foreach ($plans as $plan) {
            $outage = $this->policy->outage($plan, $this->health->read($plan->id(), $plan->scope), $now, isset($previous->outages[$plan->key()]));
            if ($outage !== null) {
                $current[$outage->key] = $outage;
            }
        }
        foreach ($this->probes as $probe) {
            $outage = $probe->outage($now);
            if ($outage !== null) {
                $current[$outage->key] = $outage;
            }
        }
        $digest = OutageDigest::compare($current, $previous);
        $result = ['failing' => count($current), 'new' => count($digest->new), 'resolved' => count($digest->resolved)];
        $due = $digest->mailDue($now, $this->reminderSec);
        if ($due) {
            // Before the mail goes out: if the state cannot be written (disk full, rights), the run ends here with its
            // error instead of sending the same mail again with every run.
            $this->states->write($previous);
        }
        $mailed = $due && $this->mail($digest, $now);
        if ($mailed) {
            $this->states->write($digest->stateAfterMail($now));
            $this->log->log('info', 'notify.mailed', $result);
        }

        return $result + ['mailed' => $mailed];
    }

    /** @throws MailError if the mail server did not accept the test mail */
    public function sendTest(UtcInstant $now): void
    {
        $this->mailer->send($this->text->test($now));
    }

    private function mail(OutageDigest $digest, UtcInstant $now): bool
    {
        try {
            $this->mailer->send($this->text->compose($digest, $now));
        } catch (MailError $e) {
            $this->log->log('error', 'notify.mailFailed', ['reason' => $e->getMessage()]);

            return false;
        }

        return true;
    }
}
