<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** The public Team page: the admin and active team tutors who chose to be shown, and the wider circle in numbers. */
final class TeamPageRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function members(): array
    {
        return $this->db->all(
            "SELECT u.id, u.role, u.full_name, u.honorific, u.bio, u.avatar_at, COALESCE(t.subjects, '') AS subjects, u.created_at
             FROM users u LEFT JOIN team_profiles t ON t.user_id = u.id
             WHERE u.status = 'active' AND u.is_practice = 0 AND u.on_team_page = 1
               AND (u.role = 'tutor' OR (u.role = 'team' AND t.status = 'active'))
             ORDER BY u.role = 'tutor' DESC, u.created_at"
        );
    }

    public function isMember(int $userId): bool
    {
        foreach ($this->members() as $m) {
            if ((int) $m['id'] === $userId) {
                return true;
            }
        }

        return false;
    }

    /** @return array{partners: int, schools: int, students: int, guardians: int} */
    public function circle(): array
    {
        return [
            'partners' => (int) $this->db->scalar("SELECT COUNT(*) FROM users WHERE role = 'partner' AND status = 'active' AND is_practice = 0"),
            'schools' => (int) $this->db->scalar("SELECT COUNT(DISTINCT pp.school_id) FROM partner_profiles pp JOIN users u ON u.id = pp.user_id WHERE u.status = 'active' AND u.is_practice = 0 AND pp.school_id IS NOT NULL"),
            'students' => (int) $this->db->scalar("SELECT COUNT(*) FROM student_profiles sp JOIN users u ON u.id = sp.user_id WHERE sp.status = 'active' AND u.is_practice = 0"),
            'guardians' => (int) $this->db->scalar("SELECT COUNT(*) FROM student_profiles sp JOIN users u ON u.id = sp.user_id WHERE sp.guardian_confirmed_at IS NOT NULL AND sp.status = 'active' AND u.is_practice = 0"),
        ];
    }

    public function setBio(int $userId, ?string $bio, bool $show): void
    {
        $this->db->run('UPDATE users SET bio = ?, on_team_page = ? WHERE id = ?', [$bio, $show ? 1 : 0, $userId]);
    }
}
