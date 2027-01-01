<?php

declare(strict_types=1);

namespace SmartCircle\Application\Partners;

use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Data\Repositories\ClassRepository;
use SmartCircle\Support\Subjects;

/**
 * A teacher's own classes. A tick for a class opens the topic for the students of that class, and taking it back
 * (with a reason) closes it from then on; what students already did stays. What a class says goes before the
 * school-wide ticks, which still count where the class says nothing. AccessService decides; this only records.
 */
final class ClassService
{
    /** Classes older than this are offered for closing at the end of the year. */
    public const OLD_DAYS = 60;

    public function __construct(
        private readonly ClassRepository $classes,
        private readonly TopicService $topics,
        private readonly AccessService $access,
        private readonly NotificationService $notifications,
        private readonly ?AuditLogRepository $audit = null,
    ) {
    }

    /** @return list<array<string, mixed>> with subject_list */
    public function mine(int $userId): array
    {
        return array_map(static fn (array $c): array => $c + ['subject_list' => explode(',', (string) $c['subjects'])], $this->classes->forTeacher($userId));
    }

    /** @return list<array<string, mixed>> */
    public function forSchool(int $schoolId): array
    {
        return $this->classes->forSchool($schoolId);
    }

    /** @return array<string, mixed>|null a class of this school year */
    public function find(int $id): ?array
    {
        $c = $this->classes->find($id);

        return $c === null || $c['ended_at'] !== null ? null : $c;
    }

    public function schoolOf(int $classId): ?int
    {
        return $this->classes->schoolOf($classId);
    }

    /** @return list<string> */
    public function subjects(int $classId, int $userId): array
    {
        return $this->classes->subjects($classId, $userId);
    }

    /** "Form 2 East", also when a teacher typed "2 East" or "Form 2 East" as the name. Pure. */
    public static function cleanName(int $form, string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return trim((string) preg_replace('/^(form\s*)?' . $form . '(?=\s|[A-Za-z])\s*/iu', '', $name));
    }

    /**
     * A teacher adds a class, or joins it when a colleague has added it already.
     * @param list<string> $mySubjects the subjects this teacher may teach
     * @param array<string, mixed> $in form, name, subjects (list)
     * @return array{errors: array<string, string>, id: ?int}
     */
    public function add(int $userId, int $schoolId, array $mySubjects, array $in): array
    {
        $form = (int) ($in['form'] ?? 0);
        $name = self::cleanName($form, (string) ($in['name'] ?? ''));
        $subjects = array_values(array_intersect($mySubjects, Subjects::clean((array) ($in['subjects'] ?? []))));
        $errors = [];
        if ($form < 1 || $form > 4) {
            $errors['form'] = 'Choose the form.';
        }
        if ($name === '' || mb_strlen($name) > 30) {
            $errors['name'] = 'Write the name of the class, for example East or A (up to 30 letters).';
        }
        if ($subjects === []) {
            $errors['subjects'] = 'Choose what you teach this class.';
        }
        if ($errors !== []) {
            return ['errors' => $errors, 'id' => null];
        }
        $first = $this->classes->options($schoolId, $form) === [];
        $id = $this->classes->findOrCreate($schoolId, $form, $name, $userId);
        foreach ($subjects as $s) {
            $this->classes->addTeacher($id, $userId, $s);
        }
        $this->audit?->record($userId, 'class_join', 'Form ' . $form . ' ' . $name . ' (' . $id . '): ' . implode(', ', $subjects));
        if ($first) {
            $this->notifications->notify($this->classes->unplaced($schoolId, $form), 'class', 'Which class are you in?',
                'Your teachers now tell SMART Circle what each class has covered. Choose your class so that the right topics open for you.', '/topics');
        }

        return ['errors' => [], 'id' => $id];
    }

    public function leave(int $classId, int $userId): void
    {
        $this->classes->removeTeacher($classId, $userId);
        $this->audit?->record($userId, 'class_leave', 'Class ' . $classId);
    }

    public function end(int $classId, int $tutorId): void
    {
        $this->classes->end($classId);
        $this->audit?->record($tutorId, 'class_end', 'Class ' . $classId);
    }

    /* ---------- Ticks ---------- */

    /** The topics of a class and subject with the class's own tick. @return list<array<string, mixed>> */
    public function tree(int $classId, int $form, string $subject): array
    {
        $ticks = $this->classes->coverage($classId, $subject);
        $none = ['status' => '', 'taught_on' => null];
        $add = static function (array $t) use ($ticks, $none): array {
            $tick = $ticks[(int) $t['id']] ?? $none;

            return ['coverage' => $tick['status'] === 'not_yet' ? '' : $tick['status'], 'taught_on' => $tick['taught_on']] + $t;
        };
        $tree = array_map($add, $this->topics->tree($form, $subject));
        foreach ($tree as &$t) {
            $t['children'] = array_map($add, $t['children']);
        }

        return $tree;
    }

    /**
     * What a saved form changes. Pure.
     * @param array<int, array{status: string, taught_on: ?string}> $now the ticks as they are
     * @param array<int, string> $wanted topic id => covered | covering | next | '' (not yet)
     * @return array{changes: array<int, array{from: ?string, to: string, taught_on: ?string}>, closing: list<int>} closing: taught before, not any more
     */
    public static function changes(array $now, array $wanted, string $day): array
    {
        $taught = static fn (?string $s): bool => in_array($s, ['covered', 'covering'], true);
        $changes = [];
        $closing = [];
        foreach ($wanted as $id => $to) {
            $from = $now[$id]['status'] ?? null;
            $to = $to === '' ? 'not_yet' : $to;
            if ($from === $to || ($from === null && $to === 'not_yet')) {
                continue;
            }
            if ($taught($from) && !$taught($to)) {
                $closing[] = $id;
            }
            $changes[$id] = ['from' => $from, 'to' => $to, 'taught_on' => $taught($to) ? ($taught($from) ? ($now[$id]['taught_on'] ?? $day) : $day) : null];
        }

        return ['changes' => $changes, 'closing' => $closing];
    }

