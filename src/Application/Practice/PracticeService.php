<?php

declare(strict_types=1);

namespace SmartCircle\Application\Practice;

use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Data\Repositories\PracticeRepository;

/**
 * "Try as": the admin enters practice accounts (students in each form, a partner teacher, a head teacher, an alumnus,
 * a team tutor) at a sample school, to see and test every page exactly as that person would.
 * Practice accounts are marked, cannot log in with a password, and are wiped by reset().
 */
final class PracticeService
{
    /** key => [role, name, phone, gender, form, track] */
    public const ACCOUNTS = [
        'student1' => ['student', 'Practice Student (Form 1)', '+265100000001', 'female', 1, 'general'],
        'student2' => ['student', 'Practice Student (Form 2)', '+265100000002', 'male', 2, 'general'],
        'student3' => ['student', 'Practice Student (Form 3 science)', '+265100000003', 'female', 3, 'science'],
        'student4' => ['student', 'Practice Student (Form 4 humanities)', '+265100000004', 'male', 4, 'humanities'],
        'partner' => ['partner', 'Practice Teacher', '+265100000005', 'female', null, null],
        'head' => ['head_teacher', 'Practice Head Teacher', '+265100000008', 'female', null, null],
        'alumni' => ['alumni', 'Practice Alumnus', '+265100000006', 'male', 4, 'science'],
        'team' => ['team', 'Practice Team Tutor (Maths, Physics)', '+265100000007', 'female', null, null],
    ];

    /** With the names of the story (flag youth_cast): these replace or join the accounts above. */
    public const CAST = [
        'student1' => ['student', 'Alice (practice)', '+265100000001', 'female', 1, 'general'],
        'maria' => ['student', 'Maria (practice)', '+265100000009', 'female', 3, 'science'],
        'partner' => ['partner', 'Mrs. Sokoloku (practice)', '+265100000005', 'female', null, null, 'biology'],
        'partner2' => ['partner', 'Mr. Kanthuzi (practice)', '+265100000010', 'male', null, null, 'english'],
        'head' => ['head_teacher', 'Mr. Nelson Osman (practice)', '+265100000008', 'male', null, null],
        'team' => ['team', 'Maupo (practice)', '+265100000007', 'male', null, null, 'mathematics,physics'],
        'team2' => ['team', 'Taina (practice)', '+265100000011', 'female', null, null, 'chemistry'],
        'alumni' => ['alumni', 'Angella (practice)', '+265100000006', 'female', 4, 'science', 'settled'],
        'alumni2' => ['alumni', 'Francis (practice)', '+265100000012', 'male', 4, 'science', 'preparing'],
        'alumni3' => ['alumni', 'Tasneem (practice)', '+265100000013', 'female', 4, 'humanities', 'waiting'],
    ];
    private const CAST_LABELS = [
        'student1' => 'Alice · Form 1', 'maria' => 'Maria · Form 3 science', 'partner' => 'Mrs. Sokoloku · Partner teacher, Biology', 'partner2' => 'Mr. Kanthuzi · Partner teacher, English',
        'head' => 'Mr. Nelson Osman · Head teacher', 'team' => 'Maupo · Team tutor, Maths and Physics', 'team2' => 'Taina · Team tutor, Chemistry',
        'alumni' => 'Angella · Alumna, settled in', 'alumni2' => 'Francis · Alumnus, preparing', 'alumni3' => 'Tasneem · Alumna, waiting',
    ];

    public const LABELS = [
        'student1' => 'Student · Form 1',
        'student2' => 'Student · Form 2',
        'student3' => 'Student · Form 3 science',
        'student4' => 'Student · Form 4 humanities',
        'partner' => 'Partner teacher',
        'head' => 'Head teacher',
        'alumni' => 'Alumnus',
        'team' => 'Team tutor (Maths, Physics)',
    ];

    public function __construct(
        private readonly PracticeRepository $practice,
        private readonly AuditLogRepository $audit,
        private readonly bool $cast = false,
    ) {
    }

    /** @return array<string, string> key => who it is */
    public function labels(): array
    {
        return $this->cast ? self::CAST_LABELS + self::LABELS : self::LABELS;
    }

    /** @return array<string, array<int, mixed>> */
    private function accounts(): array
    {
        return $this->cast ? self::CAST + self::ACCOUNTS : self::ACCOUNTS;
    }

    /** The user id of a practice account, creating the sample school and accounts the first time. */
    public function account(string $key, int $adminId): ?int
    {
        $account = $this->accounts()[$key] ?? null;
        if ($account === null) {
            return null;
        }
        if ($this->practice->count() === 0) {
            $this->seed($adminId);
        }

        // A kind of account that came later than this practice school is added to it now.
        return $this->practice->userByPhone($account[2]) ?? $this->create($account, $this->practice->school(), $adminId);
    }

    private function seed(int $adminId): void
    {
        $school = $this->practice->createSchool('Practice Secondary School');
        $ids = [];
        foreach ($this->accounts() as $key => $account) {
            $ids[$key] = $this->create($account, $school, $adminId);
        }
        $this->practice->coverage($school, $ids['partner']);
        if ($this->cast) {
            $this->practice->sampleClass($school, 1, 'East', $ids['partner2'], 'english');
            $this->practice->sampleClass($school, 3, 'Science', $ids['partner'], 'biology');
            $this->practice->sampleNote($ids['team2'], $ids['partner'], 'Mrs. Sokoloku (practice)', 'Practice Secondary School');
            $this->practice->sampleInvitation($ids['partner'], $adminId);
            // Her story waits for the tutor's approval, and the notes stay a draft: nothing of this reaches real students.
            $this->practice->sampleStory($ids['alumni']);
        }
    }

    /** @param array<int, mixed> $account role, name, phone, gender, form, track, and subjects (teachers) or stage (alumni) */
    private function create(array $account, int $school, int $adminId): int
    {
        [$role, $name, $phone, $gender, $form, $track] = $account;
        $id = $this->practice->createUser($role, $name, $phone, $gender);
        match ($role) {
            'student' => $this->practice->studentProfile($id, (int) $form, (string) $track, $school),
            'alumni' => [$this->practice->studentProfile($id, (int) $form, (string) $track, $school), $this->practice->graduate($id, (string) ($account[6] ?? 'not_started'))],
            'partner' => isset($account[6]) ? $this->practice->partnerProfile($id, $school, $adminId, (string) $account[6]) : $this->practice->partnerProfile($id, $school, $adminId),
            'head_teacher' => $this->practice->partnerProfile($id, $school, $adminId, ''),
            'team' => $this->practice->teamProfile($id, $adminId, (string) ($account[6] ?? 'mathematics,physics')),
            default => null,
        };

        return $id;
    }

    /** Only an active admin may return from the first-time visitor preview. */
    public function isActiveAdmin(int $userId): bool
    {
        return $this->practice->isActiveAdmin($userId);
    }

    public function exists(): bool
    {
        return $this->practice->count() > 0;
    }

    public function reset(int $adminId, string $ip): void
    {
        $this->practice->reset();
        $this->audit->record($adminId, 'practice_reset', 'Practice accounts and their data removed', $ip);
    }
}
