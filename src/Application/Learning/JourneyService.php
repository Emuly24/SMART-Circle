<?php

declare(strict_types=1);

namespace SmartCircle\Application\Learning;

use SmartCircle\Application\Admissions\EntryQuiz;
use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Application\Assessments\ExamService;
use SmartCircle\Data\Repositories\CorrectionRepository;
use SmartCircle\Data\Repositories\EntryQuizRepository;
use SmartCircle\Data\Repositories\JourneyRepository;
use SmartCircle\Support\Subjects;

/**
 * My journey: where a student started, what they understand now and the next step. In words, never in percentages, and
 * never beside anyone else. The page is the student's own. Marks that are not released yet are left out.
 */
final class JourneyService
{
    /** "Now" is read from the last few pieces of work in a subject, so one hard day does not decide it. */
    private const LATEST = 5;
    private const STEPS = 3;

    public function __construct(
        private readonly JourneyRepository $repo,
        private readonly EntryQuizRepository $quiz,
        private readonly CorrectionRepository $corrections,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function forStudent(int $userId): ?array
    {
        $start = $this->repo->start($userId);
        if ($start === null) {
            return null;
        }
        $work = $this->work($userId);
        $corrections = $this->corrections->ready();
        $quiz = $start['application_id'] !== null && $start['quiz_finished_at'] !== null && $this->quiz->ready()
            ? EntryQuiz::summary($this->quiz->questionsOf((int) $start['application_id'])) : [];

        return [
            'start' => $start,
            'subjects' => self::subjects(Subjects::forTrack((string) $start['track']), $quiz, $work),
            'milestones' => self::milestones($start, $this->repo->firsts($userId, $corrections), $work),
            'counts' => array_filter($this->repo->counts($userId, $corrections)),
            'next' => self::nextSteps($work),
        ];
    }

    /** @return list<array{title: string, url: string, status: string}> what to look at again, for the page with the grades */
    public function next(int $userId): array
    {
        return self::nextSteps($this->work($userId));
    }

    /** @return list<array<string, mixed>> */
    private function work(int $userId): array
    {
        return array_values(array_filter($this->repo->marked($userId), static fn (array $w): bool => ExamService::resultsVisible($w)));
    }

    /**
     * How a subject stands over several pieces of work. Pure. One piece says "Got it" only for a full mark; over several,
     * four fifths is "Got it" and two fifths is "Partly there".
     * @param list<array<string, mixed>> $work
     */
    public static function standing(array $work): ?string
    {
        $shares = array_map(static fn (array $w): float => (float) $w['score'] / (float) $w['max_score'], array_slice($work, -self::LATEST));
        if ($shares === []) {
            return null;
        }
        $share = array_sum($shares) / count($shares);

        return $share >= .8 ? 'got_it' : ($share >= .4 ? 'partly' : 'not_yet');
    }

    /**
     * @param list<string> $subjects
     * @param array<string, string> $quiz subject => status
     * @param list<array<string, mixed>> $work oldest first
     * @return array<string, array{start: ?string, now: ?string, pieces: int}> only subjects that have begun
     */
    public static function subjects(array $subjects, array $quiz, array $work): array
    {
        $out = [];
        foreach ($subjects as $s) {
            $mine = array_values(array_filter($work, static fn (array $w): bool => $w['subject'] === $s));
            if (isset($quiz[$s]) || $mine !== []) {
                $out[$s] = ['start' => $quiz[$s] ?? null, 'now' => self::standing($mine), 'pieces' => count($mine)];
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $start
     * @param array<string, string|null> $firsts
     * @param list<array<string, mixed>> $work
     * @return list<array{at: string, text: string}> oldest first
     */
    public static function milestones(array $start, array $firsts, array $work): array
    {
        $full = null;
        foreach ($work as $w) {
            if (Feedback::status((float) $w['score'], (float) $w['max_score']) === 'got_it') {
                $full = $w;
                break;
            }
        }
        $all = [
            [$start['applied_at'] ?? null, 'You applied.'],
            [$start['joined_at'] ?? null, 'You joined the circle.'],
            [$firsts['question'] ?? null, 'You asked your first question. That takes courage.'],
            [$firsts['work'] ?? null, 'You handed in your first piece of work.'],
            [$full['submitted_at'] ?? null, 'You got everything in a piece of work: ' . ($full === null ? '' : self::name($full)) . '.'],
            [$firsts['writing'] ?? null, 'You sent your first piece of writing.'],
            [$firsts['corrected'] ?? null, 'You saw something that was wrong, and it was put right because of you.'],
        ];
        $out = [];
        foreach ($all as [$at, $text]) {
            if ($at !== null) {
                $out[] = ['at' => (string) $at, 'text' => $text];
            }
        }
        usort($out, static fn (array $a, array $b): int => $a['at'] <=> $b['at']);

        return $out;
    }

    /**
     * The newest work that still has something to learn from. Pure.
     * @param list<array<string, mixed>> $work oldest first
     * @return list<array{title: string, url: string, status: string}>
     */
    public static function nextSteps(array $work): array
    {
        $out = [];
        foreach (array_reverse($work) as $w) {
            $status = Feedback::status((float) $w['score'], (float) $w['max_score']);
            if ($status !== 'got_it' && count($out) < self::STEPS) {
                $out[] = ['title' => self::name($w), 'url' => '/assessments/' . $w['assessment_id'] . '/result', 'status' => $status];
            }
        }

        return $out;
    }

    /** @param array<string, mixed> $w an exercise inside notes is known by the notes */
    private static function name(array $w): string
    {
        return $w['note_id'] !== null && ($w['note_title'] ?? null) !== null ? $w['note_title'] . ' (exercise)' : (string) $w['title'];
    }
}
