<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Head teachers. Like partner teachers they have a row in partner_profiles that links them to their school (no subjects). */
final class HeadTeacherRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function createProfile(int $userId, int $schoolId, int $tutorId): void
    {
        $this->db->run("INSERT INTO partner_profiles (user_id, school_id, subjects, verified_at, verified_by) VALUES (?, ?, '', NOW(), ?)", [$userId, $schoolId, $tutorId]);
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->all(self::SELECT . ' ORDER BY s.name, u.full_name');
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId): ?array
    {
        return $this->db->one(self::SELECT . ' AND u.id = ?', [$userId]);
    }

    public function setStatus(int $userId, string $status): void
    {
        $this->db->run("UPDATE users SET status = ? WHERE id = ? AND role = 'head_teacher' AND status <> 'removed'", [$status, $userId]);
    }

    /** Subjects with at least one active partner teacher at the school. @return list<string> */
    public function subjectsWithTeacher(int $schoolId): array
    {
        $rows = $this->db->all("SELECT pp.subjects FROM partner_profiles pp JOIN users u ON u.id = pp.user_id AND u.role = 'partner' AND u.status = 'active' WHERE pp.school_id = ?", [$schoolId]);

        return array_values(array_unique(array_filter(explode(',', implode(',', array_column($rows, 'subjects'))))));
    }

    /** Classes that teachers have set up at the school. */
    public function classes(int $schoolId): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM school_classes WHERE school_id = ? AND ended_at IS NULL', [$schoolId]);
    }

    private const SELECT = "SELECT u.id, u.full_name, u.honorific, u.phone, u.email, u.status, u.last_login_at, pp.school_id, s.name AS school_name, s.district
         FROM users u JOIN partner_profiles pp ON pp.user_id = u.id LEFT JOIN schools s ON s.id = pp.school_id WHERE u.role = 'head_teacher' AND u.status <> 'removed'";
}