    /**
     * @param array<string, mixed> $class
     * @param array<string, mixed> $posted topic id => status
     * @return array{errors: array<string, string>, opened: int, closed: int}
     */
    public function save(array $class, string $subject, array $posted, string $taughtOn, string $reason, int $userId): array
    {
        $allowed = [];
        foreach ($this->topics->tree((int) $class['form'], $subject) as $t) {
            $allowed[(int) $t['id']] = true;
            foreach ($t['children'] as $c) {
                $allowed[(int) $c['id']] = true;
            }
        }
        $day = self::day($taughtOn);
        if ($day === null) {
            return ['errors' => ['taught_on' => 'Choose a day in the last year, not in the future.'], 'opened' => 0, 'closed' => 0];
        }
        $d = self::changes($this->classes->coverage((int) $class['id'], $subject), SchoolService::cleanCoverage($posted, $allowed), $day);
        $reason = trim($reason);
        if ($d['closing'] !== [] && mb_strlen($reason) < 5) {
            return ['errors' => ['reason' => 'You took back ' . (count($d['closing']) === 1 ? 'a topic' : count($d['closing']) . ' topics') . ' that was marked as taught. Write why; it is kept with the change.'], 'opened' => 0, 'closed' => 0];
        }
        if ($d['changes'] === []) {
            return ['errors' => [], 'opened' => 0, 'closed' => 0];
        }
        $ids = $this->affected(array_keys($d['changes']));
        $before = $this->access->openSet((int) $class['school_id'], $ids);
        $this->classes->save((int) $class['id'], (int) $class['school_id'], $d['changes'], $userId, $reason === '' ? null : mb_substr($reason, 0, 300));
        $this->access->notifyUnlocked($before, $this->access->openSet((int) $class['school_id'], $ids), 'Your class has covered');

        return ['errors' => [], 'closed' => count($d['closing']),
            'opened' => count(array_filter($d['changes'], static fn (array $c): bool => in_array($c['to'], ['covered', 'covering'], true)))];
    }

    /** A day within the last year as Y-m-d; today when empty; null when it makes no sense. Pure. */
    public static function day(string $day, ?string $today = null): ?string
    {
        $today ??= date('Y-m-d');
        if ($day === '') {
            return $today;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        if ($d === false || $d->format('Y-m-d') !== $day || $day > $today || $d < new \DateTimeImmutable($today . ' -366 days')) {
            return null;
        }

        return $day;
    }

    /** @return list<array<string, mixed>> */
    public function log(int $classId, string $subject): array
    {
        return $this->classes->log($classId, $subject);
    }

    /* ---------- Students ---------- */

    /**
     * What a student is asked or shown: the classes of their form at their school, and the one they chose.
     * @param array<string, mixed>|null $profile
     * @return array{options: list<array<string, mixed>>, mine: ?array<string, mixed>}
     */
    public function forStudent(?array $profile): array
    {
        if ($profile === null || empty($profile['school_id'])) {
            return ['options' => [], 'mine' => null];
        }

        return ['options' => $this->classes->options((int) $profile['school_id'], (int) $profile['form']),
            'mine' => !empty($profile['class_id']) ? $this->find((int) $profile['class_id']) : null];
    }

    /** A student chooses once; after that only the tutor changes it. @param array<string, mixed> $profile @return string error or '' */
    public function choose(array $profile, int $classId): string
    {
        $mine = $this->forStudent($profile);
        if ($mine['mine'] !== null) {
            return 'You have already chosen your class. Ask the tutor if it is wrong.';
        }

        return $this->place($profile, $classId, (int) $profile['user_id']);
    }

    /** The tutor sets or clears a student's class. @param array<string, mixed> $profile @return string error or '' */
    public function place(array $profile, ?int $classId, int $byUser): string
    {
        if ($classId !== null && !in_array($classId, array_map(static fn (array $o): int => (int) $o['id'], $this->forStudent($profile)['options']), true)) {
            return 'Choose a class of this school and form.';
        }
        $this->classes->setStudent((int) $profile['user_id'], $classId);
        $this->audit?->record($byUser, 'class_student', 'Student ' . $profile['user_id'] . ': class ' . ($profile['class_id'] ?? 'none') . ' -> ' . ($classId ?? 'none'));

        return '';
    }

    public function taughtOn(int $userId, int $topicId): ?string
    {
        return $this->classes->taughtOn($userId, $topicId);
    }

    /* ---------- End of the year ---------- */

    public function countOld(): int
    {
        return count($this->classes->olderThan(date('Y-m-d', strtotime('-' . self::OLD_DAYS . ' days'))));
    }

    public function endOld(): int
    {
        $ids = $this->classes->olderThan(date('Y-m-d', strtotime('-' . self::OLD_DAYS . ' days')));
        array_map($this->classes->end(...), $ids);

        return count($ids);
    }

    /** A tick on a main topic counts for its subtopics too. @param list<int> $ids @return list<int> */
    private function affected(array $ids): array
    {
        $all = $ids;
        foreach ($ids as $id) {
            foreach ($this->topics->children($id) as $c) {
                $all[] = (int) $c['id'];
            }
        }

        return array_values(array_unique($all));
    }
}
