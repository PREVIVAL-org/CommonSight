<?php

declare(strict_types=1);

namespace CommonSight\Tests\Application;

use CommonSight\Application\LanguageModelClient;
use CommonSight\Application\LanguageModelOutage;
use CommonSight\Application\OutageNotifier;
use CommonSight\Domain\Notify\OutageMail;
use CommonSight\Domain\Notify\OutagePolicy;
use CommonSight\Model\Http\FailureKind;
use CommonSight\Model\LanguageModel\ModelQuestion;
use CommonSight\Model\Value\UtcInstant;
use CommonSight\Tests\Support\CollectingLogger;
use CommonSight\Tests\Support\CollectingMailer;
use CommonSight\Tests\Support\EchoModelApi;
use CommonSight\Tests\Support\FakeClock;
use CommonSight\Tests\Support\InMemoryHealth;
use CommonSight\Tests\Support\InMemoryLanguageModelState;
use CommonSight\Tests\Support\InMemoryNotifyState;
use CommonSight\Tests\Support\ScriptedHttpClient;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** F-23: the operator is told by the notification of F-20 when the configured language model does not work. */
#[Group('F-23')]
final class LanguageModelOutageTest extends TestCase
{
    private const LABEL = 'claude://claude-haiku-5-5';
    private const INPUT = 'Schüsse in Berlin-Neukölln';
    private const OK = '{"topic":"conflict"}';
    private const FAILED = [FailureKind::ServerError, 'HTTP 500'];

    private ScriptedHttpClient $http;
    private InMemoryLanguageModelState $state;
    private CollectingMailer $mailer;
    private FakeClock $clock;
    private OutageNotifier $notifier;

    protected function setUp(): void
    {
        $this->http = new ScriptedHttpClient();
        $this->state = new InMemoryLanguageModelState();
        $this->mailer = new CollectingMailer();
        $this->clock = new FakeClock(UtcInstant::fromIso('2026-12-13T10:00:00Z'));
        $this->notifier = new OutageNotifier(
            new InMemoryHealth(),
            new InMemoryNotifyState(),
            new OutagePolicy(3600, 21600),
            new OutageMail('CommonSight Test'),
            $this->mailer,
            new CollectingLogger(),
            86400,
            [new LanguageModelOutage($this->state, self::LABEL)],
        );
    }

    public function testF23AC01TC01TwoFailuresInARowGiveOneMail(): void
    {
        $this->ask('10:00', self::OK);
        $this->ask('10:05', self::FAILED);
        $this->ask('10:10', self::FAILED);

        $this->notify('10:15');

        self::assertCount(1, $this->mailer->mails);
        $mail = $this->mailer->mails[0]->subject . "\n" . $this->mailer->mails[0]->body;
        self::assertStringContainsString('claude', $mail);
        self::assertStringContainsString('claude-haiku-5-5', $mail);
        self::assertStringContainsString('2026-12-13T10:00:00Z', $mail);
        self::assertStringContainsString('HTTP 500', $mail);
        self::assertStringNotContainsString(self::INPUT, $mail);
    }

    public function testF23AC01TC02OneFailureGivesNoMail(): void
    {
        $this->ask('10:00', self::FAILED);

        $this->notify('10:15');

        self::assertSame([], $this->mailer->mails);
    }

    public function testF23AC01TC03FailuresNotInARowGiveNoMail(): void
    {
        $this->ask('10:00', self::FAILED);
        $this->ask('10:05', self::OK);
        $this->ask('10:10', self::FAILED);

        $this->notify('10:15');

        self::assertSame([], $this->mailer->mails);
    }

    public function testF23AC01TC04ATimeoutCounts(): void
    {
        $this->ask('10:00', [FailureKind::Timeout, 'Timeout was reached']);
        $this->ask('10:05', [FailureKind::Timeout, 'Timeout was reached']);

        $this->notify('10:15');

        self::assertCount(1, $this->mailer->mails);
        self::assertStringContainsString('Timeout was reached', $this->mailer->mails[0]->body);
    }

    public function testF23AC01TC05NoMailPerCall(): void
    {
        $this->ask('10:00', self::FAILED);
        $this->ask('10:05', self::FAILED);
        $this->notify('10:15');
        $this->ask('10:20', self::FAILED);

        $this->notify('10:30');

        self::assertCount(1, $this->mailer->mails);
    }

    public function testF23AC02TC01TheLimitIsTheCause(): void
    {
        $this->ask('10:00', self::OK, 1);
        $this->ask('10:05', self::OK, 1);
        $this->ask('10:10', self::OK, 1);

        $this->notify('10:15');

        self::assertCount(1, $this->http->requests, 'the limit lets one request through');
        self::assertCount(1, $this->mailer->mails);
        self::assertStringContainsString('1 requests per UTC day (languageModel.maxRequestsPerDay)', $this->mailer->mails[0]->body);
    }

    public function testF23AC03OneMailWhenItWorksAgain(): void
    {
        $this->ask('10:00', self::FAILED);
        $this->ask('10:05', self::FAILED);
        $this->notify('10:15');
        $this->ask('10:20', self::OK);

        $this->notify('10:30');
        self::assertCount(2, $this->mailer->mails, 'F-23.AC03.TC01');
        self::assertStringContainsString('resolved', $this->mailer->mails[1]->subject);
        self::assertStringContainsString('language-model', $this->mailer->mails[1]->body);

        $this->notify('10:45');
        self::assertCount(2, $this->mailer->mails, 'F-23.AC03.TC02: only once');
    }

    public function testF23AC04TC01TheReminderListsTheModel(): void
    {
        $this->ask('10:00', self::FAILED);
        $this->ask('10:05', self::FAILED);
        $this->notify('10:15');

        $this->clock->now = UtcInstant::fromIso('2026-12-14T10:15:00Z');
        $this->notifier->run([], $this->clock->now);

        self::assertCount(2, $this->mailer->mails);
        self::assertStringContainsString('Still failing', $this->mailer->mails[1]->body);
        self::assertStringContainsString('language-model', $this->mailer->mails[1]->body);
    }

    public function testF23AC04TC02TheReminderIsNotDueYet(): void
    {
        $this->ask('10:00', self::FAILED);
        $this->ask('10:05', self::FAILED);
        $this->notify('10:15');

        $this->notifier->run([], UtcInstant::fromIso('2026-12-14T10:14:59Z'));

        self::assertCount(1, $this->mailer->mails);
    }

    public function testF23AC05TC01WithoutAModelNeverAMail(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            (new LanguageModelClient(null, '', $this->http, $this->state, $this->clock, new CollectingLogger(), 1000))->ask(self::question());
        }

        $this->notify('10:15');

        self::assertSame([], $this->mailer->mails);
    }

    /** One run of the fetcher that asks the model once; the API answers as given. */
    private function ask(string $time, string|array $answer, int $maxRequestsPerDay = 1000): void
    {
        $this->clock->now = UtcInstant::fromIso('2026-12-13T' . $time . ':00Z');
        $this->http->then($answer);
        (new LanguageModelClient(new EchoModelApi(), self::LABEL, $this->http, $this->state, $this->clock, new CollectingLogger(), $maxRequestsPerDay))->ask(self::question());
    }

    private function notify(string $time): void
    {
        $this->notifier->run([], UtcInstant::fromIso('2026-12-13T' . $time . ':00Z'));
    }

    private static function question(): ModelQuestion
    {
        return new ModelQuestion('Ordne ein', self::INPUT, ['type' => 'object', 'properties' => ['topic' => ['type' => 'string']], 'required' => ['topic']]);
    }
}
