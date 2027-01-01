<?php

declare(strict_types=1);

namespace SmartCircle\Application\Partners;

use SmartCircle\Application\Security\RateLimiter;
use SmartCircle\Data\Database;
use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Data\Repositories\HeadTeacherRepository;
use SmartCircle\Data\Repositories\SchoolRepository;
use SmartCircle\Data\Repositories\StudentRepository;
use SmartCircle\Data\Repositories\UserRepository;
use SmartCircle\Support\Codes;
use SmartCircle\Support\Subjects;

/**
 * Head teachers see how SMART Circle goes at their school: every subject and class, as numbers, and nothing about a single
 * student. They cannot change anything. The tutor creates the account and hands over a one-time setup code.
 * The same overview is open to the tutor, to print or send when a school has no head teacher account.
 */
final class HeadTeacherService
{
    private const CODE_VALID_DAYS = 30;

    public function __construct(
        private readonly Database $db,
        private readonly UserRepository $users,
        private readonly HeadTeacherRepository $heads,
        private readonly SchoolRepository $schools,
        private readonly StudentRepository $codes,
        private readonly SchoolProgressService $progress,
        private readonly SchoolService $school,
        private readonly AuditLogRepository $audit,
        private readonly RateLimiter $limiter,
        private readonly bool $classTicks = true,
    ) {
    }

    /* ---------- Accounts ---------- */

    /**
     * @param array<string, mixed> $input full_name, phone, email, school_name, district
     * @return array{errors: array<string, string>, user_id: ?int, code: ?string}
     */
    public function invite(array $input, int $tutorId, string $ip): array
    {
        $v = PartnerService::validate($input);
        $c = $v['clean'];
        $errors = array_diff_key($v['errors'], ['subjects' => 1]);
        if ($errors === [] && $this->users->findByPhone((string) $c['phone']) !== null) {
            $errors['phone'] = 'Someone already has an account with this phone number.';
        }
        if ($errors !== []) {
            return ['errors' => $errors, 'user_id' => null, 'code' => null];
        }
        [$id, $code] = $this->db->transaction(function () use ($c, $tutorId): array {
            $id = $this->users->create('head_teacher', $c['full_name'], $c['phone'], password_hash(Codes::random(24), PASSWORD_DEFAULT), $c['email']);
            $this->heads->createProfile($id, $this->schools->findOrCreate($c['school_name'], $c['district']), $tutorId);

            return [$id, $this->newCode($id, $tutorId)];
        });
        $this->audit->record($tutorId, 'head_teacher_invited', $c['full_name'] . ', ' . $c['school_name'], $ip);

        return ['errors' => [], 'user_id' => $id, 'code' => $code];
    }

    public function issueCode(int $userId, int $tutorId, string $ip): ?string
    {
        if ($this->heads->find($userId) === null) {
            return null;
        }
        $this->audit->record($tutorId, 'head_teacher_code', (string) $userId, $ip);

        return $this->newCode($userId, $tutorId);
    }

    public function setActive(int $userId, bool $active, int $tutorId, string $ip): void
    {
        $this->heads->setStatus($userId, $active ? 'active' : 'disabled');
        $this->audit->record($tutorId, $active ? 'head_teacher_enabled' : 'head_teacher_disabled', (string) $userId, $ip);
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->heads->all();
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId): ?array
    {
        return $this->heads->find($userId);
    }

    private function newCode(int $userId, int $tutorId): string
    {
        $code = Codes::random(8);
        $this->codes->createCode($userId, 'setup', password_hash($code, PASSWORD_DEFAULT), self::CODE_VALID_DAYS, $tutorId);

        return $code;
    }

    /* ---------- The overview ---------- */

    /** @return array<string, mixed>|null school, report, needs, totals; null when there is no such school */
    public function overview(int $schoolId): ?array
    {
        $school = $this->schools->find($schoolId);
        if ($school === null) {
            return null;
        }
        $report = $this->progress->report($schoolId, array_keys(Subjects::NAMES));
        $students = array_sum(array_column($report['active'], 'students'));

        return ['school' => $school, 'report' => $report, 'students' => $students, 'fresh' => $this->school->freshness($schoolId),
            'needs' => self::needs($report['rows'], $students, $this->school->freshness($schoolId), $this->heads->subjectsWithTeacher($schoolId), $this->classTicks ? $this->heads->classes($schoolId) : null)];
    }

    /**
     * What SMART Circle needs from the school, most useful first. Pure.
     * @param list<array<string, mixed>> $rows from SchoolProgressService::report
     * @param array{last: ?string, days: ?int, stale: bool} $fresh
     * @param list<string> $withTeacher subjects with a partner teacher
     * @param int|null $classes classes that were set up; null when classes are not used
     * @return list<string>
     */
    public static function needs(array $rows, int $students, array $fresh, array $withTeacher, ?int $classes): array
    {
        if ($students === 0) {
            return [];
        }
        $needs = $missing = [];
        $taken = [];
        foreach ($rows as $r) {
            if ($r['students'] > 0) {
                $taken[$r['subject']] = true;
                if ($r['topics'] > 0 && $r['covered'] === 0) {
                    $missing[$r['form']][] = Subjects::NAMES[$r['subject']];
                }
            }
        }
        if ($missing !== []) {
            $needs[] = 'Tick the topics already taught in ' . self::listed(array_map(static fn (int $f, array $s): string => 'Form ' . $f . ' (' . self::listed($s) . ')', array_keys($missing), $missing)) . '. Until then our students cannot open lessons there.';
        } elseif ($fresh['stale']) {
            $needs[] = 'Update the topics taught' . ($fresh['days'] === null ? '' : '; the last update was ' . $fresh['days'] . ' days ago') . '. New topics open for students only after a teacher ticks them.';
        }
        $alone = array_map(static fn (string $s): string => Subjects::NAMES[$s], array_values(array_diff(array_keys($taken), $withTeacher)));
        if ($alone !== []) {
            $needs[] = 'Ask one teacher to be the link for ' . self::listed($alone) . '. It takes a few minutes a week.';
        }
        if ($classes === 0 && $withTeacher !== []) {
            $needs[] = 'If classes of one form move at different speeds, ask teachers to add their classes and tick topics for each one.';
        }

        return $needs;
    }

    /** "a, b and c", at most six. @param list<string> $items */
    private static function listed(array $items): string
    {
        $more = count($items) - 6;
        $items = array_slice($items, 0, 6);
        if ($more > 0) {
            $items[] = $more . ' more';
        }
        $last = array_pop($items);

        return $items === [] ? (string) $last : implode(', ', $items) . ' and ' . $last;
    }

    /** A ready message for the staff group. No student is named. Pure. @param list<string> $needs */
    public static function staffMessage(string $school, int $students, array $needs, string $url): string
    {
        $lines = array_map(static fn (string $n): string => '• ' . $n, $needs);

        return "Dear colleagues,\n\nSMART Circle gives free lessons to $students student" . ($students === 1 ? '' : 's') . " of $school. It opens a topic only after we have taught it in class, so it depends on us.\n\n"
            . ($lines === [] ? "Thank you for keeping the topics up to date. Please go on.\n" : "What would help now:\n" . implode("\n", $lines) . "\n") . "\n" . $url . "\n\nThank you.";
    }

    /** May this person have one more PDF made now? Also writes down that the summary was taken. */
    public function allowPdf(int $userId, int $schoolId, string $ip): bool
    {
        if (!$this->limiter->allow('school_pdf', (string) $userId, 15, 900)) {
            return false;
        }
        $this->audit->record($userId, 'school_summary', 'School ' . $schoolId, $ip);

        return true;
    }
}
