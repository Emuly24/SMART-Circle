<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Alumni Bridge: where each alumnus is with their own applications, guidance, story cards, and questions with answers. */
final class AlumniBridgeRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /* ---------- People ---------- */

    /** @return array<string, mixed>|null */
    public function person(int $userId): ?array
    {
        return $this->db->one(self::PEOPLE . ' AND a.user_id = ?', [$userId]);
    }

    /** @return list<array<string, mixed>> those who asked to be marked as settled first */
    public function people(): array
    {
        return $this->db->all(self::PEOPLE . " AND u.is_practice = 0 ORDER BY (a.stage <> 'settled' AND a.settled_asked_at IS NOT NULL) DESC, a.stage = 'settled', a.left_year DESC, u.full_name");
    }

    private const PEOPLE = "SELECT a.*, u.full_name, u.phone, u.avatar_at, s.name AS school_name, v.full_name AS verifier,
            (SELECT COUNT(*) FROM alumni_application_steps x WHERE x.user_id = a.user_id AND x.status = 'done') AS steps_done
         FROM alumni_profiles a JOIN users u ON u.id = a.user_id AND u.role = 'alumni' AND u.status = 'active'
         LEFT JOIN student_profiles sp ON sp.user_id = a.user_id LEFT JOIN schools s ON s.id = sp.school_id LEFT JOIN users v ON v.id = a.verified_by WHERE 1 = 1";

    public function setStage(int $userId, string $stage): void
    {
        $this->db->run('UPDATE alumni_profiles SET stage = ? WHERE user_id = ?', [$stage, $userId]);
    }

    public function askSettled(int $userId): void
    {
        $this->db->run('UPDATE alumni_profiles SET settled_asked_at = NOW() WHERE user_id = ?', [$userId]);
    }

    /** @param array{stage: string, next_step: ?string, settled_in_at: ?string, verified_by: ?int, muted: bool} $d */
    public function savePerson(int $userId, array $d): void
    {
        $this->db->run(
            'UPDATE alumni_profiles SET stage = ?, next_step = ?, settled_in_at = ?, verified_by = ?, settled_asked_at = IF(?, NULL, settled_asked_at),
                    muted_at = IF(?, COALESCE(muted_at, NOW()), NULL) WHERE user_id = ?',
            [$d['stage'], $d['next_step'], $d['settled_in_at'], $d['verified_by'], $d['settled_in_at'] !== null ? 1 : 0, $d['muted'] ? 1 : 0, $userId]
        );
    }

    /** @return array<string, array<string, mixed>> step key => row */
    public function steps(int $userId): array
    {
        return array_column($this->db->all('SELECT * FROM alumni_application_steps WHERE user_id = ?', [$userId]), null, 'step_key');
    }

    public function saveStep(int $userId, string $key, string $status, ?string $notes, ?string $helpedBy, int $by): void
    {
        $this->db->run(
            'INSERT INTO alumni_application_steps (user_id, step_key, status, notes, helped_by, updated_by) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), notes = VALUES(notes), helped_by = VALUES(helped_by), updated_by = VALUES(updated_by)',
            [$userId, $key, $status, $notes, $helpedBy, $by]
        );
    }

    /* ---------- Guidance ---------- */

    private const GUIDES = "SELECT g.*, u.full_name AS author, u.role AS author_role, v.full_name AS verifier, v.role AS verifier_role
         FROM alumni_guidance_posts g LEFT JOIN users u ON u.id = g.author_id LEFT JOIN users v ON v.id = g.verified_by";

    /** @return array<string, mixed>|null */
    public function guide(int $id): ?array
    {
        return $this->db->one(self::GUIDES . ' WHERE g.id = ?', [$id]);
    }

    /** @param 'members'|'public'|'all' $for @return list<array<string, mixed>> pinned first */
    public function guides(string $for): array
    {
        $where = ['members' => " WHERE g.status = 'published'", 'public' => " WHERE g.status = 'published' AND g.is_public = 1", 'all' => ''][$for];

        return $this->db->all(self::GUIDES . $where . ' ORDER BY g.pinned DESC, g.published_at DESC, g.id LIMIT 200');
    }

    /** @param array{topic: string, title: string, body: string, link: ?string} $d */
    public function addGuide(array $d, int $authorId): int
    {
        return $this->db->insert('INSERT INTO alumni_guidance_posts (author_id, topic, title, body, link) VALUES (?, ?, ?, ?, ?)', [$authorId, $d['topic'], $d['title'], $d['body'], $d['link']]);
    }

    /** @param array{topic: string, title: string, body: string, link: ?string} $d */
    public function editGuide(int $id, array $d): void
    {
        $this->db->run('UPDATE alumni_guidance_posts SET topic = ?, title = ?, body = ?, link = ? WHERE id = ?', [$d['topic'], $d['title'], $d['body'], $d['link'], $id]);
    }

    public function publishGuide(int $id, int $by): void
    {
        $this->db->run("UPDATE alumni_guidance_posts SET status = 'published', verified_by = ?, verified_at = NOW(), published_at = COALESCE(published_at, NOW()) WHERE id = ?", [$by, $id]);
    }

    public function hideGuide(int $id): void
    {
        $this->db->run("UPDATE alumni_guidance_posts SET status = 'hidden', pinned = 0, is_public = 0 WHERE id = ?", [$id]);
    }

    public function pinGuide(int $id, bool $on): void
    {
        $this->db->run('UPDATE alumni_guidance_posts SET pinned = ? WHERE id = ?', [$on ? 1 : 0, $id]);
    }

    public function showGuideToAll(int $id, bool $on): void
    {
        $this->db->run('UPDATE alumni_guidance_posts SET is_public = ? WHERE id = ?', [$on ? 1 : 0, $id]);
    }

    /* ---------- Story cards ---------- */

    private const STORIES = "SELECT c.*, u.full_name, u.avatar_at, a.institution, a.programme, a.settled_in_at, a.left_year FROM alumni_story_cards c
         JOIN users u ON u.id = c.user_id AND u.status = 'active' JOIN alumni_profiles a ON a.user_id = c.user_id";

    /** @return array<string, mixed>|null */
    public function story(int $id): ?array
    {
        return $this->db->one(self::STORIES . ' WHERE c.id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function storyOf(int $userId): ?array
    {
        return $this->db->one('SELECT * FROM alumni_story_cards WHERE user_id = ?', [$userId]);
    }

    /** @param 'members'|'public'|'all' $for @return list<array<string, mixed>> featured first */
    public function stories(string $for): array
    {
        $where = ['members' => " WHERE c.status = 'approved'", 'public' => " WHERE c.status = 'approved' AND c.on_public = 1", 'all' => ''][$for];

        return $this->db->all(self::STORIES . $where . " ORDER BY c.status = 'pending' DESC, c.featured DESC, c.id DESC LIMIT 100");
    }

    /** A changed story waits for the tutor again. @param array<string, mixed> $d */
    public function saveStory(int $userId, array $d): void
    {
        $this->db->run(
            "INSERT INTO alumni_story_cards (user_id, headline, started, helped, now_text, on_public, show_photo) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE headline = VALUES(headline), started = VALUES(started), helped = VALUES(helped), now_text = VALUES(now_text),
             on_public = VALUES(on_public), show_photo = VALUES(show_photo), status = 'pending', featured = 0, approved_by = NULL",
            [$userId, $d['headline'], $d['started'], $d['helped'], $d['now_text'], $d['on_public'], $d['show_photo']]
        );
    }

    public function setStory(int $id, string $status, bool $featured, ?int $by): void
    {
        $this->db->run('UPDATE alumni_story_cards SET status = ?, featured = ?, approved_by = COALESCE(?, approved_by) WHERE id = ?', [$status, $featured ? 1 : 0, $by, $id]);
    }

    public function removeStory(int $userId): void
    {
        $this->db->run('DELETE FROM alumni_story_cards WHERE user_id = ?', [$userId]);
    }

    /* ---------- Questions and answers ---------- */

    private const QUESTIONS = 'SELECT q.*, u.full_name, (SELECT COUNT(*) FROM alumni_help_answers x WHERE x.request_id = q.id AND x.status = \'visible\') AS answers
         FROM alumni_help_requests q LEFT JOIN users u ON u.id = q.user_id';

    /** @return list<array<string, mixed>> those without an answer first */
    public function questions(?string $fromRole, bool $hidden): array
    {
        $w = array_merge($fromRole === null ? [] : ['q.from_role = ?'], $hidden ? [] : ["q.status <> 'hidden'"]);

        return $this->db->all(self::QUESTIONS . ($w === [] ? '' : ' WHERE ' . implode(' AND ', $w)) . " ORDER BY q.status = 'open' DESC, q.id DESC LIMIT 200", $fromRole === null ? [] : [$fromRole]);
    }

    /** @return array<string, mixed>|null */
    public function question(int $id): ?array
    {
        return $this->db->one(self::QUESTIONS . ' WHERE q.id = ?', [$id]);
    }

    public function ask(int $userId, string $role, ?int $form, string $topic, string $question): int
    {
        return $this->db->insert('INSERT INTO alumni_help_requests (user_id, from_role, form, topic, question) VALUES (?, ?, ?, ?, ?)', [$userId, $role, $form, $topic, $question]);
    }

    public function askedToday(int $userId): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM alumni_help_requests WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 DAY', [$userId]);
    }

    public function setQuestion(int $id, string $status): void
    {
        $this->db->run('UPDATE alumni_help_requests SET status = ? WHERE id = ?', [$status, $id]);
    }

    /** @return list<array<string, mixed>> pinned first */
    public function answers(int $requestId, bool $hidden): array
    {
        return $this->db->all(
            "SELECT x.*, u.full_name, u.role, a.stage, a.settled_in_at, v.full_name AS verifier, g.title AS guide_title, g.status AS guide_status
             FROM alumni_help_answers x LEFT JOIN users u ON u.id = x.user_id LEFT JOIN alumni_profiles a ON a.user_id = x.user_id
             LEFT JOIN users v ON v.id = x.verified_by LEFT JOIN alumni_guidance_posts g ON g.id = x.guide_id
             WHERE x.request_id = ?" . ($hidden ? '' : " AND x.status = 'visible'") . ' ORDER BY x.pinned DESC, x.id',
            [$requestId]
        );
    }

    /** @return array<string, mixed>|null */
    public function answer(int $id): ?array
    {
        return $this->db->one('SELECT * FROM alumni_help_answers WHERE id = ?', [$id]);
    }

    public function addAnswer(int $requestId, int $userId, ?string $body, ?int $guideId, ?int $verifiedBy): void
    {
        $this->db->run('INSERT INTO alumni_help_answers (request_id, user_id, body, guide_id, verified_by) VALUES (?, ?, ?, ?, ?)', [$requestId, $userId, $body, $guideId, $verifiedBy]);
        $this->db->run("UPDATE alumni_help_requests SET status = 'answered' WHERE id = ? AND status = 'open'", [$requestId]);
    }

    public function answeredToday(int $userId): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM alumni_help_answers WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 DAY', [$userId]);
    }

    public function setAnswer(int $id, string $status, bool $pinned, ?int $verifiedBy): void
    {
        $this->db->run('UPDATE alumni_help_answers SET status = ?, pinned = ?, verified_by = ? WHERE id = ?', [$status, $pinned ? 1 : 0, $verifiedBy, $id]);
    }

    /** Opens a question again when its last visible answer went away. */
    public function recount(int $requestId): void
    {
        $this->db->run("UPDATE alumni_help_requests SET status = IF(EXISTS(SELECT 1 FROM alumni_help_answers x WHERE x.request_id = ? AND x.status = 'visible'), 'answered', 'open') WHERE id = ? AND status <> 'hidden'", [$requestId, $requestId]);
    }

    /** @return list<int> alumni who may answer students now */
    public function helpers(): array
    {
        return array_map('intval', array_column($this->db->all("SELECT a.user_id FROM alumni_profiles a JOIN users u ON u.id = a.user_id AND u.role = 'alumni' AND u.status = 'active' WHERE a.stage = 'settled' AND a.muted_at IS NULL AND u.is_practice = 0"), 'user_id'));
    }
}
