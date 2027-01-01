<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** What the lesson player needs besides the file: chapters, captions, who speaks, and where each student stopped. */
final class WatchRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array{t: int, title: string, note: ?int, block: ?int}> */
    public function chapters(int $lessonId): array
    {
        return array_map(static fn (array $r): array => [
            't' => (int) $r['at_ms'], 'title' => (string) $r['title'],
            'note' => $r['note_id'] === null ? null : (int) $r['note_id'], 'block' => $r['note_block_id'] === null ? null : (int) $r['note_block_id'],
        ], $this->db->all('SELECT * FROM lesson_chapters WHERE lesson_id = ? ORDER BY at_ms', [$lessonId]));
    }

    /** @param list<array{t: int, title: string, note: ?int, block: ?int}> $chapters */
    public function setChapters(int $lessonId, array $chapters): void
    {
        $this->db->transaction(function (Database $db) use ($lessonId, $chapters): void {
            $db->run('DELETE FROM lesson_chapters WHERE lesson_id = ?', [$lessonId]);
            foreach ($chapters as $c) {
                // The notes may have been deleted since the recording: the chapter stays, without its link.
                $db->run(
                    'INSERT INTO lesson_chapters (lesson_id, at_ms, title, note_id, note_block_id)
                     VALUES (?, ?, ?, (SELECT id FROM notes WHERE id = ?), (SELECT id FROM note_blocks WHERE id = ? AND note_id = ?))',
                    [$lessonId, $c['t'], $c['title'], $c['note'], $c['block'], $c['note']]
                );
            }
        });
    }

    /** @return list<array<string, mixed>> chapters of published lessons that show a part of these notes */
    public function chaptersOfNote(int $noteId): array
    {
        return $this->db->all(
            "SELECT c.note_block_id, c.at_ms, l.id AS lesson_id, l.title, l.topic_id
             FROM lesson_chapters c JOIN lessons l ON l.id = c.lesson_id AND l.status = 'published'
             WHERE c.note_id = ? AND c.note_block_id IS NOT NULL ORDER BY l.published_at, c.at_ms",
            [$noteId]
        );
    }

    public function captions(int $lessonId): ?string
    {
        $json = $this->db->scalar('SELECT captions FROM lessons WHERE id = ?', [$lessonId]);

        return is_string($json) ? $json : null;
    }

    public function setCaptions(int $lessonId, ?string $json): void
    {
        $this->db->run('UPDATE lessons SET captions = ? WHERE id = ?', [$json, $lessonId]);
    }

    /** @return array<string, mixed>|null the person who recorded the lesson */
    public function speaker(int $lessonId): ?array
    {
        return $this->db->one('SELECT u.id, u.full_name, u.role, u.avatar_at FROM lessons l JOIN users u ON u.id = l.created_by WHERE l.id = ?', [$lessonId]);
    }

    /** @return array{position_ms: int, watched_ms: int, completed_at: ?string}|null */
    public function progress(int $userId, int $lessonId): ?array
    {
        return $this->db->one('SELECT position_ms, watched_ms, completed_at FROM lesson_views WHERE user_id = ? AND lesson_id = ?', [$userId, $lessonId]);
    }

    /** The furthest point never moves back, and a completed lesson stays completed. */
    public function saveProgress(int $userId, int $lessonId, int $position, int $furthest, bool $completed): void
    {
        $this->db->run(
            'UPDATE lesson_views SET position_ms = ?, watched_ms = GREATEST(watched_ms, ?), last_watched_at = NOW(),
                    completed_at = CASE WHEN ? = 1 THEN COALESCE(completed_at, NOW()) ELSE completed_at END
             WHERE user_id = ? AND lesson_id = ?',
            [$position, $furthest, $completed ? 1 : 0, $userId, $lessonId]
        );
    }
}
