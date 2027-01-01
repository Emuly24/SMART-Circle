<?php

declare(strict_types=1);

namespace SmartCircle\Application\Admin;

use SmartCircle\Data\Repositories\ReportRepository;
use SmartCircle\Data\Repositories\VisitRepository;
use SmartCircle\Support\Subjects;

/**
 * The admin's activity report: everything that happened on the site in a period, section by section
 * (people, teaching, exercises and marking, communication, community, partner teachers), with what needs
 * attention now. Practice accounts are left out.
 */
final class ActivityReportService
{
    public const PERIODS = ['week' => 'Last 7 days', 'month' => 'Last 30 days', 'quarter' => 'Last 90 days', 'year' => 'Last 12 months', 'custom' => 'Choose dates'];

    private const DAYS = ['week' => 7, 'month' => 30, 'quarter' => 90, 'year' => 365];

    public function __construct(
        private readonly ReportRepository $reports,
        private readonly ?VisitRepository $visits = null,
        private readonly bool $history = false,
    ) {
    }

    /** "1 h 5 min", "4 min 10 s", "35 s". Pure. */
    public static function duration(?float $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }
        $s = (int) round($seconds);
        if ($s >= 3600) {
            return intdiv($s, 3600) . ' h ' . intdiv($s % 3600, 60) . ' min';
        }

