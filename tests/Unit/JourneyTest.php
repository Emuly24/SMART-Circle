<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Community\CorrectionService;
use SmartCircle\Application\Learning\JourneyService;

final class JourneyTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function work(float $score, string $subject = 'chemistry', int $id = 1, ?string $note = null): array
    {
        return ['assessment_id' => $id, 'score' => (string) $score, 'max_score' => '10', 'subject' => $subject, 'title' => "Work $id",
            'note_id' => $note === null ? null : 7, 'note_title' => $note, 'submitted_at' => sprintf('2026-10-%02d 10:00:00', $id)];
    }

    public function testStandingReadsTheLatestFivePieces(): void
    {
        self::assertNull(JourneyService::standing([]));
        self::assertSame('not_yet', JourneyService::standing([self::work(2)]));
        self::assertSame('partly', JourneyService::standing([self::work(2), self::work(8)]));
        self::assertSame('got_it', JourneyService::standing([self::work(0), self::work(0), ...array_fill(0, 5, self::work(8))]), 'a hard beginning does not follow a student');
    }

    public function testOnlySubjectsThatHaveBegunAndOnlyOfTheTrack(): void
    {
        $s = JourneyService::subjects(['mathematics', 'chemistry', 'biology'], ['mathematics' => 'not_yet', 'physics' => 'got_it'], [self::work(9), self::work(9, 'physics')]);
        self::assertSame(['mathematics' => ['start' => 'not_yet', 'now' => null, 'pieces' => 0], 'chemistry' => ['start' => null, 'now' => 'got_it', 'pieces' => 1]], $s);
    }

    public function testNextStepsAreTheNewestWorkWithSomethingToLearn(): void
    {
        $n = JourneyService::nextSteps([self::work(1, id: 1), self::work(5, id: 2), self::work(10, id: 3), self::work(0, id: 4, note: 'The mole'), self::work(7, id: 5)]);
        self::assertSame(['Work 5', 'The mole (exercise)', 'Work 2'], array_column($n, 'title'));
        self::assertSame(['partly', 'not_yet', 'partly'], array_column($n, 'status'));
        self::assertSame('/assessments/5/result', $n[0]['url']);
        self::assertSame([], JourneyService::nextSteps([self::work(10)]));
    }

    public function testTheRoadIsInOrderAndHoldsOnlyWhatHappened(): void
    {
        $m = JourneyService::milestones(['applied_at' => null, 'joined_at' => '2026-10-05 08:00:00'], ['question' => '2026-10-09 08:00:00', 'work' => '2026-10-06 08:00:00', 'writing' => null], [self::work(4, id: 7), self::work(10, id: 8)]);
        self::assertSame(['2026-10-05 08:00:00', '2026-10-06 08:00:00', '2026-10-08 10:00:00', '2026-10-09 08:00:00'], array_column($m, 'at'));
        self::assertStringContainsString('Work 8', $m[2]['text']);
    }

    public function testACorrectionNeedsAReason(): void
    {
        self::assertNotSame('', CorrectionService::problem('wrong'));
        self::assertSame('', CorrectionService::problem('The unit should be g/mol.'));
        self::assertNotSame('', CorrectionService::problem(str_repeat('a', 1001)));
    }
}
