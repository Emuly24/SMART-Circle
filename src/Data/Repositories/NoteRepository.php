<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Notes and slides, and their blocks (text, image, checkpoint). */
final class NoteRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @param array<string, mixed> $n */
    public function create(array $n, int $createdBy): int
    {
        return $this->db->insert(
            'INSERT INTO notes (kind, title, form, subject, topic_id, summary, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$n['kind'], $n['title'], $n['form'], $n['subject'], $n['topic_id'], $n['summary'], $createdBy]
        );
    }

    /** @param array<string, mixed> $n */
    public function update(int $id, array $n): void
    {
        $this->db->run(
            'UPDATE notes SET kind = ?, title = ?, form = ?, subject = ?, topic_id = ?, summary = ? WHERE id = ?',
            [$n['kind'], $n['title'], $n['form'], $n['subject'], $n['topic_id'], $n['summary'], $id]
        );
    }

    public function setSummary(int $id, ?string $summary): void
    {
        $this->db->run('UPDATE notes SET summary = ? WHERE id = ?', [$summary, $id]);
    }

    public function setKind(int $id, string $kind): void
    {
        $this->db->run('UPDATE notes SET kind = ? WHERE id = ?', [$kind, $id]);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one(
            'SELECT n.*, t.title AS topic_title FROM notes n JOIN topics t ON t.id = n.topic_id WHERE n.id = ?',
            [$id]
        );
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->all(
            "SELECT n.*, t.title AS topic_title,
                    (SELECT COUNT(*) FROM note_blocks b WHERE b.note_id = n.id) AS blocks,
                    (SELECT COUNT(*) FROM note_blocks b WHERE b.note_id = n.id AND b.type = 'checkpoint') AS checkpoints
             FROM notes n JOIN topics t ON t.id = n.topic_id ORDER BY n.updated_at DESC, n.id DESC"
        );
    }

    /** @return list<array<string, mixed>> */
    public function publishedForForm(int $form): array
    {
        return $this->db->all(
            "SELECT n.*, t.title AS topic_title,
                    (SELECT COUNT(*) FROM note_blocks b WHERE b.note_id = n.id AND b.type = 'checkpoint') AS checkpoints
             FROM notes n JOIN topics t ON t.id = n.topic_id
             WHERE n.status = 'published' AND n.form = ? ORDER BY n.subject, t.sort_order, n.title",
            [$form]
        );
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->run("UPDATE notes SET status = ?, published_at = IF(? = 'published', COALESCE(published_at, NOW()), published_at) WHERE id = ?", [$status, $status, $id]);
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM notes WHERE id = ?', [$id]);
    }

    /** Ready-made sets that were added. @return array<string, int> file => note id (nothing until the database is updated) */
    public function readyKeys(): array
    {
        try {
            return array_map('intval', array_column($this->db->all('SELECT id, ready_key FROM notes WHERE ready_key IS NOT NULL'), 'id', 'ready_key'));
        } catch (\PDOException $e) {
            return $e->getCode() === '42S22' ? [] : throw $e;
        }
    }

    /** @return array<int, string>|null note id => version of the file, where it is known; null until the database is updated */
    public function readyVersions(): ?array
    {
        try {
            return array_map('strval', array_column($this->db->all('SELECT id, ready_version FROM notes WHERE ready_version IS NOT NULL'), 'ready_version', 'id'));
        } catch (\PDOException $e) {
            return $e->getCode() === '42S22' ? null : throw $e;
        }
    }

    public function setReadyKey(int $id, string $key, string $version): void
    {
        $this->db->run('UPDATE notes SET ready_key = ? WHERE id = ?', [$key, $id]);
        try {
            $this->db->run('UPDATE notes SET ready_version = ? WHERE id = ?', [$version, $id]);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '42S22') {
                throw $e;
            }
        }
    }

    /** Gives all parts of one set of notes, with their exercises, to another. */
    public function moveBlocks(int $from, int $to): void
    {
        $this->db->transaction(function (Database $db) use ($from, $to): void {
            $db->run('UPDATE note_blocks SET note_id = ? WHERE note_id = ?', [$to, $from]);
            $db->run('UPDATE assessments SET note_id = ? WHERE note_id = ?', [$to, $from]);
        });
    }

    /** @return array<int, int> note id => exercises this student has handed in */
    public function exercisesDone(int $userId): array
    {
        return array_map('intval', array_column($this->db->all(
            "SELECT b.note_id, COUNT(*) AS done FROM note_blocks b JOIN submissions s ON s.assessment_id = b.assessment_id
             WHERE b.type = 'checkpoint' AND s.user_id = ? AND s.status <> 'in_progress' GROUP BY b.note_id",
            [$userId]
        ), 'done', 'note_id'));
    }

    /* ---------- Blocks ---------- */

    /** @return list<array<string, mixed>> in reading order */
    public function blocks(int $noteId): array
    {
        return $this->db->all('SELECT * FROM note_blocks WHERE note_id = ? ORDER BY sort_order, id', [$noteId]);
    }

    /** Texts and pictures of all notes, in reading order. @return list<array<string, mixed>> */
    public function readableBlocks(): array
    {
        return $this->db->all("SELECT id, note_id, type, body FROM note_blocks WHERE type IN ('text', 'image') ORDER BY note_id, sort_order, id");
    }

    /**
     * Text blocks that hold every one of the words (letters and digits only), by the beginning of a word.
     * @param list<string> $words
     * @return list<int> block ids
     */
    public function searchBlocks(array $words, bool $indexed, int $limit = 200): array
    {
        $words = array_slice(array_values(array_filter($words, static fn (string $w): bool => preg_match('/^[\p{L}\p{N}]{2,40}$/u', $w) === 1)), 0, 6);
        if ($words === []) {
            return [];
        }
        $limit = max(1, min(500, $limit));
        // The index leaves out words of one or two letters, so those search the slow way.
        if ($indexed && min(array_map('mb_strlen', $words)) >= 3) {
            try {
                return $this->ids("SELECT id FROM note_blocks WHERE type IN ('text', 'image') AND MATCH (body) AGAINST (? IN BOOLEAN MODE) LIMIT $limit",
                    [implode(' ', array_map(static fn (string $w): string => '+' . $w . '*', $words))]);
            } catch (\PDOException $e) {
                if (!$this->makeIndex($e)) {
                    throw $e;
                }

                return $this->searchBlocks($words, true, $limit);
            }
        }

        return $this->ids("SELECT id FROM note_blocks WHERE type IN ('text', 'image')" . str_repeat(' AND body LIKE ?', count($words)) . " ORDER BY id DESC LIMIT $limit",
            array_map(static fn (string $w): string => '%' . $w . '%', $words));
    }

    /** The first search after switching full_text_search on makes the index. 1191 = there is none. */
    private function makeIndex(\PDOException $e): bool
    {
        if (($e->errorInfo[1] ?? 0) !== 1191) {
            return false;
        }
        $this->db->run('ALTER TABLE note_blocks ADD FULLTEXT KEY ft_note_blocks_body (body)');

        return true;
    }

    /** @param list<string> $values @return list<int> */
    private function ids(string $sql, array $values): array
    {
        return array_map('intval', array_column($this->db->all($sql, $values), 'id'));
    }

    /** @return array<string, mixed>|null */
    public function block(int $id): ?array
    {
        return $this->db->one('SELECT * FROM note_blocks WHERE id = ?', [$id]);
    }

    public function addBlock(int $noteId, string $type, ?string $body, ?string $imagePath = null, ?int $assessmentId = null, bool $isFinal = false, string $align = 'center'): int
    {
        $next = (int) $this->db->scalar('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM note_blocks WHERE note_id = ?', [$noteId]);

        return $this->db->insert(
            'INSERT INTO note_blocks (note_id, sort_order, type, body, image_path, align, assessment_id, is_final) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$noteId, $next, $type, $body, $imagePath, $align, $assessmentId, $isFinal ? 1 : 0]
        );
    }

    public function setAlign(int $blockId, string $align): void
    {
        $this->db->run('UPDATE note_blocks SET align = ? WHERE id = ?', [$align, $blockId]);
    }

    /** What a picture shows, in words (nothing happens until the database has the column). */
    public function setAlt(int $blockId, ?string $alt): void
    {
        try {
            $this->db->run('UPDATE note_blocks SET alt = ? WHERE id = ?', [$alt, $blockId]);
        } catch (\PDOException $e) {
            if ($alt !== null && $e->getCode() !== '42S22') {
                throw $e;
            }
        }
    }

    public function updateBody(int $id, ?string $body): void
    {
        $this->db->run('UPDATE note_blocks SET body = ? WHERE id = ?', [$body, $id]);
    }

    public function deleteBlock(int $id): void
    {
        $this->db->run('DELETE FROM note_blocks WHERE id = ?', [$id]);
    }

    public function moveBlock(int $noteId, int $blockId, int $direction): void
    {
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $this->blocks($noteId));
        $i = array_search($blockId, $ids, true);
        $j = $i === false ? false : $i + $direction;
        if ($i === false || $j < 0 || $j >= count($ids)) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        $this->setOrder($ids);
    }

    /** @param list<int> $ids every block of one note, in order */
    public function setOrder(array $ids): void
    {
        $this->db->transaction(function (Database $db) use ($ids): void {
            foreach ($ids as $k => $id) {
                $db->run('UPDATE note_blocks SET sort_order = ? WHERE id = ?', [($k + 1) * 10, $id]);
            }
        });
    }
}
