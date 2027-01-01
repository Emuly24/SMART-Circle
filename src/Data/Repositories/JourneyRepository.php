<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** One student's own road: where it began, the work that was marked, and what they have done since. */
final class JourneyRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null when they joined and what they wrote when they applied */
    public function start(int $userId): ?array
    {
        return $this->db->one(
            'SELECT p.form, p.track, p.application_id, p.created_at AS joined_at, a.created_at AS applied_at, a.motivation, a.struggling_topics, a.quiz_finished_at
             FROM student_profiles p LEFT JOIN applications a ON a.id = p.application_id WHERE p.user_id = ?',
            [$userId]
        );
    }

    /** @return list<array<string, mixed>> every marked piece of work, oldest first; the caller leaves out marks not released yet */
    public function marked(int $userId): array
    {
        return $this->db->all(
            "SELECT s.assessment_id, s.score, s.max_score, s.submitted_at, a.title, a.kind, a.subject, a.results_at, a.note_id, n.title AS note_title
             FROM submissions s JOIN assessments a ON a.id = s.assessment_id LEFT JOIN notes n ON n.id = a.note_id
             WHERE s.user_id = ? AND s.status = 'marked' AND s.max_score > 0 ORDER BY s.submitted_at, s.id",
            [$userId]
        );
    }

    /** @param bool $corrections whether that table is there yet @return array<string, int> */
    public function counts(int $userId, bool $corrections): array
    {
        $n = fn (string $sql): int => (int) $this->db->scalar($sql, [$userId]);

        return [
            'lessons' => $n('SELECT COUNT(*) FROM lesson_views WHERE user_id = ?'),
            'questions' => $n("SELECT COUNT(*) FROM comments WHERE user_id = ? AND parent_id IS NULL AND status = 'visible' AND target_type IN ('lesson', 'note')"),
            'work' => $n("SELECT COUNT(*) FROM submissions WHERE user_id = ? AND status <> 'in_progress'"),
            'practice' => $n('SELECT COUNT(*) FROM quick5_attempts WHERE user_id = ?')
                + $n('SELECT COALESCE(SUM(answered), 0) FROM practice_progress WHERE user_id = ?')
                + $n('SELECT COALESCE(SUM(answered), 0) FROM english_progress WHERE user_id = ?'),
            'writing' => $n('SELECT COUNT(*) FROM writing_pieces WHERE user_id = ?'),
            'helped' => $n("SELECT COUNT(*) FROM comments WHERE user_id = ? AND parent_id IS NOT NULL AND status = 'visible' AND is_approved_answer = 1"),
            'corrected' => !$corrections ? 0 : $n("SELECT COUNT(*) FROM content_corrections WHERE user_id = ? AND status = 'fixed'"),
        ];
    }

    /** @param bool $corrections whether that table is there yet @return array<string, string|null> code => when it first happened */
    public function firsts(int $userId, bool $corrections): array
    {
        return (array) $this->db->one(
            "SELECT (SELECT MIN(created_at) FROM comments WHERE user_id = ? AND parent_id IS NULL AND status = 'visible' AND target_type IN ('lesson', 'note')) AS question,
                    (SELECT MIN(submitted_at) FROM submissions WHERE user_id = ? AND status <> 'in_progress') AS work,
                    (SELECT MIN(submitted_at) FROM writing_pieces WHERE user_id = ?) AS writing"
            . ($corrections ? ", (SELECT MIN(replied_at) FROM content_corrections WHERE user_id = ? AND status = 'fixed') AS corrected" : ''),
            array_fill(0, $corrections ? 4 : 3, $userId)
        );
    }
}
