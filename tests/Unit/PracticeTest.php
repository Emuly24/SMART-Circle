<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Assessments\Marker;
use SmartCircle\Application\Playground\PlaygroundService;
use SmartCircle\Application\Playground\PracticeText;
use SmartCircle\Presentation\View\NoteMarkup;
use SmartCircle\Support\PracticeDrills;
use SmartCircle\Support\Subjects;

final class PracticeTest extends TestCase
{
    private const FULL = <<<'T'
        ## Density
        Lesson: 3
        Q: A stone has a mass of 50 g and a volume of 20 cm^3. Find its density. [2]
        A: 2.5 g/cm³
        Simple: How heavy is **one** cube?
        Hint: mass over volume
        Hint: divide
        Steps: 1. 50 ÷ 20
        2. = 2.5
        Sample: ρ = frac{m}{V} // start with the formula
        = 2.5 g/cm³
        Mistake: Turning it over.
        Level: 2
        Drill: density
        Within: 5%

        Q: Which is a unit of mass?
        a) kg
        b) m
        A: a

        Words: Units
        mass = kg
        length = m

        Order: Find the volume of a stone
        1. Fill the cylinder
        2. Read it
        - Put the stone in

        Practical: Density of a stone
        Aim: To find it
        Apparatus: a stone
        Method: 1. Weigh
        2. Measure
        Observations: mass | volume |
        Conclusion: The density is …
        ## Later
        Note: 12
        Q: Draw a cell.
        Paper: grid
        A: A box with parts.
        T;

    public function testReadsEverything(): void
    {
        $r = PracticeText::parse(self::FULL);
        self::assertSame([], $r['errors']);
        self::assertCount(2, $r['parts']);
        [$a, $b] = $r['parts'];
        self::assertSame(['Density', 3, null], [$a['title'], $a['lesson'], $a['note']]);
        [$q, $choice] = $a['items'];
        self::assertSame(['numeric', 2, 2, 'density', ['mass over volume', 'divide'], ['Turning it over.']], [$q['type'], $q['marks'], $q['level'], $q['drill'], $q['hints'], $q['mistakes']]);
        self::assertSame("1. 50 ÷ 20\n2. = 2.5", $q['steps']);
        self::assertEqualsWithDelta(5.0, $q['data']['tolerance_pct'], 0.001);
        self::assertSame([['ρ = frac{m}{V}', 'start with the formula'], ['= 2.5 g/cm³', '']], $q['sample']);
        self::assertSame(['mcq', 0], [$choice['type'], (int) $choice['data']['correct']]);
        self::assertSame([['title' => 'Units', 'rows' => [['mass', 'kg'], ['length', 'm']]]], $a['words']);
        self::assertSame(['Fill the cylinder', 'Read it', 'Put the stone in'], $a['orders'][0]['rows']);
        self::assertSame(['mass', 'volume'], $a['practicals'][0]['observations']);
        self::assertSame(['drawing', 'grid', 12], [$b['items'][0]['type'], $b['items'][0]['data']['paper'], $b['note']]);
        $c = PracticeText::counts($r['parts']);
        self::assertSame([3, 2, 1, 1, ['Density', 'Later'], ['Density of a stone']], [$c['questions'], $c['words'], $c['orders'], $c['drills'], $c['parts'], $c['practicals']]);
    }

    /** The same question keeps its name when others are added, so that what a device remembers still fits. */
    public function testQuestionsKeepTheirNames(): void
    {
        $id = static fn (string $t): string => array_slice(PracticeText::parse($t)['parts'][0]['items'], -1)[0]['id'];
        self::assertSame($id("Q: One?\nA: 1"), $id("Q: Two?\nA: 2\nQ: One?\nA: 1\nHint: new"));
        self::assertNotSame($id("Q: One?\nA: 1"), $id("Q: One?\nA: 1\nQ: One?\nA: 1"));
    }

    #[DataProvider('wrong')]
    public function testSaysWhatIsWrong(string $text, string $message): void
    {
        self::assertStringContainsString($message, implode(' ', PracticeText::parse($text)['errors']));
    }

    /** @return iterable<string, array{string, string}> */
    public static function wrong(): iterable
    {
        yield 'no answer' => ["Q: Why?\n", 'Line 1: type the answer'];
        yield 'no such drill' => ["Q: Why?\nA: 1\nDrill: nope", 'no drill called “nope”'];
        yield 'words' => ["Words: x\none\ntwo = 2", 'needs a = between'];
        yield 'order' => ["Order: x\none\ntwo", 'at least three steps'];
        yield 'practical' => ["\nPractical: x\nAim: y", 'Line 2: the practical “x” needs Apparatus:'];
        yield 'loose text' => ['hello', '“hello” belongs to nothing'];
        yield 'note number' => ["## A\nNote: first\nQ: a\nA: 1", 'Note: needs a number'];
        yield 'which choice' => ["Q: Pick\na) x\nb) y\nA:", 'Say which choice is right'];
    }

    public function testMarksLikeTheDevice(): void
    {
        foreach (json_decode((string) file_get_contents(dirname(__DIR__) . '/fixtures/marking.json'), true) as $f) {
            foreach ($f['cases'] as $answer => $score) {
                self::assertEqualsWithDelta($score, Marker::score($f['type'], $f['data'], (string) $answer, 1.0), 0.001, $f['type'] . ' ' . $answer);
            }
        }
    }

    /** Every draft can be published as it is, belongs to a topic of the syllabus, and uses makers of questions that exist. */
    public function testDrafts(): void
    {
        $root = dirname(__DIR__, 2);
        $sql = implode("\n", array_map('file_get_contents', glob($root . '/database/migrations/*.sql') ?: []));
        $drafts = 0;
        foreach (glob($root . '/database/practice/*.txt') ?: [] as $file) {
            if (preg_match('/^([1-4])-([a-z]+)$/', basename($file, '.txt'), $m) !== 1) {
                continue;
            }
            self::assertArrayHasKey($m[2], Subjects::NAMES);
            foreach (PlaygroundService::readDrafts($file) as $title => $text) {
                $at = basename($file) . ' ' . $title;
                $r = PracticeText::parse($text);
                self::assertSame([], $r['errors'], $at);
                self::assertStringContainsStringIgnoringCase(str_replace("'", "''", $title), str_replace(["\\'", '’'], "''", $sql), "$at is not a topic");
                $items = array_merge(...array_column($r['parts'], 'items'));
                self::assertNotSame([], $items, $at);
                self::assertGreaterThanOrEqual(4, array_sum(array_map(static fn (array $w): int => count($w['rows']), array_merge(...array_column($r['parts'], 'words')))), $at);
                // Enough questions for the whole topic, and none of them twice.
                self::assertGreaterThanOrEqual(8, count($items), "$at: too few questions");
                $asked = array_map(static fn (array $q): string => $q['prompt'] . json_encode($q['data']['options'] ?? []), $items);
                self::assertSame(count($asked), count(array_unique($asked)), "$at: a question twice");
                self::assertSame([1, 2, 3], array_values(array_unique(self::sorted(array_column($items, 'level')))), "$at: easy, steady and hard ones");
                foreach ($items as $q) {
                    self::assertTrue($q['drill'] === '' || isset(PracticeDrills::ALL[$q['drill']]), $at);
                    if ($q['type'] === 'numeric') {
                        // The answer a tutor typed is marked right, and the steps lead to it.
                        self::assertSame(1.0, Marker::score('numeric', $q['data'], $q['answer'], 1.0), "$at: {$q['answer']}");
                    }
                    $html = NoteMarkup::render($q['prompt'] . "\n" . $q['steps'] . "\n" . $q['simple'] . "\n" . implode("\n", $q['hints']) . "\n" . implode("\n", $q['mistakes']) . "\n" . implode("\n", array_column($q['sample'], 0)));
                    self::assertDoesNotMatchRegularExpression('/frac\{|\^\{|_\{|\*\*/', $html, $at . ': ' . $q['prompt']);
                }
                foreach (array_merge(...array_column($r['parts'], 'words')) as $w) {
                    self::assertSame(count($w['rows']), count(array_unique(array_column($w['rows'], 0))), "$at: a word twice");
                }
                $drafts++;
            }
        }
        self::assertSame(243, $drafts, "every main topic of the migrations has a draft");
    }

    /** @param list<int> $of @return list<int> */
    private static function sorted(array $of): array
    {
        sort($of);

        return $of;
    }
}
