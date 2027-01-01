<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Work that waits for the tutor: read from where it lives, and kept in one queue. */
final class TutorActionRepository
{
    public const LIMIT = 200;

    /**
     * Everything that is waiting now, per kind: ref, title, link. Practice accounts are left out. Titles hold a name and
     * a reference at most, never what someone wrote.
     */
    private const SOURCES = [
        'application' => "SELECT a.id AS ref, CONCAT('New application: ', a.full_name, ' (', a.reference, ')') AS title, CONCAT('/studio/admissions/', a.id) AS link
             FROM applications a WHERE a.status = 'submitted'",
        'guardian' => "SELECT CONCAT(p.user_id, IF(p.guardian_declined_at IS NULL, '', '-no')) AS ref,
                    CONCAT(IF(p.guardian_declined_at IS NULL, 'Guardian has not confirmed yet: ', 'A guardian says they do not know: '), u.full_name) AS title, CONCAT('/studio/guardians/', p.user_id) AS link
             FROM student_profiles p JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.is_practice = 0
             WHERE p.status = 'active' AND p.guardian_confirmed_at IS NULL AND p.guardian_phone IS NOT NULL AND (p.guardian_declined_at IS NOT NULL OR p.created_at < NOW() - INTERVAL 3 DAY)",
        'recheck' => "SELECT r.id AS ref, CONCAT('Re-check asked: ', a.title) AS title, CONCAT('/studio/rechecks/', r.id) AS link
             FROM recheck_requests r JOIN submissions s ON s.id = r.submission_id JOIN assessments a ON a.id = s.assessment_id JOIN users u ON u.id = r.user_id AND u.is_practice = 0 WHERE r.status = 'open'",
        'writing' => "SELECT r.id AS ref, CONCAT('Re-check asked for a piece of writing (no. ', r.piece_id, ')') AS title, CONCAT('/studio/writing/', r.piece_id) AS link
             FROM writing_rechecks r JOIN writing_pieces p ON p.id = r.piece_id JOIN users u ON u.id = p.user_id AND u.is_practice = 0 WHERE r.status = 'open'",
        'correction' => "SELECT c.id AS ref, CONCAT('Something may be wrong in ', IF(c.target_type = 'note', 'notes: ', 'a lesson: '), COALESCE(l.title, n.title)) AS title, '/studio/corrections' AS link
             FROM content_corrections c JOIN users u ON u.id = c.user_id AND u.is_practice = 0 LEFT JOIN lessons l ON c.target_type = 'lesson' AND l.id = c.target_id
             LEFT JOIN notes n ON c.target_type = 'note' AND n.id = c.target_id WHERE c.status = 'open' AND (l.id IS NOT NULL OR n.id IS NOT NULL)",
        'join' => "SELECT p.user_id AS ref, CONCAT('A teacher wants to join: ', u.full_name) AS title, CONCAT('/studio/partners/', p.user_id) AS link
             FROM partner_profiles p JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.is_practice = 0 WHERE p.verified_at IS NULL
             UNION ALL SELECT CONCAT('guest-', i.id), CONCAT('A teacher will present a lesson: ', t.title), CONCAT('/studio/partners/', i.user_id)
             FROM guest_invitations i JOIN topics t ON t.id = i.topic_id WHERE i.status = 'accepted' AND i.answered_at > NOW() - INTERVAL 7 DAY",
        'lesson' => "SELECT l.id AS ref, CONCAT('Lesson ready to check and publish: ', l.title) AS title, CONCAT('/studio/lessons/', l.id) AS link
             FROM lessons l JOIN users u ON u.id = l.created_by AND u.is_practice = 0
             WHERE l.status = 'draft' AND l.created_at > NOW() - INTERVAL 30 DAY AND (l.guest_submitted_at IS NOT NULL OR (u.role IN ('tutor', 'team') AND l.created_at < NOW() - INTERVAL 12 HOUR))",
        'report' => "SELECT r.id AS ref, CONCAT('Something was reported as not right (no. ', r.id, ')') AS title, '/studio/community' AS link FROM content_reports r WHERE r.status = 'open'",
        'private' => "SELECT CONCAT(c.id, '-', m.id) AS ref, CONCAT('A student wrote in a private room (no. ', c.id, ')') AS title, CONCAT('/studio/support/', c.id) AS link
             FROM conversations c JOIN messages m ON m.id = (SELECT MAX(x.id) FROM messages x WHERE x.conversation_id = c.id) JOIN users u ON u.id = c.student_id AND u.is_practice = 0
             WHERE c.kind = 'support' AND m.user_id = c.student_id",
        'alumni' => "SELECT CONCAT('q', q.id) AS ref, CONCAT(IF(q.from_role = 'student', 'A student', 'An alumnus'), ' asks the alumni and you (no. ', q.id, ')') AS title, CONCAT('/alumni/questions/', q.id) AS link
             FROM alumni_help_requests q WHERE q.status = 'open'
             UNION ALL SELECT CONCAT('settled', a.user_id), CONCAT('Has settled in, please confirm: ', u.full_name), CONCAT('/studio/alumni-bridge/', a.user_id)
             FROM alumni_profiles a JOIN users u ON u.id = a.user_id AND u.status = 'active' AND u.is_practice = 0 WHERE a.settled_asked_at IS NOT NULL AND a.stage <> 'settled'
             UNION ALL SELECT CONCAT('guide', g.id), CONCAT('A guide to check: ', g.title), CONCAT('/alumni/guides/', g.id) FROM alumni_guidance_posts g WHERE g.status = 'pending'
             UNION ALL SELECT CONCAT('story', s.id), CONCAT('A story to read (no. ', s.id, ')'), '/studio/alumni-bridge#stories' FROM alumni_story_cards s WHERE s.status = 'pending'",
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array{ref: string, title: string, link: string}> */
    public function waiting(string $type): array
    {
        $sql = self::SOURCES[$type] ?? null;

        return $sql === null ? [] : $this->db->all('SELECT * FROM (' . $sql . ') w LIMIT ' . self::LIMIT);
    }

    /** One row for each event; a thing that closed by itself and came back opens again, but is not emailed twice. */
    public function raise(string $type, string $ref, string $title, string $link): void
    {
        $this->db->run(
            "INSERT INTO tutor_actions (type, ref, title, link) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), done_at = IF(status = 'done' AND done_by IS NULL, NULL, done_at), status = IF(done_by IS NULL, 'open', status)",
            [$type, $ref, mb_substr($title, 0, 200), mb_substr($link, 0, 200)]
        );
    }

    /** @return array<int, array{type: string, ref: string, title: string}> id => what is open now */
    public function openKeys(): array
    {
        $out = [];
        foreach ($this->db->all("SELECT id, type, ref, title FROM tutor_actions WHERE status = 'open'") as $r) {
            $out[(int) $r['id']] = ['type' => (string) $r['type'], 'ref' => (string) $r['ref'], 'title' => (string) $r['title']];
        }

        return $out;
    }

    /** @param list<int> $ids */
    public function close(array $ids, ?int $by): void
    {
        if ($ids !== []) {
            $this->db->run("UPDATE tutor_actions SET status = 'done', done_at = NOW(), done_by = ? WHERE status = 'open' AND id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', [$by, ...$ids]);
        }
    }

    /** @return list<array<string, mixed>> newest last */
    public function open(): array
    {
        return $this->db->all("SELECT * FROM tutor_actions WHERE status = 'open' ORDER BY raised_at, id LIMIT 500");
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM tutor_actions WHERE id = ?', [$id]);
    }

    /** Takes waiting items for one email; two requests never take the same one. @param list<int> $ids @return list<array<string, mixed>> */
    public function claim(array $ids, string $batch): array
    {
        $this->db->run("UPDATE tutor_actions SET emailed_at = NOW(), batch = ? WHERE emailed_at IS NULL AND status = 'open' AND id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', [$batch, ...$ids]);

        return $this->db->all('SELECT * FROM tutor_actions WHERE batch = ? ORDER BY raised_at, id', [$batch]);
    }

    public function release(string $batch): void
    {
        $this->db->run('UPDATE tutor_actions SET emailed_at = NULL, batch = NULL WHERE batch = ?', [$batch]);
    }

    /** @return array<string, string> type => until when, those muted now */
    public function mutes(): array
    {
        return array_column($this->db->all('SELECT type, until_at FROM tutor_action_mutes WHERE until_at > NOW()'), 'until_at', 'type');
    }

    public function mute(string $type, int $hours, int $by): void
    {
        $this->db->run('INSERT INTO tutor_action_mutes (type, until_at, muted_by) VALUES (?, NOW() + INTERVAL ? HOUR, ?) ON DUPLICATE KEY UPDATE until_at = VALUES(until_at), muted_by = VALUES(muted_by)', [$type, $hours, $by]);
    }

    public function unmute(string $type): void
    {
        $this->db->run('DELETE FROM tutor_action_mutes WHERE type = ?', [$type]);
    }

    /** Emails of this kind made since midnight. */
    public function emailsToday(): int
    {
        return (int) $this->db->scalar("SELECT COUNT(*) FROM mail_queue WHERE template_key = 'tutor_action' AND created_at >= CURDATE()");
    }

    /** @return list<array<string, mixed>> */
    public function emails(): array
    {
        return $this->db->all("SELECT id, subject, status, attempts, last_error, created_at, sent_at FROM mail_queue WHERE template_key = 'tutor_action' ORDER BY id DESC LIMIT 20");
    }

    /** Emails of the last week that could not be sent, or are being tried again. */
    public function troubled(): int
    {
        return (int) $this->db->scalar("SELECT COUNT(*) FROM mail_queue WHERE template_key = 'tutor_action' AND status <> 'sent' AND attempts > 0 AND created_at > NOW() - INTERVAL 7 DAY");
    }
}
