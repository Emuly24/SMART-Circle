<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Assessments\Attempt;
use SmartCircle\Application\Assessments\QuestionForm;
use SmartCircle\Application\Notes\NoteParser;
use SmartCircle\Application\Notes\ReadyNotesText;
use SmartCircle\Presentation\View\NoteMarkup;
use SmartCircle\Support\Subjects;

final class ReadyNotesTest extends TestCase
{
    private const DIR = __DIR__ . '/../../database/notes';

    /** @return iterable<string, array{string}> */
    public static function files(): iterable
    {
        foreach (glob(self::DIR . '/*.txt') ?: [] as $f) {
            yield basename($f, '.txt') => [$f];
        }
    }

    /** One file per set; a mistake in any of them would reach every student. */
    #[DataProvider('files')]
    public function testEverySetIsComplete(string $file): void
    {
        $n = ReadyNotesText::parse((string) file_get_contents($file));
        self::assertSame(1, preg_match('/^([1-4])-([a-z]+)-/', basename($file), $m));
        self::assertArrayHasKey($m[2], Subjects::NAMES);
        self::assertNotSame('', $n['title']);
        self::assertLessThanOrEqual(300, mb_strlen($n['summary']));
        self::assertGreaterThan(20, mb_strlen($n['summary']));
        self::assertGreaterThanOrEqual(3, count($n['objectives']));
        self::assertLessThanOrEqual(10, count($n['objectives']));
        self::assertContains(mb_strtolower($m[1] . '|' . $m[2] . '|' . $n['topic']), self::topics(), 'the topic must be in the site\'s list');

        $types = array_column($n['parts'], 'type');
        self::assertSame('text', $types[0]);
        $last = $n['parts'][count($n['parts']) - 1];
        self::assertTrue($last['type'] === 'exercise' && $last['final'] === true, 'an exercise at the end');
        self::assertGreaterThanOrEqual(5, count($last['questions']));
        self::assertCount(1, array_filter($n['parts'], static fn (array $p): bool => ($p['final'] ?? false) === true));

        $text = implode("\n\n", array_column(array_filter($n['parts'], static fn (array $p): bool => $p['type'] === 'text'), 'body'));
        self::assertStringContainsString('> Real life:', $text);
        // Every numbered section has its exercise before the next one begins.
        $open = '';
        $numbered = 0;
        $titles = [];
        foreach ($n['parts'] as $p) {
            if ($p['type'] === 'text' && str_starts_with($p['body'], '# ')) {
                $title = substr((string) strtok($p['body'], "\n"), 2);
                self::assertSame('', $open, 'no exercise before: ' . $title);
                $titles[] = $title;
                if (preg_match('/^(\d+)\. /', $title, $k) === 1) {
                    self::assertSame(++$numbered, (int) $k[1], $title);
                    $open = $title;
                }
            } elseif ($p['type'] === 'exercise') {
                self::assertGreaterThanOrEqual(3, count($p['questions']));
                $open = '';
            }
        }
        $this->isWrittenForSlowLearners($text, $titles, $numbered, count(array_keys($types, 'picture', true)), $n['objectives'], count($last['questions']), $m[2]);
        self::assertContains('picture', $types);
        $this->hasGoodWork($n, $text, (int) $m[1], $m[2]);

        $letters = [];
        foreach ($n['parts'] as $p) {
            if ($p['type'] === 'picture') {
                self::assertFileExists(self::DIR . '/pictures/' . $p['name'] . '.png');
                self::assertGreaterThan(10, mb_strlen((string) $p['alt']));
                self::assertNotSame('', $p['body']);
            }
            foreach ($p['questions'] ?? [] as $q) {
                $v = QuestionForm::validate(['form' => (int) $m[1], 'subject' => $m[2]] + $q);
                self::assertSame([], $v['errors'], $q['prompt']);
                self::assertContains($q['type'], ['mcq', 'numeric', 'grammar_fill'], 'marked at once: ' . $q['prompt']);
                self::assertNotSame('', trim((string) ($q['explain'] ?? '')), 'says why: ' . $q['prompt']);
                if ($q['type'] === 'mcq') {
                    $letters[] = $q['correct'];
                    self::assertCount(count($q['options']), array_unique($q['options']), $q['prompt']);
                }
                if ($q['type'] === 'grammar_fill') {
                    foreach (explode("\n", $q['accepted']) as $a) {
                        self::assertTrue(Attempt::tried(['type' => 'grammar_fill', 'data' => []], $a), 'the right answer counts as a try: ' . $a);
                    }
                }
            }
        }
        self::assertGreaterThan(1, count(array_unique($letters)), 'the right letter must change');
    }

