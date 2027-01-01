<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Closing, restoring and erasing a member's account. */
final class MemberRepository
{
    public const FORMER = 'Former member';
    private const USER_FIELDS = ['full_name', 'phone', 'email', 'honorific', 'bio', 'avatar_at', 'status', 'password_hash'];
    private const GUARDIAN_FIELDS = ['guardian_name', 'guardian_phone', 'guardian_relationship', 'guardian_whatsapp', 'guardian_email', 'guardian_token'];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one(
            'SELECT u.*, r.snapshot, r.reason, r.removed_at FROM users u LEFT JOIN removed_members r ON r.user_id = u.id WHERE u.id = ?',
            [$id]
        );
    }

    /** @return list<array<string, mixed>> */
    public function removed(): array
    {
        return $this->db->all(
            'SELECT r.*, u.role, b.full_name AS remover FROM removed_members r JOIN users u ON u.id = r.user_id
             LEFT JOIN users b ON b.id = r.removed_by ORDER BY r.removed_at DESC'
        );
    }

    /** @return array<string, int> how much this person has on the site */
    public function counts(int $id): array
    {
        $n = fn (string $sql, int $times = 1): int => (int) $this->db->scalar($sql, array_fill(0, $times, $id));

        return [
            'submissions' => $n('SELECT COUNT(*) FROM submissions WHERE user_id = ?'),
            'views' => $n('SELECT COUNT(*) FROM lesson_views WHERE user_id = ?'),
            'requests' => $n('SELECT COUNT(*) FROM topic_requests WHERE user_id = ?'),
            'messages' => $n('SELECT COUNT(*) FROM messages WHERE user_id = ?'),
            'comments' => $n('SELECT (SELECT COUNT(*) FROM comments WHERE user_id = ?) + (SELECT COUNT(*) FROM community_posts WHERE user_id = ?) + (SELECT COUNT(*) FROM community_replies WHERE user_id = ?)', 3),
            'photos' => $n('SELECT COUNT(*) FROM wall_posts WHERE user_id = ?'),
            'lessons' => $n('SELECT COUNT(*) FROM lessons WHERE created_by = ?'),
            'notes' => $n('SELECT COUNT(*) FROM notes WHERE created_by = ?'),
            'reviews' => $n('SELECT (SELECT COUNT(*) FROM note_reviews WHERE reviewer_id = ?) + (SELECT COUNT(*) FROM lesson_reviews WHERE reviewer_id = ?)', 2),
            'documents' => $n("SELECT COUNT(*) FROM issued_documents WHERE subject_type = 'user' AND subject_id = ?"),
        ];
    }

    /** Closes the account and hides who it was; everything needed to undo it is kept. @param array<string, mixed> $user */
    public function close(array $user, string $reason, int $by): void
    {
        $id = (int) $user['id'];
        $this->db->transaction(function (Database $db) use ($user, $reason, $by, $id): void {
            $student = $db->one('SELECT status, ' . implode(', ', self::GUARDIAN_FIELDS) . ' FROM student_profiles WHERE user_id = ?', [$id]);
            $snapshot = [
                'user' => array_intersect_key($user, array_flip(self::USER_FIELDS)),
                'student' => $student,
                'team' => $db->scalar('SELECT status FROM team_profiles WHERE user_id = ?', [$id]),
                'applications' => array_column($db->all("SELECT id FROM applications WHERE user_id = ? AND status = 'admitted'", [$id]), 'id'),
            ];
            $db->run('INSERT INTO removed_members (user_id, snapshot, reason, removed_by) VALUES (?, ?, ?, ?)', [$id, json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $reason, $by]);
            // The phone number is freed, so the person may apply again one day.
            $db->run(
                "UPDATE users SET full_name = ?, phone = ?, email = NULL, honorific = NULL, bio = NULL, avatar_at = NULL, status = 'removed', password_hash = '!' WHERE id = ?",
                [self::FORMER, 'removed-' . $id, $id]
            );
            if ($student !== null) {
                $db->run("UPDATE student_profiles SET status = 'left', " . implode(', ', array_map(static fn (string $c): string => $c . ' = NULL', self::GUARDIAN_FIELDS)) . ' WHERE user_id = ?', [$id]);
            }
            $db->run("UPDATE team_profiles SET status = 'removed' WHERE user_id = ?", [$id]);
            $db->run("UPDATE applications SET status = 'withdrawn' WHERE user_id = ? AND status = 'admitted'", [$id]);
            $db->run('DELETE FROM account_codes WHERE user_id = ?', [$id]);
            $db->run('DELETE FROM sessions WHERE user_id = ?', [$id]);
            if ((string) $user['email'] !== '') {
                $db->run("DELETE FROM mail_queue WHERE to_email = ? AND status = 'queued'", [$user['email']]);
            }
        });
    }

    public function phoneTaken(string $phone): bool
    {
        return $this->db->scalar('SELECT 1 FROM users WHERE phone = ?', [$phone]) !== null;
    }

    /** @param array<string, mixed> $snapshot */
    public function reopen(int $id, array $snapshot): void
    {
        $this->db->transaction(function (Database $db) use ($id, $snapshot): void {
            $this->put($db, 'users', 'id', $id, array_intersect_key((array) $snapshot['user'], array_flip(self::USER_FIELDS)));
            if (is_array($snapshot['student'] ?? null)) {
                $this->put($db, 'student_profiles', 'user_id', $id, array_intersect_key($snapshot['student'], array_flip(['status', ...self::GUARDIAN_FIELDS])));
            }
            if (is_string($snapshot['team'] ?? null)) {
                $this->put($db, 'team_profiles', 'user_id', $id, ['status' => $snapshot['team']]);
            }
            foreach ((array) ($snapshot['applications'] ?? []) as $app) {
                $db->run("UPDATE applications SET status = 'admitted' WHERE id = ? AND user_id = ? AND status = 'withdrawn'", [(int) $app, $id]);
            }
            $db->run('DELETE FROM removed_members WHERE user_id = ?', [$id]);
        });
    }

    /** @param array<string, mixed> $values column names come from the constants above */
    private function put(Database $db, string $table, string $key, int $id, array $values): void
    {
        if ($values !== []) {
            $db->run('UPDATE ' . $table . ' SET ' . implode(', ', array_map(static fn (string $c): string => $c . ' = ?', array_keys($values))) . ' WHERE ' . $key . ' = ?', [...array_values($values), $id]);
        }
    }

    /** @return list<string> files in storage/ that belong to this person */
    public function files(int $id): array
    {
        $paths = [];
        foreach ([
            'SELECT report_path AS p FROM applications WHERE user_id = ?',
            'SELECT photo_path AS p FROM topic_requests WHERE user_id = ?',
            'SELECT photo_path AS p FROM wall_posts WHERE user_id = ?',
            'SELECT a.file_path AS p FROM submission_answers a JOIN submissions s ON s.id = a.submission_id WHERE s.user_id = ?',
            'SELECT a.annotation_path AS p FROM submission_answers a JOIN submissions s ON s.id = a.submission_id WHERE s.user_id = ?',
            'SELECT file_path AS p FROM answer_attachments WHERE user_id = ?',
            'SELECT d.file_path AS p FROM answer_attachments d JOIN applications a ON a.id = d.application_id WHERE a.user_id = ?',
            'SELECT f.file_path AS p FROM answer_feedback_layers f JOIN answer_attachments d ON d.id = f.attachment_id WHERE d.user_id = ?',
            'SELECT signature_path AS p FROM partner_profiles WHERE user_id = ?',
            'SELECT signature_path AS p FROM note_reviews WHERE reviewer_id = ?',
            'SELECT signature_path AS p FROM lesson_reviews WHERE reviewer_id = ?',
        ] as $sql) {
            foreach ($this->db->all($sql, [$id]) as $r) {
                $paths[] = (string) $r['p'];
            }
        }

        return array_values(array_unique(array_filter($paths)));
    }

    /**
     * Deletes the person and what is only theirs. Things other people rely on stay without a name.
     */
    public function erase(int $id, string $name, string $phone, ?string $email): void
    {
        $this->db->transaction(function (Database $db) use ($id, $name, $phone, $email): void {
            // Another student who asked for the same topic keeps the request going.
            foreach ($db->all('SELECT r.id, (SELECT v.user_id FROM topic_request_votes v WHERE v.request_id = r.id AND v.user_id <> r.user_id ORDER BY v.created_at LIMIT 1) AS heir FROM topic_requests r WHERE r.user_id = ?', [$id]) as $r) {
                if ($r['heir'] !== null) {
                    $db->run("UPDATE topic_requests q JOIN topic_request_votes v ON v.request_id = q.id AND v.user_id = ? SET q.user_id = v.user_id, q.struggle_type = v.struggle_type,
                              q.details = COALESCE(v.details, ''), q.photo_path = NULL WHERE q.id = ?", [$r['heir'], $r['id']]);
                }
            }
            // Their words go. Where others replied, an empty place stays so the replies still make sense.
            $db->run('DELETE c FROM comments c LEFT JOIN comments k ON k.parent_id = c.id AND (k.user_id IS NULL OR k.user_id <> ?) WHERE c.user_id = ? AND k.id IS NULL', [$id, $id]);
            $db->run("UPDATE comments SET body = '', quote = NULL, section = NULL, status = 'removed' WHERE user_id = ?", [$id]);
            $db->run('DELETE p FROM community_posts p LEFT JOIN community_replies k ON k.post_id = p.id AND (k.user_id IS NULL OR k.user_id <> ?) WHERE p.user_id = ? AND k.id IS NULL', [$id, $id]);
            $db->run("UPDATE community_posts SET title = '', body = '', status = 'removed' WHERE user_id = ?", [$id]);
            $db->run('DELETE FROM community_replies WHERE user_id = ?', [$id]);
            $db->run("DELETE FROM conversations WHERE kind = 'direct' AND id IN (SELECT conversation_id FROM (SELECT m.conversation_id FROM conversation_members m WHERE m.user_id = ?) mine)", [$id]);
            $db->run("UPDATE messages SET body = '' WHERE user_id = ?", [$id]);
            $db->run('DELETE FROM moderation_log WHERE author_id = ?', [$id]);
            foreach (['note_reviews', 'lesson_reviews'] as $t) {
                $db->run('UPDATE ' . $t . " SET reviewer_name = 'A partner teacher', signature_path = NULL WHERE reviewer_id = ?", [$id]);
            }
            $db->run("DELETE FROM contact_log WHERE (person_type = 'user' AND person_id = ?) OR (person_type = 'application' AND person_id IN (SELECT id FROM applications WHERE user_id = ?))", [$id, $id]);
            $db->run("DELETE FROM issued_documents WHERE (subject_type = 'user' AND subject_id = ?) OR (subject_type = 'application' AND subject_id IN (SELECT id FROM applications WHERE user_id = ?))", [$id, $id]);
            $db->run('DELETE FROM applications WHERE user_id = ?', [$id]);
            if ((string) $email !== '') {
                $db->run('DELETE FROM mail_queue WHERE to_email = ?', [$email]);
            }
            $db->run('DELETE FROM login_attempts WHERE phone = ?', [$phone]);
            if (mb_strlen($name) > 5) {
                $db->run('UPDATE audit_log SET details = REPLACE(details, ?, ?) WHERE INSTR(details, ?) > 0', [$name, self::FORMER, $name]);
            }
            $db->run('DELETE FROM users WHERE id = ?', [$id]);
        });
    }
}
