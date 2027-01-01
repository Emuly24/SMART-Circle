<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Practice pages of topics, and the totals students chose to save. */
final class PlaygroundRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** False until "Update database" has been pressed. */
    public function ready(): bool
    {
        return $this->db->scalar("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'practice_progress'") !== null;
    }

    /** Topics with what is known about their practice, main topics before their subtopics. @return list<array<string, mixed>> */
    public function topics(string $subject, ?int $form = null): array
    {
        return $this->db->all('SELECT t.id, t.form, t.subject, t.parent_id, t.title, p.title AS parent_title, x.counts, x.is_public, x.updated_at, x.published_at,
                x.topic_id IS NOT NULL AS has_page, x.live IS NOT NULL AS is_live, x.live IS NOT NULL AND x.live <> x.body AS has_changes
            FROM topics t LEFT JOIN topics p ON p.id = t.parent_id LEFT JOIN practice_pages x ON x.topic_id = t.id
            WHERE t.subject = ? AND t.is_active = 1' . ($form !== null ? ' AND t.form = ?' : '') . '
            ORDER BY t.form, COALESCE(p.sort_order, t.sort_order), COALESCE(p.id, t.id), t.parent_id IS NOT NULL, t.sort_order, t.id', $form !== null ? [$subject, $form] : [$subject]);
    }

    /** How many topics have practice, for the subject tiles. @return list<array<string, mixed>> */
    public function live(bool $publicOnly): array
    {
        return $this->db->all('SELECT t.id, t.form, t.subject, x.counts FROM practice_pages x JOIN topics t ON t.id = x.topic_id AND t.is_active = 1
            WHERE x.live IS NOT NULL' . ($publicOnly ? ' AND x.is_public = 1' : ''));
    }

    /** @return array<string, mixed>|null */
    public function find(int $topicId): ?array
    {
        return $this->db->one('SELECT x.*, u.full_name AS who FROM practice_pages x LEFT JOIN users u ON u.id = x.updated_by WHERE x.topic_id = ?', [$topicId]);
    }

    public function save(int $topicId, string $body, int $userId): void
    {
        $this->db->run('INSERT INTO practice_pages (topic_id, body, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE body = VALUES(body), updated_by = VALUES(updated_by)', [$topicId, $body, $userId]);
    }

    /** @param array<string, mixed> $counts */
    public function publish(int $topicId, array $counts): void
    {
        $this->db->run('UPDATE practice_pages SET live = body, counts = ?, published_at = NOW() WHERE topic_id = ?', [json_encode($counts, JSON_UNESCAPED_UNICODE), $topicId]);
    }

    public function unpublish(int $topicId): void
    {
        $this->db->run('UPDATE practice_pages SET live = NULL, is_public = 0 WHERE topic_id = ?', [$topicId]);
    }

    public function setPublic(int $topicId, bool $on): void
    {
        $this->db->run('UPDATE practice_pages SET is_public = ? WHERE topic_id = ? AND live IS NOT NULL', [$on ? 1 : 0, $topicId]);
    }

    public function delete(int $topicId): void
    {
        $this->db->run('DELETE FROM practice_pages WHERE topic_id = ?', [$topicId]);
    }

    /** Has the student watched (nearly) all of a lesson? A lesson that was deleted keeps nobody waiting. */
    public function watched(int $userId, int $lessonId): bool
    {
        return $this->db->scalar('SELECT 1 FROM lessons l LEFT JOIN lesson_views v ON v.lesson_id = l.id AND v.user_id = ?
            WHERE l.id = ? AND v.completed_at IS NULL AND (l.duration_ms <= 0 OR COALESCE(v.watched_ms, 0) < l.duration_ms * 0.8)', [$userId, $lessonId]) === null;
    }

    /** Are the exercises inside these notes done? Notes without exercises count as read once their topic is open. */
    public function noteDone(int $userId, int $noteId): bool
    {
        return $this->db->scalar("SELECT 1 FROM note_blocks b LEFT JOIN submissions s ON s.assessment_id = b.assessment_id AND s.user_id = ? AND s.status <> 'in_progress'
            WHERE b.note_id = ? AND b.type = 'checkpoint' AND b.assessment_id IS NOT NULL AND s.id IS NULL LIMIT 1", [$userId, $noteId]) === null;
    }

    /** @return array<int, array<string, mixed>> by topic */
    public function progress(int $userId): array
    {
        $out = [];
        foreach ($this->db->all('SELECT p.*, t.title, t.subject, t.form FROM practice_progress p JOIN topics t ON t.id = p.topic_id WHERE p.user_id = ? ORDER BY p.updated_at DESC', [$userId]) as $r) {
            $out[(int) $r['topic_id']] = $r;
        }

        return $out;
    }

    /** Totals only grow, as in the English section: an old or repeated summary changes nothing. */
    public function saveProgress(int $userId, int $topicId, int $answered, int $gotIt, int $partly): void
    {
        $this->db->run('INSERT INTO practice_progress (user_id, topic_id, answered, got_it, partly) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE got_it = IF(VALUES(answered) > answered, VALUES(got_it), got_it), partly = IF(VALUES(answered) > answered, VALUES(partly), partly),
                answered = GREATEST(answered, VALUES(answered))', [$userId, $topicId, $answered, $gotIt, $partly]);
    }
}
