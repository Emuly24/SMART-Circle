<?php

declare(strict_types=1);

namespace SmartCircle\Application\Admissions;

use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Data\Repositories\EntryQuizRepository;
use SmartCircle\Support\Subjects;

/**
 * The entry quiz: honest and different for everyone.
 *  1. The applicant ticks what their class has covered.
 *  2. AccessService turns that into the topics that may be asked (the honesty rule).
 *  3. A mix is drawn from those: some of each subject, from different topics, not seen by them before,
 *     and not the same mix as another applicant's.
 */
final class EntryQuiz
{
    public const MINUTES = 20;
    private const GRACE_MINUTES = 2;
    private const MOST = 12;
    private const TRIES = 12;
    private const LETTERS = ['a', 'b', 'c', 'd'];

    public function __construct(
        private readonly EntryQuizRepository $quiz,
        private readonly AccessService $access,
    ) {
    }

    /** @param array<string, mixed> $app */
    public static function canTake(array $app): bool
    {
        return $app['quiz_finished_at'] === null && in_array($app['status'], ['submitted', 'shortlisted'], true);
    }

    /** The database has been updated for this quiz. */
    public function ready(): bool
    {
        return $this->quiz->ready();
    }

    /** @param array<string, mixed> $app */
    public static function started(array $app): bool
    {
        return ($app['quiz_set'] ?? null) !== null;
    }

    /**
     * Their subjects at school that we teach on their track (all of the track when they named none of them).
     * @param array<string, mixed> $app
     * @return list<string>
     */
    public static function subjects(array $app): array
    {
        $track = Subjects::forTrack((string) $app['track']);
        $taken = array_values(array_intersect($track, explode(',', (string) $app['subjects_taken'])));

        return $taken !== [] ? $taken : $track;
    }

    /**
     * What the applicant chooses from.
     * @param array<string, mixed> $app
     * @return array<string, array{before: list<array{id: int, title: string}>, now: list<array{id: int, title: string}>}> subject => topics
     */
    public function topics(array $app): array
    {
        $subjects = self::subjects($app);
        $out = array_fill_keys($subjects, ['before' => [], 'now' => []]);
        foreach ($this->access->quizTopics((int) $app['form'], $subjects) as $t) {
            $out[$t['subject']][$t['form'] < (int) $app['form'] ? 'before' : 'now'][] = ['id' => $t['id'], 'title' => $t['title']];
        }

        return array_filter($out, static fn (array $g): bool => $g['before'] !== [] || $g['now'] !== []);
    }

    /**
     * Draw this applicant's quiz and start the clock.
     * @param array<string, mixed> $app
     * @param list<int> $covered topic ids they ticked
     * @return int number of questions (0: we have none yet on what they covered, so the quiz counts as done)
     */
    public function begin(array $app, array $covered): int
    {
        if (!self::canTake($app)) {
            throw new AdmissionException('The entry quiz has already been completed.');
        }
        if (self::started($app)) {
            return count($this->quiz->questionsOf((int) $app['id']));
        }
        $subjects = self::subjects($app);
        $form = (int) $app['form'];
        $offered = array_column($this->access->quizTopics($form, $subjects), 'id');
        $covered = array_values(array_intersect($offered, $covered));
        $pool = $this->quiz->pool($subjects, $this->access->quizPool($form, $subjects, $covered), AccessService::quizAsksStandardEight($form));
        $seen = $this->quiz->seenBy((string) $app['phone'], (int) $app['id']);

        $set = [];
        $fingerprint = '';
        for ($try = 0; $try < self::TRIES; $try++) {
            $set = self::draw($pool, $subjects, $seen);
            $fingerprint = self::fingerprint($set);
            if (!$this->quiz->setUsed((int) $app['intake_id'], $fingerprint)) {
                break; // with very few questions two quizzes can still match: more questions, more variety
            }
        }
        $this->quiz->start((int) $app['id'], $covered, $set, $fingerprint);
        if ($set === []) {
            $this->quiz->finish((int) $app['id'], [], 0, 0);
        }

        return count($set);
    }

    /**
     * The applicant's questions without the answers, choices in an order of their own.
     * @param array<string, mixed> $app
     * @return list<array{id: int, subject: string, question: string, options: array<string, string>}>
     */
    public function questions(array $app): array
    {
        return array_map(static fn (array $q): array => [
            'id' => (int) $q['id'],
            'subject' => (string) $q['subject'],
            'question' => (string) $q['question'],
            'options' => self::options($q, (int) $app['id']),
            'draw' => (int) $q['allow_drawing'] === 1,
        ], $this->quiz->questionsOf((int) $app['id']));
    }