    /** The headings of every practical guide, in this order. */
    private const PRACTICAL = ['What you want to find out', 'Keep safe', 'What you need', 'What you do', 'What you write down', 'What it tells you', 'What can go wrong'];

    /**
     * docs/authoring.md, "Work for marks" and "Practicals".
     * @param array<string, mixed> $n
     */
    private function hasGoodWork(array $n, string $text, int $form, string $subject): void
    {
        preg_match_all('/^# Practical: [^\n]+$(.*?)(?=^# |\z)/ms', $text, $practicals);
        foreach ($practicals[1] as $p) {
            preg_match_all('/^## (.+)$/m', $p, $h);
            self::assertSame(self::PRACTICAL, $h[1], 'the parts of a practical guide');
            self::assertStringContainsString('**No laboratory?**', $p, 'every school can do it');
        }
        if ($n['work'] === []) {
            self::assertSame([], $practicals[0], 'a practical comes with questions for marks');

            return; // not written yet: tools/notes-coverage.php lists these
        }
        self::assertArrayHasKey('quiz', $n['work']);
        self::assertArrayHasKey('assignment', $n['work']);
        self::assertSame($practicals[0] !== [], isset($n['work']['practical questions']));
        foreach ($n['work'] as $name => $w) {
            self::assertNotSame('', $w['instructions'], $name);
            if (preg_match('/Total: (\d+) marks/', $w['instructions'], $sum) === 1 || preg_match('/^(\d+) questions/', $w['instructions'], $sum) === 1) {
                self::assertSame((int) $sum[1], array_sum(array_column($w['questions'], 'marks')), $name . ': the marks add up');
            }
            self::assertSame(count($w['questions']), count(array_unique(array_column($w['questions'], 'prompt'))), $name);
            foreach ($w['questions'] as $q) {
                self::assertSame([], QuestionForm::validate(['form' => $form, 'subject' => $subject] + $q)['errors'], $q['prompt']);
                if ($name === 'quiz') {
                    self::assertContains($q['type'], ['mcq', 'numeric', 'grammar_fill'], 'marked at once: ' . $q['prompt']);
                    self::assertNotSame('', trim((string) $q['explain']), 'says why: ' . $q['prompt']);
                } elseif (in_array($q['type'], ['short_text', 'drawing'], true)) {
                    self::assertGreaterThan(20, mb_strlen($q['model_answer']), 'how to mark it: ' . $q['prompt']);
                }
            }
        }
        self::assertGreaterThanOrEqual(10, count($n['work']['quiz']['questions']));
        self::assertGreaterThanOrEqual(5, count($n['work']['assignment']['questions']));
        self::assertGreaterThanOrEqual(20, array_sum(array_column($n['work']['assignment']['questions'], 'marks')));
        if ($practicals[0] !== []) {
            self::assertGreaterThanOrEqual(3, count($n['work']['practical questions']['questions']));
            self::assertGreaterThanOrEqual(15, array_sum(array_column($n['work']['practical questions']['questions'], 'marks')));
        }
        $inNotes = array_merge(...array_map(static fn (array $p): array => array_column($p['questions'] ?? [], 'prompt'), $n['parts']));
        self::assertSame([], array_values(array_intersect($inNotes, array_column($n['work']['quiz']['questions'], 'prompt'))), 'the quiz asks other questions than the notes');
    }

    /**
     * docs/authoring.md, "How ready-made notes are written": why first, then the base, small steps, pictures, and the learner thinks along.
     * @param list<string> $titles
     * @param list<string> $objectives
     */
    private function isWrittenForSlowLearners(string $text, array $titles, int $numbered, int $pictures, array $objectives, int $last, string $subject): void
    {
        self::assertSame(['Why this matters to you', 'Before we start', '1.'], [$titles[0], $titles[1], substr($titles[2], 0, 2)]);
        self::assertSame(['Mistakes to watch for', 'Where you will meet it', 'In short'], array_slice($titles, -3));
        self::assertGreaterThanOrEqual(4, $numbered);
        self::assertStringContainsString("\n## Words you will meet\n", $text);
        foreach ($objectives as $o) {
            self::assertStringContainsString("\n- $o", $text, 'the objectives stand in the notes');
        }
        $boxes = ['imagine' => 0, 'think' => 0];
        foreach (NoteParser::parse($text) as $b) {
            if ($b['t'] === 'box') {
                $boxes[$b['variant']] = ($boxes[$b['variant']] ?? 0) + 1;
                if ($b['variant'] === 'think') {
                    self::assertNotSame([], NoteParser::answer($b['blocks'])[1], 'needs an Answer: line');
                }
            }
            if ($b['t'] === 'para') {
                self::assertStringNotContainsString('Answer:', implode(' ', $b['lines']), 'an answer outside its box');
            }
        }
        self::assertGreaterThanOrEqual(5, $boxes['imagine'], 'Imagine and Think of');
        self::assertGreaterThanOrEqual(4, $boxes['think'], 'Stop and think');
        self::assertGreaterThanOrEqual(8, $pictures);
        self::assertGreaterThanOrEqual(10, $last, 'the end exercise');
        self::assertGreaterThan($subject === 'mathematics' || str_contains($text, 'frac{') || str_contains($text, '<=') || str_contains($text, 'x^2') || str_contains($text, 'sqrt(') ? 1800 : 2200, str_word_count($text), 'explained, not summed up; numbers do not count as words');
    }

