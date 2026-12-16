<?php

declare(strict_types=1);

namespace CommonSight\Plugin\WoltlabThreadIntegration\Tests;

use CommonSight\Model\Decoded;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;
use CommonSight\Plugin\WoltlabThreadIntegration\ThreadWriter;
use CommonSight\Sdk\Integration\ActionSubject;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** Title and first post of the thread (doc/testcases/X-WT.testcases.md, X-WT-05, X-WT-06). */
final class ThreadWriterTest extends TestCase
{
    #[Group('X-WT-05')]
    public function testXWT05AC01TC01TitleIsLevelHazardAndArea(): void
    {
        self::assertSame('Orange Gewitter: Wien, Niederösterreich', (new ThreadWriter())->draft($this->subject())->title);
    }

    #[Group('X-WT-05')]
    public function testXWT05AC02TC01ALongTitleIsCutTo255CharactersWithAnEllipsis(): void
    {
        $title = (new ThreadWriter())->draft($this->subject(['area' => str_repeat('Ä', 300)]))->title;

        self::assertSame(255, mb_strlen($title));
        self::assertStringEndsWith('…', $title);
        self::assertStringStartsWith('Orange Gewitter: ÄÄÄ', $title);
    }

    #[Group('X-WT-05')]
    public function testXWT05AC01TC02WithoutColourTheTitleTakesTheSeverity(): void
    {
        $draft = (new ThreadWriter())->draft($this->subject(['awareness' => null, 'severity' => 'Severe', 'hazard' => ['key' => 'hazard.civilProtection'], 'area' => 'Hude/Vielstedt']));

        self::assertSame('Schwer Bevölkerungsschutz: Hude/Vielstedt', $draft->title);
        self::assertSame('Schwer · Bevölkerungsschutz', $draft->lines()[0]);
    }

    #[Group('X-WT-05')]
    public function testXWT05AC01TC03AHazardNamedByTheSourceKeepsItsText(): void
    {
        $draft = (new ThreadWriter())->draft($this->subject(['hazard' => ['key' => 'hazard.source', 'params' => ['text' => 'Murgang']]]));

        self::assertSame('Orange Murgang: Wien, Niederösterreich', $draft->title);
    }

    #[Group('X-WT-05')]
    public function testXWT05AC01TC04AnUnknownHazardIsReplacedByTheTitleOfTheWarning(): void
    {
        $draft = (new ThreadWriter())->draft($this->subject(['hazard' => ['key' => 'source.other.hazard.x']]));

        self::assertSame('Orange Gewitterwarnung · Orange: Wien, Niederösterreich', $draft->title);
    }

    #[Group('X-WT-06')]
    public function testXWT06AC01TC01TheFirstPostInTheOrderOfTheRequirement(): void
    {
        $draft = (new ThreadWriter())->draft($this->subject());

        self::assertSame([
            'Warnstufe Orange · Gewitter',
            'Wien, Niederösterreich',
            'Gültig ab 28.09., 12:00 bis 29.09., 08:00',
            'Gewitter mit Hagel.',
            'Verlegen Sie Aktivitäten ins Haus.',
            'Quelle: GeoSphere Austria',
            'In CommonSight ansehen',
        ], $draft->lines());
        $links = array_values(array_filter(array_map(static fn($p): ?string => $p->href, $draft->paragraphs)));
        self::assertSame(['https://warnungen.zamg.at/', 'https://lagezentrum.example/?country=AT&region=AT-9&view=events'], $links);
    }

    #[Group('X-WT-06')]
    public function testXWT06AC01TC02ANamedSourceAndOnlyAnEndTime(): void
    {
        $draft = (new ThreadWriter())->draft($this->subject(['source' => 'AT-Alert · Land Tirol', 'onset' => null]));

        self::assertContains('Gültig bis 29.09., 08:00', $draft->lines());
        self::assertContains('Quelle: AT-Alert · Land Tirol', $draft->lines());
    }

    #[Group('X-WT-06')]
    public function testXWT06AC01TC04WithoutALinkTheSourceStaysAsText(): void
    {
        $draft = (new ThreadWriter())->draft($this->subject(['url' => null]));

        self::assertContains('Quelle: GeoSphere Austria', $draft->lines());
        self::assertContains(['text' => 'Quelle: GeoSphere Austria'], array_map(static fn($p): array => $p->jsonSerialize(), $draft->paragraphs));
    }

    /** @param array<string, mixed> $change */
    private function subject(array $change = []): ActionSubject
    {
        $item = array_filter($change + [
            'kind' => 'warning',
            'id' => 'geosphere:w4898c0v1',
            'title' => 'Gewitterwarnung · Orange',
            'url' => 'https://warnungen.zamg.at/',
            'regionIds' => ['AT-9', 'AT-3'],
            'hazard' => ['key' => 'hazard.thunderstorm'],
            'severity' => 'Severe',
            'awareness' => 'orange',
            'area' => 'Wien, Niederösterreich',
            'onset' => '2026-09-28T10:00:00Z',
            'expires' => '2026-09-29T06:00:00Z',
            'sections' => [
                ['heading' => 'description', 'text' => 'Gewitter mit Hagel.'],
                ['heading' => 'advice', 'text' => 'Verlegen Sie Aktivitäten ins Haus.'],
            ],
        ], static fn(mixed $value): bool => $value !== null);

        return new ActionSubject(LayerId::from('warnings'), Scope::AT, Decoded::of($item), [], 'https://lagezentrum.example/');
    }
}