        return $s >= 60 ? intdiv($s, 60) . ' min ' . ($s % 60) . ' s' : $s . ' s';
    }

    /**
     * Site visits: totals, time spent, who, devices, pages, where people came from, per day. Pure apart from the repository.
     * @return array<string, mixed>|null
     */
    private function visitReport(string $a, string $b): ?array
    {
        if ($this->visits === null) {
            return null;
        }
        $t = $this->visits->totals($a, $b);

        return [
            'totals' => $t,
            'rows' => [
                ['Visits', number_format($t['visits']), 'a visit ends after 30 minutes without a new page'],
                ['Visitors', number_format($t['visitors']), number_format($t['members']) . ' signed-in members'],
                ['Pages seen', number_format($t['views']), $t['visits'] > 0 ? round($t['views'] / $t['visits'], 1) . ' pages per visit' : ''],
                ['Time on the site per visit', self::duration($t['visits'] > 0 ? $t['seconds'] / $t['visits'] : null), 'average'],
                ['Time per page', self::duration($t['timed_views'] > 0 ? $t['seconds'] / $t['timed_views'] : null), 'average, up to 30 minutes a page'],
                ['Total time on the site', self::duration((float) $t['seconds']), 'everyone together'],
            ],
            'roles' => $this->visits->by('role', $a, $b),
            'devices' => $this->visits->by('device', $a, $b),
            'pages' => $this->visits->by('path', $a, $b, 15),
            'referrers' => $this->visits->by('referrer', $a, $b),
            'daily' => $this->visits->daily($a, $b),
        ];
    }

    /**
     * The period's start (inclusive) and end (exclusive), as dates. Pure.
     * @return array{period: string, from: string, to: string, label: string}
     */
    public static function period(string $period, string $from = '', string $to = '', ?\DateTimeImmutable $today = null): array
    {
        $today ??= new \DateTimeImmutable('today');
        $valid = static fn (string $d): ?\DateTimeImmutable => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && ($x = \DateTimeImmutable::createFromFormat('!Y-m-d', $d)) !== false && $x->format('Y-m-d') === $d ? $x : null;
        if ($period === 'custom' && ($f = $valid($from)) !== null && ($t = $valid($to)) !== null && $f <= $t && $f->diff($t)->days <= 3660) {
            return ['period' => 'custom', 'from' => $f->format('Y-m-d'), 'to' => $t->modify('+1 day')->format('Y-m-d'),
                'label' => $f->format('j M Y') . ' – ' . $t->format('j M Y')];
        }
        $period = isset(self::DAYS[$period]) ? $period : 'month';
        $start = $today->modify('-' . (self::DAYS[$period] - 1) . ' days');

        return ['period' => $period, 'from' => $start->format('Y-m-d'), 'to' => $today->modify('+1 day')->format('Y-m-d'),
            'label' => self::PERIODS[$period] . ' (' . $start->format('j M') . ' – ' . $today->format('j M Y') . ')'];
    }

    /** @return array<string, mixed> the whole report */
    public function build(string $period, string $from = '', string $to = ''): array
    {
        $p = self::period($period, $from, $to);
        $a = $p['from'] . ' 00:00:00';
        $b = $p['to'] . ' 00:00:00';
        $f = $this->reports->figures($a, $b);

        return $p + [
            'figures' => $f,
            'headline' => [
                ['Active students', $f['students_active']],
                ['Students who logged in', $f['students_seen']],
                ['Lessons watched', $f['lesson_views']],
                ['Exercises handed in', $f['submissions']],
                ['Messages', $f['messages']],
                ['Emails sent', $f['emails_sent']],
            ],
            'sections' => self::sections($f),
            'attention' => self::attention($f),
            'byForm' => self::byForm($this->reports->studentsByForm()),
            'logins' => $this->reports->loginsByRole($a, $b),
            'applications' => $this->reports->grouped('applications', 'status', 'created_at', $a, $b),
            'requests' => $this->reports->grouped('topic_requests', 'status', 'created_at', $a, $b),
            'lessonsBySubject' => array_map(static fn (array $r): array => ['label' => Subjects::NAMES[$r['label']] ?? $r['label'], 'n' => $r['n']], $this->reports->grouped('lessons', 'subject', 'published_at', $a, $b)),
            'topLessons' => $this->reports->topLessons($a, $b),
            'quiet' => $this->reports->quietStudents(),
            'audit' => $this->reports->auditLog($a, $b),
            'visits' => $this->visitReport($a, $b),
            'months' => $this->history && $this->visits !== null ? $this->visits->monthly() : [],
        ];
    }

    /** Rows of [label, value, explanation] per section. Pure. @param array<string, int|float|null> $f @return array<string, list<array{0: string, 1: string, 2: string}>> */
    public static function sections(array $f): array
    {
        $n = static fn (string $k): string => number_format((int) ($f[$k] ?? 0));
        $avg = static fn (string $k, string $unit = ''): string => ($f[$k] ?? null) === null ? '—' : rtrim(rtrim(number_format((float) $f[$k], 1), '0'), '.') . $unit;
        $share = static fn (string $part, string $whole): string => (int) ($f[$whole] ?? 0) === 0 ? '—' : round(100 * (int) $f[$part] / (int) $f[$whole]) . '%';

        return [
            'People' => [
                ['Active students', $n('students_active'), 'admitted and not left'],
                ['New students', $n('students_new'), 'accounts created in the period'],
                ['Students who logged in', $n('students_seen') . ' (' . $share('students_seen', 'students_active') . ')', 'share of active students'],
                ['Quiet for 14 days or more', $n('students_quiet'), 'active students not seen recently'],
                ['Guardians who confirmed', $n('guardians_confirmed'), $n('guardians_waiting') . ' still to confirm'],
                ['Applications received', $n('applications_new'), $n('applications_decided') . ' decided in the period'],
                ['Partner teachers', $n('partners_active'), $n('partners_seen') . ' logged in during the period'],
                ['Team tutors', $n('team_active'), 'active volunteers'],
                ['Alumni', $n('alumni'), 'former students with accounts'],
                ['Logins', $n('logins'), $n('logins_failed') . ' failed attempts (wrong password or blocked)'],
            ],
            'Teaching' => [
                ['Lessons published', $n('lessons_published'), $n('lessons_total') . ' published in all'],
                ['Students who watched', $n('lesson_viewers'), $n('lesson_views') . ' lesson views'],
                ['Lessons watched to the end', $n('lesson_completions'), 'completions in the period'],
                ['Minutes watched', $n('minutes_watched'), 'furthest point reached, added up'],
                ['Exit tickets', $n('exit_tickets'), 'average understanding ' . $avg('understanding', ' / 5')],
                ['Notes and slides written', $n('notes_new'), $n('notes_published') . ' published in all'],
                ['Library handouts added', $n('library_new'), 'free public handouts'],
                ['Topic requests', $n('requests_new'), $n('request_votes') . ' “me too” votes · ' . $n('requests_open') . ' open now'],
                ['“My class has covered it” reports', $n('student_topic_reports'), 'from students'],
                ['Coverage reports from schools', $n('coverage_reports'), 'from partner teachers'],
            ],
            'Exercises and marking' => [
                ['Exercises and exams set', $n('assessments_new'), 'created in the period'],
                ['Handed in', $n('submissions'), 'submissions'],
                ['Marked', $n('marked'), 'average mark ' . $avg('average_percent', '%')],
                ['Time to mark', $avg('marking_hours', ' h'), 'average from hand-in to mark'],
                ['Waiting for marking', $n('waiting_marking'), 'now'],
                ['Re-check requests', $n('rechecks_new'), $n('rechecks_resolved') . ' answered'],
                ['Quick 5 answers', $n('quick5'), $avg('quick5_correct', '%') . ' right'],
            ],
            'Communication' => [
                ['Messages', $n('messages'), $n('announcements') . ' announcements · ' . $n('support_rooms') . ' new private rooms'],
                ['Emails sent', $n('emails_sent'), $n('emails_failed') . ' failed · ' . $n('emails_waiting') . ' waiting now'],
                ['Notifications', $n('notifications'), 'in the bell'],
                ['Office hours', $n('office_slots') . ' slots', $n('office_bookings') . ' bookings'],
                ['Termly feedback', $n('feedback'), 'average clarity ' . $avg('clarity', ' / 5')],
                ['Letters and certificates issued', $n('documents'), 'verifiable documents'],
            ],
            'Community' => [
                ['Comments', $n('comments'), $n('reactions') . ' reactions'],
                ['Wall posts', $n('wall_posts'), 'shared work'],
                ['Alumni posts and replies', $n('alumni_posts'), ''],
                ['Weekly challenges', $n('challenges'), 'set in the period'],
                ['Achievements earned', $n('achievements'), ''],
                ['Reports to look at', $n('reports_open'), 'now'],
            ],
            'Partner teachers and reviews' => [
                ['Calendar checks', $n('calendar_checks'), 'school dates confirmed or corrected'],
                ['Resources shared', $n('school_resources'), 'schemes of work, past papers …'],
                ['Topics suggested', $n('topic_suggestions'), ''],
                ['Questions suggested', $n('question_suggestions'), ''],
                ['Notes checked', $n('note_reviews'), 'teacher reviews of notes'],
                ['Lessons checked', $n('lesson_reviews'), 'teacher reviews of lessons'],
            ],
        ];
    }

    /** What needs doing now. Pure. @param array<string, int|float|null> $f @return list<array{0: string, 1: string}> [text, link] */
    public static function attention(array $f): array
    {
        $items = [];
        $add = static function (string $key, string $one, string $many, string $link) use ($f, &$items): void {
            $c = (int) ($f[$key] ?? 0);
            if ($c > 0) {
                $items[] = [$c . ' ' . ($c === 1 ? $one : $many), $link];
            }
        };
        $add('waiting_marking', 'piece of work waiting for marking', 'pieces of work waiting for marking', '/studio/marking');
        $add('applications_waiting', 'application to review', 'applications to review', '/studio/admissions');
        $add('requests_open', 'open topic request', 'open topic requests', '/studio/requests');
        $add('students_quiet', 'student quiet for 14 days or more', 'students quiet for 14 days or more', '/studio/students');
        $add('guardians_waiting', 'guardian still to confirm', 'guardians still to confirm', '/studio/guardians');
        $add('reports_open', 'community report to look at', 'community reports to look at', '/studio/community');
        $add('emails_waiting', 'email waiting to be sent', 'emails waiting to be sent', '/studio/mail');

        return $items;
    }

    /** @param list<array{form: int, gender: string, n: int}> $rows @return array<int, array{girls: int, boys: int, total: int}> Pure. */
    public static function byForm(array $rows): array
    {
        $out = [];
        for ($form = 1; $form <= 4; $form++) {
            $out[$form] = ['girls' => 0, 'boys' => 0, 'total' => 0];
        }
        foreach ($rows as $r) {
            if (!isset($out[$r['form']])) {
                continue;
            }
            $key = $r['gender'] === 'female' ? 'girls' : ($r['gender'] === 'male' ? 'boys' : null);
            if ($key !== null) {
                $out[$r['form']][$key] += $r['n'];
            }
            $out[$r['form']]['total'] += $r['n'];
        }

        return $out;
    }

    /**
     * The report as CSV rows (section, measure, value, note). Pure.
     * @param array<string, mixed> $report
     * @return list<list<string>>
     */
    public static function csvRows(array $report): array
    {
        $rows = [['SMART Circle activity report', (string) $report['label'], '', ''], ['Section', 'Measure', 'Value', 'Note']];
        foreach ($report['sections'] as $section => $list) {
            foreach ($list as [$label, $value, $note]) {
                $rows[] = [$section, $label, $value, $note];
            }
        }
        foreach ($report['byForm'] as $form => $c) {
            $rows[] = ['Students by form', 'Form ' . $form, (string) $c['total'], $c['girls'] . ' girls, ' . $c['boys'] . ' boys'];
        }
        foreach (($report['visits']['rows'] ?? []) as [$label, $value, $note]) {
            $rows[] = ['Site visits', $label, $value, $note];
        }
        foreach (($report['visits']['pages'] ?? []) as $pg) {
            $rows[] = ['Most visited pages', $pg['label'], (string) $pg['views'], $pg['visitors'] . ' visitors, ' . self::duration($pg['seconds']) . ' a view'];
        }
        foreach ($report['topLessons'] as $l) {
            $rows[] = ['Most watched lessons', $l['title'], (string) $l['viewers'], 'Form ' . $l['form'] . ' ' . (Subjects::NAMES[$l['subject']] ?? $l['subject']) . ', ' . $l['completed'] . ' to the end'];
        }

        return $rows;
    }
}
