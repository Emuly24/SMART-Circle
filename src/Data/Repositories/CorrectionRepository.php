<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** What students think is wrong in a lesson or in notes, with the answer. */
final class CorrectionRepository
{
    private const WITH_PLACE = 'SELECT c.*, u.full_name, sp.form AS author_form, COALESCE(l.title, n.title) AS place_title,
                COALESCE(l.subject, n.subject) AS subject, COALESCE(l.created_by, n.created_by) AS owner
         FROM content_corrections c JOIN users u ON u.id = c.user_id LEFT JOIN student_profiles sp ON sp.user_id = u.id
         LEFT JOIN lessons l ON c.target_type = \'lesson\' AND l.id = c.target_id
         LEFT JOIN notes n ON c.target_type = \'note\' AND n.id = c.target_id
         WHERE (l.id IS NOT NULL OR n.id IS NOT NULL)';

    public function __construct(private readonly Database $db)
    {
    }

    /** False on a site where "Update database" has not been pressed yet. */
    public function ready(): bool
    {
        return $this->db->scalar("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'content_corrections'") !== null;
    }

    public function add(string $type, int $targetId, int $userId, string $body, ?int $timeMs): int
    {
        return $this->db->insert(
            'INSERT INTO content_corrections (target_type, target_id, user_id, body, lesson_time_ms) VALUES (?, ?, ?, ?, ?)',
            [$type, $targetId, $userId, $body, $timeMs]
        );
    }

    public function countToday(int $userId): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM content_corrections WHERE user_id = ? AND created_at >= CURDATE()', [$userId]);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one(self::WITH_PLACE . ' AND c.id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> what this student sent about one lesson or notes, newest first */
    public function mine(string $type, int $targetId, int $userId): array
    {
        return $this->db->all('SELECT * FROM content_corrections WHERE target_type = ? AND target_id = ? AND user_id = ? ORDER BY id DESC LIMIT 20', [$type, $targetId, $userId]);
    }

    /** @return list<array<string, mixed>> what was put right here: the answer and the day, not who saw it */
    public function putRight(string $type, int $targetId): array
    {
        return $this->db->all(
            "SELECT id, lesson_time_ms, reply, replied_at FROM content_corrections WHERE target_type = ? AND target_id = ? AND status = 'fixed' ORDER BY replied_at DESC, id DESC LIMIT 20",
            [$type, $targetId]
        );
    }

    /** @return list<array<string, mixed>> for those who answer, the ones that wait first */
    public function all(bool $includeAnswered): array
    {
        return $this->db->all(self::WITH_PLACE . ($includeAnswered ? '' : " AND c.status = 'open'") . " ORDER BY c.status = 'open' DESC, c.created_at DESC, c.id DESC LIMIT 200");
    }

    /** Answers it once. @return bool false when somebody else has just answered */
    public function answer(int $id, string $status, string $reply, int $userId): bool
    {
        return $this->db->run(
            "UPDATE content_corrections SET status = ?, reply = ?, replied_by = ?, replied_at = NOW() WHERE id = ? AND status = 'open'",
            [$status, $reply, $userId, $id]
        )->rowCount() > 0;
    }
}