    /** @return list<string> form|subject|title in small letters */
    private static function topics(): array
    {
        static $out = null;
        if ($out === null) {
            $out = [];
            foreach (['0005_topics', '0030_agriculture'] as $f) {
                preg_match_all('/\(([1-4]), \'([a-z]+)\', (?:NULL|\'[^\']*\'), \'((?:[^\']|\'\')+)\'/', (string) file_get_contents(self::DIR . "/../migrations/$f.sql"), $m, PREG_SET_ORDER);
                foreach ($m as $t) {
                    $out[] = mb_strtolower($t[1] . '|' . $t[2] . '|' . str_replace("''", "'", $t[3]));
                }
            }
        }

        return $out;
    }

    public function testEverySubjectHasNotesInEveryForm(): void
    {
        $have = [];
        foreach (self::files() as $name => $_) {
            [$form, $subject] = explode('-', $name);
            $have["$form-$subject"] = true;
        }
        foreach (array_keys(Subjects::NAMES) as $s) {
            foreach ([1, 2, 3, 4] as $f) {
                self::assertArrayHasKey("$f-$s", $have);
            }
        }
    }

    public function testNoPictureIsLeftOver(): void
    {
        $used = [];
        foreach (self::files() as [$f]) {
            preg_match_all('/^\[picture: ([a-z0-9-]+)/m', (string) file_get_contents($f), $m);
            array_push($used, ...$m[1]);
        }
        $there = array_map(static fn (string $f): string => basename($f, '.png'), glob(self::DIR . '/pictures/*.png') ?: []);
        sort($there);
        $used = array_values(array_unique($used));
        sort($used);
        self::assertSame($used, $there);
    }

    public function testWhatCountsAsATry(): void
    {
        $mcq = ['type' => 'mcq', 'data' => ['options' => ['a', 'b'], 'correct' => 1]];
        self::assertTrue(Attempt::tried($mcq, '0'));
        foreach (['', '5', 'x'] as $a) {
            self::assertFalse(Attempt::tried($mcq, $a), $a);
        }
        self::assertTrue(Attempt::tried(['type' => 'numeric', 'data' => []], 'about 12 m'));
        self::assertFalse(Attempt::tried(['type' => 'numeric', 'data' => []], '?'));
        $words = ['type' => 'short_text', 'data' => []];
        foreach (['', '...', 'I don\'t know', 'IDK', 'skip', 'ab'] as $a) {
            self::assertFalse(Attempt::tried($words, $a), $a);
        }
        self::assertTrue(Attempt::tried($words, 'They float'));
        self::assertTrue(Attempt::tried(['type' => 'grammar_fill', 'data' => []], 'a'));
        self::assertFalse(Attempt::tried(['type' => 'drawing', 'data' => []], 'I drew it'));
        self::assertTrue(Attempt::tried(['type' => 'drawing', 'data' => []], '', true));
    }

    public function testMissingAnswersAreNamed(): void
    {
        $q = static fn (int $id): array => ['id' => $id, 'type' => 'numeric', 'data' => []];
        $missing = Attempt::missing([$q(7), $q(8), $q(9)], [8 => '4']);
        self::assertSame([7 => 1, 9 => 3], $missing);
        self::assertStringStartsWith('Questions 1 and 3 still need an answer. Your other answers are saved.', Attempt::message($missing));
        self::assertStringStartsWith('Question 2 still needs an answer.', Attempt::message([8 => 2]));
    }

    public function testNuclideNumbersStandOverEachOther(): void
    {
        self::assertStringContainsString('<span class="nuclide"><sup>238</sup><sub>92</sub></span>U', NoteMarkup::inline('^{238}_{92}U'));
        self::assertStringContainsString('SO<sub>4</sub><sup>2-</sup>', NoteMarkup::inline('SO_4^{2-}'));
    }
}
