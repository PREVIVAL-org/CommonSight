<?php

declare(strict_types=1);

namespace CommonSight\Tests\Application;

use CommonSight\Application\OutageNotifier;
use CommonSight\Domain\Notify\OutageMail;
use CommonSight\Domain\Notify\OutagePolicy;
use CommonSight\Domain\Schedule\SourcePlan;
use CommonSight\Domain\Source\RegisteredSource;
use CommonSight\Model\State\SourceHealth;
use CommonSight\Model\Value\Scope;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Sdk\Plugin\Attribution;
use CommonSight\Sdk\Plugin\SourceDescription;
use CommonSight\Sdk\Plugin\SourcePlugin;
use CommonSight\Sdk\Plugin\SourceSchedule;
use CommonSight\Sdk\Source\SourceExpectations;
use CommonSight\Tests\Support\CollectingLogger;
use CommonSight\Tests\Support\CollectingMailer;
use CommonSight\Tests\Support\InMemoryHealth;
use CommonSight\Tests\Support\InMemoryNotifyState;
use PHPUnit\Framework\TestCase;

/**
 * Mail about sources that keep failing (Architecture 12.3): not on a failed call, but once a source has been without
 * success for long; once when it starts, once when it is resolved, and a reminder while it goes on.
 */
final class OutageNotifierTest extends TestCase
{
    private const HOUR = 3600;
    /** Every source of the tests is fetched every ten minutes; the thresholds count from when it was due again. */
    private const INTERVAL = 600;

    private InMemoryHealth $health;
    private InMemoryNotifyState $states;
    private CollectingMailer $mailer;
    private CollectingLogger $log;
    private OutageNotifier $notifier;
    private UtcInstant $start;

    protected function setUp(): void
    {
        $this->health = new InMemoryHealth();
        $this->states = new InMemoryNotifyState();
        $this->mailer = new CollectingMailer();
        $this->log = new CollectingLogger();
        $this->start = UtcInstant::fromIso('2026-12-10T12:00:00Z');
        $this->notifier = new OutageNotifier($this->health, $this->states, new OutagePolicy(self::HOUR, 6 * self::HOUR), new OutageMail('CommonSight Test'), $this->mailer, $this->log, 24 * self::HOUR);
    }

    public function testReportsAPermanentErrorAfterAnHourAndOnlyOnce(): void
    {
        $plans = [self::plan('ehyd', 'eHYD', 'water', Scope::AT), self::plan('usgs', 'USGS', 'nature', Scope::DE)];
        $this->health->write((new SourceHealth('usgs', Scope::DE))->succeeded($this->start, 5, 100, 'r1'));
        $this->failing('ehyd', Scope::AT, 'clientError: HTTP 404', 2);

        self::assertFalse($this->notifier->run($plans, $this->start->plusSeconds(1800))['mailed'], 'half an hour without success is no outage yet');
        $result = $this->notifier->run($plans, $this->start->plusSeconds(self::HOUR + self::INTERVAL));

        self::assertSame(['failing' => 1, 'new' => 1, 'resolved' => 0, 'mailed' => true], $result);
        self::assertSame('[CommonSight Test] Source failing: ehyd-AT', $this->mailer->mails[0]->subject);
        self::assertStringContainsString('- ehyd-AT (eHYD, layer water)', $this->mailer->mails[0]->body);
        self::assertStringContainsString('no success since 2026-12-10T12:00:00Z (1 hours), 2 failed attempts in a row', $this->mailer->mails[0]->body);
        self::assertStringContainsString('last error: clientError: HTTP 404', $this->mailer->mails[0]->body);

        self::assertFalse($this->notifier->run($plans, $this->start->plusSeconds(2 * self::HOUR))['mailed'], 'told once');
        self::assertCount(1, $this->mailer->mails);
    }

    public function testATimeoutCountsOnlyAfterSixHoursAndASingleFailureNever(): void
    {
        $plans = [self::plan('dwd-warnings', 'DWD', 'warnings', Scope::DE), self::plan('ehyd', 'eHYD', 'water', Scope::AT)];
        $this->failing('dwd-warnings', Scope::DE, 'timeout: Timeout was reached', 9);
        $this->failing('ehyd', Scope::AT, 'clientError: HTTP 404', 1);

        self::assertSame(0, $this->notifier->run($plans, $this->start->plusSeconds(5 * self::HOUR))['failing']);
        $result = $this->notifier->run($plans, $this->start->plusSeconds(6 * self::HOUR + self::INTERVAL));

        self::assertSame(['failing' => 1, 'new' => 1, 'resolved' => 0, 'mailed' => true], $result);
        self::assertStringContainsString('dwd-warnings-DE', $this->mailer->mails[0]->subject);
    }