    /**
     * @param array<string, mixed> $app
     * @param array<string, string> $answers question id => a|b|c|d
     * @return array{score: int, total: int}
     */
    public function submit(array $app, array $answers): array
    {
        if (!self::canTake($app) || !self::started($app)) {
            throw new AdmissionException(self::canTake($app) ? 'Start the quiz first.' : 'The entry quiz has already been completed.');
        }
        $questions = $this->quiz->questionsOf((int) $app['id']);

        // Answers after the time limit (plus a little grace for slow connections) do not count.
        $late = time() - (int) strtotime((string) $app['quiz_started_at']) > (self::MINUTES + self::GRACE_MINUTES) * 60;
        $rows = [];
        $score = 0;
        foreach ($questions as $q) {
            $chosen = $answers[(string) $q['id']] ?? null;
            $chosen = in_array($chosen, self::LETTERS, true) && !$late ? $chosen : null;
            $correct = $chosen !== null && $chosen === $q['correct'];
            $score += $correct ? 1 : 0;
            $rows[(int) $q['id']] = ['chosen' => $chosen, 'is_correct' => $correct];
        }
        $this->quiz->finish((int) $app['id'], $rows, $score, count($questions));

        return ['score' => $score, 'total' => count($questions)];
    }

    /**
     * How each subject went, in encouraging words (Feedback::STATUSES).
     * @param array<string, mixed> $app
     * @return array<string, string> subject => got_it | partly | not_yet
     */
    public function bySubject(array $app): array
    {
        if ($app['quiz_finished_at'] === null || !$this->ready()) {
            return [];
        }

        return self::summary($this->quiz->questionsOf((int) $app['id']));
    }

    /** @param list<array<string, mixed>> $answered @return array<string, string> */
    public static function summary(array $answered): array
    {
        $sums = [];
        foreach ($answered as $q) {
            $sums[$q['subject']] ??= [0, 0];
            $sums[$q['subject']][0] += (int) $q['is_correct'];
            $sums[$q['subject']][1]++;
        }

        return array_map(static fn (array $s): string => Feedback::status((float) $s[0], (float) $s[1]), $sums);
    }

    /**
     * For the tutor: the answers, and what the applicant said their class has covered.
     * @return list<array<string, mixed>>
     */
    public function answers(int $applicationId): array
    {
        return $this->ready() ? $this->quiz->questionsOf($applicationId) : [];
    }

    /**
     * @param array<string, mixed> $app
     * @return array<string, array{covered: list<string>, not: list<string>}> subject => topic titles
     */
    public function coveredTopics(array $app): array
    {
        if (($app['quiz_covered'] ?? null) === null) {
            return [];
        }
        $ticked = array_map('intval', (array) json_decode((string) $app['quiz_covered'], true));
        $out = [];
        foreach ($this->topics($app) as $subject => $groups) {
            foreach ([...$groups['before'], ...$groups['now']] as $t) {
                $out[$subject] ??= ['covered' => [], 'not' => []];
                $out[$subject][in_array($t['id'], $ticked, true) ? 'covered' : 'not'][] = $t['title'];
            }
        }

        return $out;
    }

    /**
     * Pure apart from chance: an even share of each subject, unseen questions first, different topics first.
     * A subject with too few questions gives its places to the others.
     * @param list<array<string, mixed>> $pool rows with id, subject, topic_id
     * @param list<string> $subjects @param list<int> $seen
     * @return list<int> question ids, subject by subject
     */
    public static function draw(array $pool, array $subjects, array $seen): array
    {
        if ($subjects === []) {
            return [];
        }
        $most = min(self::MOST, max(2, (int) ceil(10 / count($subjects))) * count($subjects));
        $queues = [];
        foreach ($subjects as $s) {
            $rows = array_values(array_filter($pool, static fn (array $q): bool => $q['subject'] === $s));
            shuffle($rows);
            // The first question of each topic comes before a second one from the same topic.
            $times = [];
            $rank = [];
            foreach ($rows as $q) {
                $topic = (int) ($q['topic_id'] ?? 0);
                $times[$topic] = ($times[$topic] ?? 0) + 1;
                $rank[(int) $q['id']] = [in_array((int) $q['id'], $seen, true) ? 1 : 0, $topic === 0 ? 1 : $times[$topic]];
            }
            usort($rows, static fn (array $a, array $b): int => $rank[(int) $a['id']] <=> $rank[(int) $b['id']]);
            $queues[$s] = array_map(static fn (array $q): int => (int) $q['id'], $rows);
        }
        $picked = array_fill_keys($subjects, []);
        for ($n = 0; $n < $most;) {
            $before = $n;
            foreach ($subjects as $s) {
                if ($n < $most && $queues[$s] !== []) {
                    $picked[$s][] = array_shift($queues[$s]);
                    $n++;
                }
            }
            if ($n === $before) {
                break;
            }
        }

        return array_merge(...array_values($picked));
    }

    /** @param list<int> $ids */
    public static function fingerprint(array $ids): string
    {
        sort($ids);

        return md5(implode(',', $ids));
    }

    /**
     * The choices in an order that differs from applicant to applicant but stays the same for one of them.
     * @param array<string, mixed> $q
     * @return array<string, string> letter that is sent => text
     */
    public static function options(array $q, int $applicationId): array
    {
        $letters = self::LETTERS;
        usort($letters, static fn (string $a, string $b): int => md5("$applicationId-{$q['id']}-$a") <=> md5("$applicationId-{$q['id']}-$b"));
        $out = [];
        foreach ($letters as $l) {
            $out[$l] = (string) $q['option_' . $l];
        }

        return $out;
    }
}
