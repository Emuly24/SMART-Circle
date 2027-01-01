<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Drawings and photos added to answers, questions and the entry quiz, with the tutor's layer over them. */
final class DrawingRepository
{
    private const COLUMNS = 'd.id, d.user_id, d.application_id, d.entry_question_id, d.submission_id, d.question_id, d.comment_id, d.kind, d.stage, d.file_path, d.mime,
        d.width, d.height, d.strokes IS NOT NULL AS has_strokes, d.created_at, f.file_path AS marks_path, f.updated_at AS marks_at, f.strokes IS NOT NULL AS marks_strokes';
    private const FROM = ' FROM answer_attachments d LEFT JOIN answer_feedback_layers f ON f.attachment_id = d.id ';

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one('SELECT ' . self::COLUMNS . self::FROM . 'WHERE d.id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function byKey(string $key): ?array
    {
        return $this->db->one('SELECT ' . self::COLUMNS . self::FROM . 'WHERE d.client_key = ?', [$key]);
    }

    public function strokes(int $id): ?string
    {
        $v = $this->db->scalar('SELECT strokes FROM answer_attachments WHERE id = ?', [$id]);

        return $v === null ? null : (string) $v;
    }

    public function markStrokes(int $id): ?string
    {
        $v = $this->db->scalar('SELECT strokes FROM answer_feedback_layers WHERE attachment_id = ?', [$id]);

        return $v === null ? null : (string) $v;
    }

    /**
     * @param array<string, int> $where columns from this class's callers, never from a request
     * @return list<array<string, mixed>> oldest first
     */
    public function where(array $where): array
    {
        return $this->db->all('SELECT ' . self::COLUMNS . self::FROM . 'WHERE ' . implode(' AND ', array_map(static fn (string $c): string => 'd.' . $c . ' = ?', array_keys($where))) . ' ORDER BY d.id', array_values($where));
    }

    /** @param non-empty-list<string> $paths @return list<string> those a drawing or a layer of marks still uses */
    public function usedPaths(array $paths): array
    {
        $in = implode(',', array_fill(0, count($paths), '?'));

        return array_map('strval', array_column($this->db->all(
            "SELECT file_path FROM answer_attachments WHERE file_path IN ($in) UNION SELECT file_path FROM answer_feedback_layers WHERE file_path IN ($in)",
            [...$paths, ...$paths]
        ), 'file_path'));
    }

    /** @param list<int> $ids @return list<array<string, mixed>> */
    public function forComments(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->db->all('SELECT ' . self::COLUMNS . self::FROM . 'WHERE d.comment_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY d.id', $ids);
    }

    /** @param array<string, mixed> $d */
    public function add(array $d): int
    {
        $columns = ['user_id', 'application_id', 'entry_question_id', 'submission_id', 'question_id', 'comment_id', 'kind', 'stage', 'file_path', 'mime', 'width', 'height', 'bytes', 'strokes', 'client_key'];

        return $this->db->insert(
            'INSERT INTO answer_attachments (' . implode(', ', $columns) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')',
            array_map(static fn (string $c): mixed => $d[$c] ?? null, $columns)
        );
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM answer_attachments WHERE id = ?', [$id]);
    }

    public function saveMarks(int $id, int $tutorId, string $path, int $bytes, ?string $strokes): void
    {
        $this->db->run(
            'INSERT INTO answer_feedback_layers (attachment_id, tutor_id, file_path, bytes, strokes) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE tutor_id = VALUES(tutor_id), file_path = VALUES(file_path), bytes = VALUES(bytes), strokes = VALUES(strokes), updated_at = NOW()',
            [$id, $tutorId, $path, $bytes, $strokes]
        );
    }

    public function deleteMarks(int $id): void
    {
        $this->db->run('DELETE FROM answer_feedback_layers WHERE attachment_id = ?', [$id]);
    }

    /** The subject of the answer or question a drawing belongs to (which team tutors may see it). */
    public function subject(int $id): string
    {
        return (string) $this->db->scalar(
            "SELECT COALESCE(a.subject, l.subject, n.subject, '') FROM answer_attachments d
             LEFT JOIN submissions s ON s.id = d.submission_id LEFT JOIN assessments a ON a.id = s.assessment_id
             LEFT JOIN comments c ON c.id = d.comment_id LEFT JOIN lessons l ON c.target_type = 'lesson' AND l.id = c.target_id
             LEFT JOIN notes n ON c.target_type = 'note' AND n.id = c.target_id WHERE d.id = ?",
            [$id]
        );
    }

    /** @return array<string, mixed>|null the comment a drawing hangs on */
    public function comment(int $id): ?array
    {
        return $this->db->one('SELECT id, target_type, target_id, status FROM comments WHERE id = ?', [$id]);
    }

    /** @return bool does this question of their entry quiz have room for working? */
    public function quizAllows(int $applicationId, int $questionId): bool
    {
        return $this->db->scalar(
            'SELECT 1 FROM entry_quiz_answers a JOIN entry_quiz_questions q ON q.id = a.question_id WHERE a.application_id = ? AND a.question_id = ? AND q.allow_drawing = 1',
            [$applicationId, $questionId]
        ) !== null;
    }
}