    public function testRemindsAfterADayAndReportsTheEnd(): void
    {
        $plans = [self::plan('ehyd', 'eHYD', 'water', Scope::AT)];
        $this->failing('ehyd', Scope::AT, 'clientError: HTTP 404', 3);
        $this->notifier->run($plans, $this->start->plusSeconds(2 * self::HOUR));

        self::assertFalse($this->notifier->run($plans, $this->start->plusSeconds(25 * self::HOUR))['mailed'], 'a day after the mail, not after the failure');
        self::assertTrue($this->notifier->run($plans, $this->start->plusSeconds(26 * self::HOUR))['mailed']);
        self::assertSame('[CommonSight Test] Source still failing: ehyd-AT', $this->mailer->mails[1]->subject);
        self::assertStringContainsString('first reported: 2026-12-10T14:00:00Z', $this->mailer->mails[1]->body);

        $this->health->write((new SourceHealth('ehyd', Scope::AT))->succeeded($this->start->plusSeconds(27 * self::HOUR), 298, 100, 'r1'));
        $result = $this->notifier->run($plans, $this->start->plusSeconds(27 * self::HOUR));

        self::assertSame(['failing' => 0, 'new' => 0, 'resolved' => 1, 'mailed' => true], $result);
        self::assertSame('[CommonSight Test] Source resolved: ehyd-AT', $this->mailer->mails[2]->subject);
        self::assertFalse($this->notifier->run($plans, $this->start->plusSeconds(60 * self::HOUR))['mailed'], 'nothing left to remind of');
    }

    public function testAReportedOutageGoesOnWhenItsErrorChangesToOneThatOftenPasses(): void
    {
        $plans = [self::plan('ehyd', 'eHYD', 'water', Scope::AT)];
        $this->failing('ehyd', Scope::AT, 'clientError: HTTP 404', 3);
        $this->notifier->run($plans, $this->start->plusSeconds(self::HOUR + self::INTERVAL));

        $this->health->write($this->health->health['ehyd-AT']->failed($this->start->plusSeconds(2 * self::HOUR), 'timeout: Timeout was reached', $this->start, 100, 'r1'));
        $result = $this->notifier->run($plans, $this->start->plusSeconds(2 * self::HOUR));

        self::assertSame(['failing' => 1, 'new' => 0, 'resolved' => 0, 'mailed' => false], $result, 'not resolved: the source still fails');
    }

    public function testOneCauseThatDoesNotPassByItselfCountsAfterAnHour(): void
    {
        $plans = [self::plan('ehyd', 'eHYD', 'water', Scope::AT)];
        $this->failing('ehyd', Scope::AT, 'timeout: Timeout was reached; clientError: HTTP 404', 2);

        self::assertSame(1, $this->notifier->run($plans, $this->start->plusSeconds(self::HOUR + self::INTERVAL))['failing']);
    }

    public function testAMailThatCouldNotBeSentIsTriedAgain(): void
    {
        $plans = [self::plan('ehyd', 'eHYD', 'water', Scope::AT)];
        $this->failing('ehyd', Scope::AT, 'unreadable: Invalid JSON: Syntax error', 4);
        $this->mailer->down = true;

        self::assertFalse($this->notifier->run($plans, $this->start->plusSeconds(2 * self::HOUR))['mailed']);
        self::assertSame([], $this->states->read()->outages, 'nothing counts as told');
        self::assertSame('notify.mailFailed', $this->log->events()[0]);

        $this->mailer->down = false;
        self::assertTrue($this->notifier->run($plans, $this->start->plusSeconds(3 * self::HOUR))['mailed']);
    }

    public function testASourceFetchedEverySixHoursIsNotReportedWithItsFirstRetry(): void
    {
        $plans = [self::plan('air', 'Air', 'air', Scope::DE, 6 * self::HOUR)];
        $this->failing('air', Scope::DE, 'clientError: HTTP 404', 2);

        self::assertSame(0, $this->notifier->run($plans, $this->start->plusSeconds(6 * self::HOUR + 120))['failing'], 'it was due only two minutes ago');
        self::assertSame(1, $this->notifier->run($plans, $this->start->plusSeconds(7 * self::HOUR))['failing']);
    }

    public function testASourceThatNeverSucceededCountsAfterThreeFailures(): void
    {
        $plans = [self::plan('paa', 'PAA', 'radiation', Scope::Border)];
        $this->health->write((new SourceHealth('paa', Scope::Border))->failed($this->start, 'timeout: x', $this->start, 10, 'r1')->failed($this->start, 'timeout: x', $this->start, 10, 'r1'));
        self::assertSame(0, $this->notifier->run($plans, $this->start)['failing']);

        $this->health->write($this->health->health['paa-border']->failed($this->start, 'timeout: x', $this->start, 10, 'r1'));
        self::assertTrue($this->notifier->run($plans, $this->start)['mailed']);
        self::assertStringContainsString('never succeeded, 3 failed attempts in a row', $this->mailer->mails[0]->body);
    }

    /** A source that succeeded at the start of the test and failed ever since. */
    private function failing(string $source, Scope $scope, string $reason, int $times): void
    {
        $health = (new SourceHealth($source, $scope))->succeeded($this->start, 5, 100, 'r1');
        for ($i = 0; $i < $times; $i++) {
            $health = $health->failed($this->start->plusSeconds(60 * ($i + 1)), $reason, $this->start, 100, 'r1');
        }
        $this->health->write($health);
    }

    private static function plan(string $id, string $name, string $layer, Scope $scope, int $intervalSec = self::INTERVAL): SourcePlan
    {
        $description = new SourceDescription($id, $name, new Attribution($name, 'https://example.org/'), $layer, [$scope], new SourceSchedule(600), SourceExpectations::events());

        return new SourcePlan(new RegisteredSource($description, static fn(): SourcePlugin => throw new \LogicException('not needed')), $scope, 'heavy', $intervalSec);
    }
}
