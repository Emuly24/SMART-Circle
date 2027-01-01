<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** The tutor's corrections to the English word lists, and the summaries students save. */
final class EnglishRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string, mixed>> newest first */
    public function fixes(?string $topic = null): array
    {
        return $this->db->all('SELECT f.*, u.full_name AS who FROM english_fixes f LEFT JOIN users u ON u.id = f.user_id'
            . ($topic === null ? '' : ' WHERE f.topic = ?') . ' ORDER BY f.updated_at DESC, f.entry_id', $topic === null ? [] : [$topic]);
    }

    /** @param array{hidden: ?int, term: ?string, meaning: ?string, example: ?string, note: ?string} $f */
    public function saveFix(string $topic, int $id, array $f, int $userId): void
    {
        $this->db->run('REPLACE INTO english_fixes (topic, entry_id, hidden, term, meaning, example, note, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$topic, $id, $f['hidden'], $f['term'], $f['meaning'], $f['example'], $f['note'], $userId]);
    }

    public function removeFix(string $topic, int $id): void
    {
        $this->db->run('DELETE FROM english_fixes WHERE topic = ? AND entry_id = ?', [$topic, $id]);
    }

    /** @return array<string, array<string, mixed>> by topic */
    public function progress(int $userId): array
    {
        $rows = [];
        foreach ($this->db->all('SELECT topic, words_read, answered, got_it, partly, updated_at FROM english_progress WHERE user_id = ?', [$userId]) as $r) {
            $rows[(string) $r['topic']] = $r;
        }

        return $rows;
    }

    /** Totals only grow: the same summary sent twice, or an older one from another device, changes nothing. */
    public function saveProgress(int $userId, string $topic, int $read, int $answered, int $gotIt, int $partly): void
    {
        $this->db->run('INSERT INTO english_progress (user_id, topic, words_read, answered, got_it, partly) VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE words_read = GREATEST(words_read, VALUES(words_read)),
                got_it = IF(VALUES(answered) > answered, VALUES(got_it), got_it), partly = IF(VALUES(answered) > answered, VALUES(partly), partly),
                answered = GREATEST(answered, VALUES(answered))', [$userId, $topic, $read, $answered, $gotIt, $partly]);
    }
}
