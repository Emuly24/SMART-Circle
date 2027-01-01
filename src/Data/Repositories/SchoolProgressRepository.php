<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** How a school's students are doing, as numbers only: no names, no single answers, nothing that stays on a device. */
final class SchoolProgressRepository
{
    private const STUDENTS = "JOIN student_profiles sp ON sp.user_id = x.user_id AND sp.school_id = ? AND sp.status = 'active'";

    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array{form: int|string, track: string, n: int|string}> */
    public function students(int $schoolId): array
    {
        return $this->db->all(
            "SELECT sp.form, sp.track, COUNT(*) AS n FROM student_profiles sp JOIN users u ON u.id = sp.user_id AND u.status = 'active'
             WHERE sp.school_id = ? AND sp.status = 'active' GROUP BY sp.form, sp.track",
            [$schoolId]
        );
    }

    /** @return list<array<string, mixed>> form, subject, students, lessons */
    public function watched(int $schoolId): array
    {
        return $this->db->all(
            'SELECT l.form, l.subject, COUNT(DISTINCT x.user_id) AS students, COUNT(DISTINCT x.lesson_id) AS lessons
             FROM lesson_views x ' . self::STUDENTS . ' JOIN lessons l ON l.id = x.lesson_id WHERE l.subject IS NOT NULL GROUP BY l.form, l.subject',
            [$schoolId]
        );
    }

    /** @return list<array<string, mixed>> practice that students chose to save: form, subject, students, answered, got_it, partly */
    public function practice(int $schoolId): array
    {
        return $this->db->all(
            'SELECT t.form, t.subject, COUNT(DISTINCT x.user_id) AS students, SUM(x.answered) AS answered, SUM(x.got_it) AS got_it, SUM(x.partly) AS partly
             FROM practice_progress x ' . self::STUDENTS . ' JOIN topics t ON t.id = x.topic_id GROUP BY t.form, t.subject',
            [$schoolId]
        );
    }

    /** @return list<array<string, mixed>> marked answers: form, subject, students, got_it, partly, not_yet */
    public function marking(int $schoolId): array
    {
        return $this->db->all(
            "SELECT form, subject, COUNT(DISTINCT user_id) AS students, SUM(score >= marks - 0.001) AS got_it,
                    SUM(score > 0 AND score < marks - 0.001) AS partly, SUM(score <= 0) AS not_yet
             FROM (SELECT q.form, q.subject, x.user_id, COALESCE(sa.manual_score, sa.auto_score, 0) AS score, COALESCE(aq.marks_override, q.marks) AS marks
                   FROM submissions x " . self::STUDENTS . "
                   JOIN submission_answers sa ON sa.submission_id = x.id JOIN questions q ON q.id = sa.question_id
                   JOIN assessment_questions aq ON aq.assessment_id = x.assessment_id AND aq.question_id = sa.question_id
                   WHERE x.status = 'marked') m GROUP BY form, subject",
            [$schoolId]
        );
    }

    /** @return list<array<string, mixed>> open re-check requests: form, subject, n */
    public function rechecks(int $schoolId): array
    {
        return $this->db->all(
            'SELECT q.form, q.subject, COUNT(*) AS n FROM recheck_requests x ' . self::STUDENTS . " JOIN questions q ON q.id = x.question_id
             WHERE x.status = 'open' GROUP BY q.form, q.subject",
            [$schoolId]
        );
    }

    /** @return list<array<string, mixed>> published lessons: form, subject, n */
    public function lessons(): array
    {
        return $this->db->all("SELECT form, subject, COUNT(*) AS n FROM lessons WHERE status = 'published' AND subject IS NOT NULL GROUP BY form, subject");
    }

    /** @return list<array<string, mixed>> topics this school's students wait for a lesson on: form, subject, n */
    public function requested(int $schoolId): array
    {
        return $this->db->all(
            "SELECT t.form, t.subject, COUNT(DISTINCT x.request_id) AS n
             FROM (SELECT id AS request_id, user_id FROM topic_requests UNION SELECT request_id, user_id FROM topic_request_votes) x " . self::STUDENTS . "
             JOIN topic_requests r ON r.id = x.request_id AND r.status IN ('open', 'planned') JOIN topics t ON t.id = r.topic_id GROUP BY t.form, t.subject",
            [$schoolId]
        );
    }

    /** @return list<array<string, mixed>> students who watched, practised, handed in or signed in: form, week, month */
    public function active(int $schoolId): array
    {
        return $this->db->all(
            "SELECT sp.form, COUNT(DISTINCT IF(x.at > NOW() - INTERVAL 7 DAY, x.user_id, NULL)) AS week, COUNT(DISTINCT x.user_id) AS month
             FROM (SELECT user_id, last_watched_at AS at FROM lesson_views UNION ALL SELECT user_id, updated_at FROM practice_progress
                   UNION ALL SELECT user_id, submitted_at FROM submissions WHERE submitted_at IS NOT NULL
                   UNION ALL SELECT id, last_login_at FROM users WHERE role = 'student' AND last_login_at IS NOT NULL) x " . self::STUDENTS . "
             WHERE x.at > NOW() - INTERVAL 30 DAY GROUP BY sp.form",
            [$schoolId]
        );
    }

    /** @return list<array<string, mixed>> main topics each class has covered: class_id, form, name, subject, covered */
    public function classes(int $schoolId): array
    {
        return $this->db->all(
            "SELECT c.id AS class_id, c.form, c.name, t.subject, COUNT(*) AS covered FROM school_classes c
             JOIN class_coverage cc ON cc.class_id = c.id AND cc.status = 'covered' JOIN topics t ON t.id = cc.topic_id AND t.parent_id IS NULL AND t.is_active = 1
             WHERE c.school_id = ? AND c.ended_at IS NULL GROUP BY c.id, c.form, c.name, t.subject ORDER BY c.form, c.name",
            [$schoolId]
        );
    }
}
