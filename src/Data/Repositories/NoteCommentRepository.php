<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

final class NoteCommentRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string, mixed>> oldest first */
    public function forNote(int $noteId): array
    {
        return $this->db->all(
            'SELECT c.*, u.full_name, u.role, s.name AS school_name, d.full_name AS resolver FROM note_comments c
             LEFT JOIN users u ON u.id = c.user_id LEFT JOIN partner_profiles pp ON pp.user_id = c.user_id LEFT JOIN schools s ON s.id = pp.school_id
             LEFT JOIN users d ON d.id = c.resolved_by WHERE c.note_id = ? ORDER BY c.id',
            [$noteId]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM note_comments WHERE id = ?', [$id]);
    }

    public function add(int $noteId, ?int $parentId, int $userId, string $body): int
    {
        return $this->db->insert('INSERT INTO note_comments (note_id, parent_id, user_id, body) VALUES (?, ?, ?, ?)', [$noteId, $parentId, $userId, $body]);
    }

    /** @param int|null $userId who marked it as done; null opens it again */
    public function resolve(int $id, ?int $userId): void
    {
        $this->db->run('UPDATE note_comments SET resolved_by = ?, resolved_at = IF(? IS NULL, NULL, NOW()) WHERE id = ?', [$userId, $userId, $id]);
    }

    /** @return list<int> everyone who wrote in a thread */
    public function inThread(int $threadId): array
    {
        return array_map('intval', array_column($this->db->all(
            'SELECT DISTINCT user_id FROM note_comments WHERE (id = ? OR parent_id = ?) AND user_id IS NOT NULL', [$threadId, $threadId]), 'user_id'));
    }

    /**
     * People who can be mentioned: those given, and everyone who commented.
     * @param list<int> $ids
     * @return array<int, array{full_name: string, role: string}>
     */
    public function people(int $noteId, array $ids): array
    {
        $ids = array_values(array_unique($ids));
        $out = [];
        foreach ($this->db->all(
            "SELECT id, full_name, role FROM users WHERE status = 'active' AND (id IN (SELECT user_id FROM note_comments WHERE note_id = ?)"
            . ($ids !== [] ? ' OR id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '') . ')',
            [$noteId, ...$ids]
        ) as $r) {
            $out[(int) $r['id']] = ['full_name' => (string) $r['full_name'], 'role' => (string) $r['role']];
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    public function openFor(int $userId): array
    {
        return $this->db->all(
            'SELECT c.id, c.note_id, c.body, c.created_at, n.title, (SELECT COUNT(*) FROM note_comments a WHERE a.parent_id = c.id AND a.user_id <> c.user_id) AS answers
             FROM note_comments c JOIN notes n ON n.id = c.note_id
             WHERE c.user_id = ? AND c.parent_id IS NULL AND c.resolved_at IS NULL ORDER BY answers > 0 DESC, c.id DESC LIMIT 5',
            [$userId]
        );
    }
}
