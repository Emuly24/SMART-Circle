<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** What the greeting on a dashboard needs: a person's language, the last greetings, and what a student left open. */
final class GreetingRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function state(int $userId): ?array
    {
        return $this->db->one('SELECT * FROM greeting_state WHERE user_id = ?', [$userId]);
    }

    public function show(int $userId, string $slot, string $hello, string $recent): void
    {
        $this->db->run('INSERT INTO greeting_state (user_id, slot, hello, recent) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE slot = VALUES(slot), hello = VALUES(hello), recent = VALUES(recent)',
            [$userId, $slot, $hello, $recent]);
    }

    /** A new language counts from the next page: the slot is emptied so a new greeting is chosen. */
    public function setLanguage(int $userId, string $language): void
    {
        $this->db->run("INSERT INTO greeting_state (user_id, language) VALUES (?, ?) ON DUPLICATE KEY UPDATE language = VALUES(language), slot = ''", [$userId, $language]);
    }

    /** @return array<string, mixed>|null the test of the student's newest open re-check */
    public function openRecheck(int $userId): ?array
    {
        return $this->db->one("SELECT a.id, a.title FROM recheck_requests r JOIN submissions s ON s.id = r.submission_id JOIN assessments a ON a.id = s.assessment_id
             WHERE r.user_id = ? AND r.status = 'open' ORDER BY r.id DESC LIMIT 1", [$userId]);
    }

    /** @return list<array<string, mixed>> published lessons begun in the last two weeks and not finished, newest first */
    public function begun(int $userId): array
    {
        return $this->db->all("SELECT l.id, l.title, l.topic_id FROM lesson_views v JOIN lessons l ON l.id = v.lesson_id AND l.status = 'published'
             WHERE v.user_id = ? AND v.completed_at IS NULL AND v.position_ms > 15000 AND v.last_watched_at > NOW() - INTERVAL 14 DAY ORDER BY v.last_watched_at DESC LIMIT 5", [$userId]);
    }
}
