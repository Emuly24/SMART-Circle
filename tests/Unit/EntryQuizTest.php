<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Admissions\EntryQuiz;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Support\Subjects;

final class EntryQuizTest extends TestCase
{
    /** @return list<array<string, mixed>> $n questions on each of $topics topics per subject */
    private static function pool(array $subjects, int $topics, int $n): array
    {
        $rows = [];
        foreach (array_values($subjects) as $s => $subject) {
            for ($t = 1; $t <= $topics; $t++) {
                for ($i = 0; $i < $n; $i++) {
                    $rows[] = ['id' => count($rows) + 1, 'subject' => $subject, 'topic_id' => $s * 100 + $t];
                }
            }
        }

        return $rows;
    }

    public function testDrawSharesPlacesEvenlyAndSpreadsTopics(): void
    {
        $subjects = array_keys(Subjects::NAMES);
        $pool = self::pool($subjects, 4, 3);
        $by = array_column($pool, null, 'id');
        for ($i = 0; $i < 30; $i++) {
            $set = EntryQuiz::draw($pool, $subjects, []);
            self::assertCount(12, array_unique($set));
            self::assertSame(array_fill_keys($subjects, 2), array_count_values(array_map(static fn (int $id): string => $by[$id]['subject'], $set)));
            self::assertCount(12, array_unique(array_map(static fn (int $id): int => $by[$id]['topic_id'], $set)), 'never two on one topic while others wait');
        }
    }

    public function testDrawVariesAndPrefersUnseen(): void
    {
        $pool = self::pool(['biology'], 5, 4);
        $sets = [];
        for ($i = 0; $i < 20; $i++) {
            $sets[EntryQuiz::fingerprint(EntryQuiz::draw($pool, ['biology'], []))] = true;
        }
        self::assertGreaterThan(10, count($sets));
        self::assertSame([], array_intersect(EntryQuiz::draw($pool, ['biology'], range(1, 10)), range(1, 10)));
    }

    public function testThinSubjectsGiveTheirPlacesAway(): void
    {
        $pool = [...self::pool(['mathematics'], 5, 4), ['id' => 900, 'subject' => 'english', 'topic_id' => 77]];
        $set = EntryQuiz::draw($pool, ['mathematics', 'english'], []);
        self::assertCount(10, $set);
        self::assertContains(900, $set);
        self::assertSame([], EntryQuiz::draw([], ['mathematics'], []));
        self::assertSame([], EntryQuiz::draw($pool, [], []));
    }

    public function testChoicesKeepTheirLettersButNotTheirPlaces(): void
    {
        $q = ['id' => 7, 'option_a' => 'one', 'option_b' => 'two', 'option_c' => 'three', 'option_d' => 'four'];
        $orders = [];
        for ($app = 1; $app <= 30; $app++) {
            $o = EntryQuiz::options($q, $app);
            self::assertSame($o, EntryQuiz::options($q, $app), 'the same after a reload');
            self::assertSame('two', $o['b']);
            $orders[implode('', array_keys($o))] = true;
        }
        self::assertGreaterThan(5, count($orders));
    }

    public function testWordsAndSubjects(): void
    {
        $row = static fn (string $s, int $ok): array => ['subject' => $s, 'is_correct' => $ok];
        self::assertSame(
            ['physics' => 'got_it', 'biology' => 'partly', 'english' => 'not_yet'],
            EntryQuiz::summary([$row('physics', 1), $row('physics', 1), $row('biology', 1), $row('biology', 0), $row('english', 0)])
        );
        self::assertSame(['mathematics', 'biology'], EntryQuiz::subjects(['track' => 'humanities', 'subjects_taken' => 'mathematics,physics,biology']));
        self::assertSame(Subjects::HUMANITIES, EntryQuiz::subjects(['track' => 'humanities', 'subjects_taken' => '']));
        self::assertTrue(AccessService::quizAsksStandardEight(1));
        self::assertFalse(AccessService::quizAsksStandardEight(2));
    }

    public function testDraftFileIsWellFormedAndMatchesTheMigration(): void
    {
        $out = (string) tempnam(sys_get_temp_dir(), 'quiz');
        exec('php ' . escapeshellarg(dirname(__DIR__, 2) . '/tools/generate-quiz-seed.php') . ' ' . escapeshellarg($out) . ' 2>&1', $lines, $code);
        self::assertSame(0, $code, implode("\n", $lines));
        self::assertFileEquals(dirname(__DIR__, 2) . '/database/migrations/0034_quiz_drafts.sql', $out);
        unlink($out);
    }
}
