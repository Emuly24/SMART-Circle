<?php

declare(strict_types=1);

namespace SmartCircle\Application\Partners;

use SmartCircle\Data\Repositories\CoverageRepository;
use SmartCircle\Data\Repositories\SchoolProgressRepository;
use SmartCircle\Support\Subjects;

/**
 * How a school's students are getting on, for its teachers (their subjects) and its head teacher (all subjects).
 * Numbers for the group only. Results are left out while fewer than MIN_STUDENTS students stand behind them,
 * so that nobody can be picked out.
 */
final class SchoolProgressService
{
    public const MIN_STUDENTS = 3;

    public function __construct(
        private readonly SchoolProgressRepository $progress,
        private readonly CoverageRepository $coverage,
    ) {
    }

    /**
     * @param list<string> $subjects
     * @return array{rows: list<array<string, mixed>>, classes: list<array<string, mixed>>, active: array<int, array{students: int, week: int, month: int}>, rechecks: int}
     */
    public function report(int $schoolId, array $subjects): array
    {
        $by = static function (array $rows): array {
            $out = [];
            foreach ($rows as $r) {
                $out[$r['form'] . ' ' . $r['subject']] = $r;
            }

            return $out;
        };
        $groups = $this->progress->students($schoolId);
        $data = ['watched' => $by($this->progress->watched($schoolId)), 'practice' => $by($this->progress->practice($schoolId)),
            'marking' => $by($this->progress->marking($schoolId)), 'rechecks' => $by($this->progress->rechecks($schoolId)),
            'lessons' => $by($this->progress->lessons()), 'requested' => $by($this->progress->requested($schoolId))];
        $covered = $this->coverage->progress($schoolId);
        $rows = [];
        $rechecks = 0;
        for ($form = 1; $form <= 4; $form++) {
            foreach ($subjects as $subject) {
                $k = $form . ' ' . $subject;
                $rechecks += (int) ($data['rechecks'][$k]['n'] ?? 0);
                $rows[] = ['form' => $form, 'subject' => $subject, 'students' => self::taking($groups, $form, $subject),
                    'covered' => $covered[$k]['covered'] ?? 0, 'topics' => $covered[$k]['total'] ?? 0,
                    'watchers' => (int) ($data['watched'][$k]['students'] ?? 0),
                    'practised' => (int) ($data['practice'][$k]['students'] ?? 0), 'answered' => (int) ($data['practice'][$k]['answered'] ?? 0),
                    'marking' => self::share($data['marking'][$k] ?? null), 'rechecks' => (int) ($data['rechecks'][$k]['n'] ?? 0),
                    'lessons' => (int) ($data['lessons'][$k]['n'] ?? 0), 'requested' => (int) ($data['requested'][$k]['n'] ?? 0)];
            }
        }
        $active = [];
        foreach ($groups as $g) {
            $active[(int) $g['form']] = ['students' => ($active[(int) $g['form']]['students'] ?? 0) + (int) $g['n'], 'week' => 0, 'month' => 0];
        }
        foreach ($this->progress->active($schoolId) as $a) {
            if (isset($active[(int) $a['form']])) {
                $active[(int) $a['form']]['week'] = (int) $a['week'];
                $active[(int) $a['form']]['month'] = (int) $a['month'];
            }
        }
        ksort($active);
        $classes = array_values(array_filter($this->progress->classes($schoolId), static fn (array $c): bool => in_array($c['subject'], $subjects, true)));
        foreach ($classes as &$c) {
            $c['topics'] = $covered[$c['form'] . ' ' . $c['subject']]['total'] ?? 0;
        }

        return ['rows' => $rows, 'classes' => $classes, 'active' => $active, 'rechecks' => $rechecks];
    }

    /** Students of a form who take a subject. Pure. @param list<array<string, mixed>> $groups form, track, n */
    public static function taking(array $groups, int $form, string $subject): int
    {
        return array_sum(array_map(static fn (array $g): int =>
            (int) $g['form'] === $form && in_array($subject, Subjects::forTrack((string) $g['track']), true) ? (int) $g['n'] : 0, $groups));
    }

    /**
     * Marked answers in percent, adding up to 100. Null when there are none or too few students. Pure.
     * @param array<string, mixed>|null $m students, got_it, partly, not_yet
     * @return array{got_it: int, partly: int, not_yet: int}|null
     */
    public static function share(?array $m): ?array
    {
        $all = $m === null ? 0 : (int) $m['got_it'] + (int) $m['partly'] + (int) $m['not_yet'];
        if ($m === null || $all === 0 || (int) $m['students'] < self::MIN_STUDENTS) {
            return null;
        }
        $got = (int) round(100 * (int) $m['got_it'] / $all);
        $partly = min(100 - $got, (int) round(100 * (int) $m['partly'] / $all));

        return ['got_it' => $got, 'partly' => $partly, 'not_yet' => 100 - $got - $partly];
    }
}
