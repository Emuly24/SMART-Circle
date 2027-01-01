<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Notes\NoteParser;
use SmartCircle\Application\Notes\NoteSections;
use SmartCircle\Application\Notes\NoteSlides;
use SmartCircle\Presentation\View\NoteMarkup;

final class NoteSlidesTest extends TestCase
{
    private const TEXT = "# Friction\nFriction is a force that tries to stop things that slide over each other. It acts against the motion. It needs contact, e.g. a shoe on the ground.\n\n"
        . "1. It grows with weight.\n2. It grows on rough ground.\n3. It makes heat.\n\n## Working\n= F = 0.4 * 20\n= F = 8 N\n---\n> Real life: tyres have treads.";

    /** @return array<string, mixed> */
    private static function text(int $id, string $body): array
    {
        return ['id' => $id, 'type' => 'text', 'body' => $body];
    }

    public function testHeadingsAndLinesStartSlides(): void
    {
        $s = NoteSlides::of([self::text(5, self::TEXT)], 'Forces');
        self::assertSame(['Friction', 'Working', 'Working'], array_column($s, 'title'));
        self::assertSame([false, false, true], array_column($s, 'more'));
        // The long paragraph is said in points, and "e.g. a shoe" stays in one of them.
        self::assertCount(3, $s[0]['blocks'][0]['items']);
        self::assertStringContainsString('e.g. a shoe', NoteMarkup::blocks($s[0]['blocks']));
        self::assertSame($s, NoteSlides::of([self::text(5, self::TEXT)], 'Forces'), 'always the same slides');
    }

    public function testNothingIsLostAndNumbersGoOn(): void
    {
        $items = implode("\n", array_map(static fn (int $n): string => "$n. Step number $n of this long list", range(1, 25)));
        $body = self::TEXT . "\n\n## Many steps\n" . $items . "\n\n| a | b |\n|---|---|\n| 1 | 2 |\n\n### Small\nLast words.";
        $slides = NoteSlides::of([self::text(1, $body)], 'Forces');
        $words = static fn (string $html): string => (string) preg_replace('/\W+/u', '', html_entity_decode(strip_tags($html)));
        $shown = '';
        foreach ($slides as $s) {
            $shown .= ($s['more'] ? '' : $words(NoteMarkup::inline($s['title']))) . $words(NoteMarkup::blocks($s['blocks']));
        }
        self::assertSame($words(NoteMarkup::render($body)), $shown);

        $long = array_values(array_filter($slides, static fn (array $s): bool => $s['title'] === 'Many steps' && $s['blocks'][0]['t'] === 'list'));
        self::assertGreaterThan(2, count($long));
        self::assertSame(count($long[0]['blocks'][0]['items']) + 1, $long[1]['blocks'][0]['start']);
        self::assertStringContainsString('start="', NoteMarkup::blocks($long[1]['blocks']));
    }

    public function testEditingASlideEditsTheNotes(): void
    {
        $s = NoteSlides::of([self::text(5, self::TEXT)], 'Forces')[1];
        self::assertSame("## Working\n\n= F = 0.4 * 20\n= F = 8 N", NoteSlides::source(self::TEXT, $s));

        $same = NoteSlides::replace(self::TEXT, $s['from'], $s['to'], NoteSlides::source(self::TEXT, $s));
        self::assertEquals(NoteParser::parse(self::TEXT), NoteParser::parse($same), 'saving without a change changes nothing');

        $new = NoteSlides::replace(self::TEXT, $s['from'], $s['to'], "## Worked example\n= F = 9 N");
        self::assertStringContainsString("## Worked example\n= F = 9 N\n\n---\n\n> Real life", $new);
        self::assertStringNotContainsString('8 N', $new);
        self::assertStringContainsString('It makes heat.', $new);
        self::assertSame('', NoteSlides::replace('Only this.', 0, 1, "\n"));
    }

    public function testPicturesAndCheckpoints(): void
    {
        $slides = NoteSlides::of([
            self::text(1, "## Cells\nSmall."), ['id' => 2, 'type' => 'image', 'body' => 'A cell', 'align' => 'right'],
            ['id' => 3, 'type' => 'image', 'body' => 'Two cells', 'align' => 'center'],
            ['id' => 4, 'type' => 'checkpoint', 'body' => null, 'is_final' => 1],
            self::text(5, 'After it.'),
        ], 'Biology');
        self::assertSame(['text', 'image', 'checkpoint', 'text'], array_column($slides, 'kind'));
        self::assertSame(2, $slides[0]['picture']['id']);
        self::assertSame(3, $slides[1]['picture']['id']);
        self::assertSame('End of unit exercise', $slides[2]['title']);
        self::assertSame([], NoteSlides::of([], 'Nothing'));
    }

    public function testSentencesStayWhole(): void
    {
        self::assertSame(['Water boils at 100 °C. **Look. Do not touch.** It burns.'], [implode(' ', NoteSlides::sentences('Water boils at 100 °C. **Look. Do not touch.** It burns.'))]);
        self::assertSame(['The mass is 3.5 kg.', '**Look. Do not touch.**', 'It burns.'], NoteSlides::sentences('The mass is 3.5 kg. **Look. Do not touch.** It burns.'));
        self::assertSame(['Ask Mr. Banda (Form 2. Physics) first.'], NoteSlides::sentences('Ask Mr. Banda (Form 2. Physics) first.'));
    }

    public function testAdviceFitsTheNotes(): void
    {
        $with = implode(' ', NoteSlides::advice([self::text(1, self::TEXT)], 'Forces'));
        self::assertStringContainsString('1 page, or 3 slides', $with);
        self::assertStringContainsString('Start with the real life box', $with);
        $without = implode(' ', NoteSlides::advice([self::text(1, 'Short.'), ['id' => 2, 'type' => 'checkpoint', 'is_final' => 0]], 'Forces'));
        self::assertStringContainsString('no real life box yet', $without);
        self::assertStringContainsString('checkpoint', $without);
        self::assertStringNotContainsString('picture or table', $without);
        self::assertSame([], NoteSlides::advice([], 'Forces'));
        self::assertSame('Friction', NoteSections::of([self::text(1, self::TEXT)])[0]['title']);
    }
}
