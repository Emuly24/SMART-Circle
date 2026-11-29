<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/**
 * Counts for the admin's activity report. Every query takes the period as [from, to) DATETIME strings and
 * leaves out practice accounts. No rules here: the report service decides what to show.
 */
final class ReportRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    private function n(string $sql, array $params = []): int
    {
        return (int) $this->db->scalar($sql, $params);
    }

    private function f(string $sql, array $params = []): ?float
    {
        $v = $this->db->scalar($sql, $params);

        return $v === null || $v === false ? null : (float) $v;
    }

    /** @return array<string, int|float|null> single figures */
    public function figures(string $from, string $to): array
    {
        $p = [$from, $to];
        $real = 'u.is_practice = 0';

        return [
            // People
            'students_active' => $this->n("SELECT COUNT(*) FROM student_profiles sp JOIN users u ON u.id = sp.user_id WHERE sp.status = 'active' AND u.status = 'active' AND $real"),
            'students_new' => $this->n("SELECT COUNT(*) FROM student_profiles sp JOIN users u ON u.id = sp.user_id WHERE sp.created_at >= ? AND sp.created_at < ? AND $real", $p),
            'students_seen' => $this->n("SELECT COUNT(*) FROM users u JOIN student_profiles sp ON sp.user_id = u.id WHERE sp.status = 'active' AND u.last_login_at >= ? AND u.last_login_at < ? AND $real", $p),
            'students_quiet' => $this->n("SELECT COUNT(*) FROM users u JOIN student_profiles sp ON sp.user_id = u.id WHERE sp.status = 'active' AND u.status = 'active' AND $real AND (u.last_login_at IS NULL OR u.last_login_at < NOW() - INTERVAL 14 DAY)"),
            'guardians_confirmed' => $this->n("SELECT COUNT(*) FROM student_profiles sp JOIN users u ON u.id = sp.user_id WHERE sp.guardian_confirmed_at >= ? AND sp.guardian_confirmed_at < ? AND $real", $p),
            'guardians_waiting' => $this->n("SELECT COUNT(*) FROM student_profiles sp JOIN users u ON u.id = sp.user_id WHERE sp.status = 'active' AND sp.guardian_confirmed_at IS NULL AND $real"),
            'applications_new' => $this->n('SELECT COUNT(*) FROM applications WHERE created_at >= ? AND created_at < ?', $p),
            'applications_decided' => $this->n('SELECT COUNT(*) FROM applications WHERE decided_at >= ? AND decided_at < ?', $p),
            'applications_waiting' => $this->n("SELECT COUNT(*) FROM applications WHERE status IN ('submitted', 'shortlisted')"),
            'partners_active' => $this->n("SELECT COUNT(*) FROM users u WHERE u.role = 'partner' AND u.status = 'active' AND $real"),
            'partners_seen' => $this->n("SELECT COUNT(*) FROM users u WHERE u.role = 'partner' AND u.last_login_at >= ? AND u.last_login_at < ? AND $real", $p),
            'team_active' => $this->n("SELECT COUNT(*) FROM team_profiles t JOIN users u ON u.id = t.user_id WHERE t.status = 'active' AND $real"),
            'alumni' => $this->n("SELECT COUNT(*) FROM users u WHERE u.role = 'alumni' AND u.status = 'active' AND $real"),
            'logins' => $this->n("SELECT COUNT(*) FROM login_attempts la JOIN users u ON u.phone = la.phone WHERE la.succeeded = 1 AND la.created_at >= ? AND la.created_at < ? AND $real", $p),
            'logins_failed' => $this->n('SELECT COUNT(*) FROM login_attempts WHERE succeeded = 0 AND created_at >= ? AND created_at < ?', $p),

            // Teaching
            'lessons_published' => $this->n("SELECT COUNT(*) FROM lessons WHERE status = 'published' AND published_at >= ? AND published_at < ?", $p),
            'lessons_total' => $this->n("SELECT COUNT(*) FROM lessons WHERE status = 'published'"),
            'lesson_viewers' => $this->n("SELECT COUNT(DISTINCT v.user_id) FROM lesson_views v JOIN users u ON u.id = v.user_id WHERE v.last_watched_at >= ? AND v.last_watched_at < ? AND $real", $p),
            'lesson_views' => $this->n("SELECT COUNT(*) FROM lesson_views v JOIN users u ON u.id = v.user_id WHERE v.last_watched_at >= ? AND v.last_watched_at < ? AND $real", $p),
            'lesson_completions' => $this->n("SELECT COUNT(*) FROM lesson_views v JOIN users u ON u.id = v.user_id WHERE v.completed_at >= ? AND v.completed_at < ? AND $real", $p),
            'minutes_watched' => (int) round(($this->f("SELECT SUM(v.watched_ms) FROM lesson_views v JOIN users u ON u.id = v.user_id WHERE v.last_watched_at >= ? AND v.last_watched_at < ? AND $real", $p) ?? 0) / 60000),
            'notes_new' => $this->n('SELECT COUNT(*) FROM notes WHERE created_at >= ? AND created_at < ?', $p),
            'notes_published' => $this->n("SELECT COUNT(*) FROM notes WHERE status = 'published'"),
            'library_new' => $this->n("SELECT COUNT(*) FROM resources WHERE status = 'published' AND published_at >= ? AND published_at < ?", $p),
            'exit_tickets' => $this->n('SELECT COUNT(*) FROM exit_tickets WHERE created_at >= ? AND created_at < ?', $p),
            'understanding' => $this->f('SELECT AVG(understanding) FROM exit_tickets WHERE created_at >= ? AND created_at < ?', $p),
            'requests_new' => $this->n('SELECT COUNT(*) FROM topic_requests WHERE created_at >= ? AND created_at < ?', $p),
            'request_votes' => $this->n('SELECT COUNT(*) FROM topic_request_votes WHERE created_at >= ? AND created_at < ?', $p),
            'requests_open' => $this->n("SELECT COUNT(*) FROM topic_requests WHERE status = 'open'"),
            'coverage_reports' => $this->n('SELECT COUNT(*) FROM topic_coverage WHERE reported_at >= ? AND reported_at < ?', $p),
            'student_topic_reports' => $this->n('SELECT COUNT(*) FROM student_topic_reports WHERE created_at >= ? AND created_at < ?', $p),

            // Exercises and marking
            'assessments_new' => $this->n('SELECT COUNT(*) FROM assessments WHERE created_at >= ? AND created_at < ?', $p),
            'submissions' => $this->n("SELECT COUNT(*) FROM submissions s JOIN users u ON u.id = s.user_id WHERE s.submitted_at >= ? AND s.submitted_at < ? AND $real", $p),
            'marked' => $this->n("SELECT COUNT(*) FROM submissions s JOIN users u ON u.id = s.user_id WHERE s.marked_at >= ? AND s.marked_at < ? AND $real", $p),
            'average_percent' => $this->f("SELECT AVG(100 * s.score / NULLIF(s.max_score, 0)) FROM submissions s JOIN users u ON u.id = s.user_id WHERE s.marked_at >= ? AND s.marked_at < ? AND s.max_score > 0 AND $real", $p),
            'marking_hours' => $this->f("SELECT AVG(TIMESTAMPDIFF(MINUTE, s.submitted_at, s.marked_at)) / 60 FROM submissions s JOIN users u ON u.id = s.user_id WHERE s.marked_at >= ? AND s.marked_at < ? AND s.submitted_at IS NOT NULL AND $real", $p),
            'waiting_marking' => $this->n("SELECT COUNT(*) FROM submissions s JOIN users u ON u.id = s.user_id WHERE s.status = 'submitted' AND $real"),
            'rechecks_new' => $this->n('SELECT COUNT(*) FROM recheck_requests WHERE created_at >= ? AND created_at < ?', $p),
            'rechecks_resolved' => $this->n('SELECT COUNT(*) FROM recheck_requests WHERE resolved_at >= ? AND resolved_at < ?', $p),
            'quick5' => $this->n("SELECT COUNT(*) FROM quick5_attempts q JOIN users u ON u.id = q.user_id WHERE q.answered_at >= ? AND q.answered_at < ? AND $real", $p),
            'quick5_correct' => $this->f("SELECT 100 * AVG(q.correct) FROM quick5_attempts q JOIN users u ON u.id = q.user_id WHERE q.answered_at >= ? AND q.answered_at < ? AND $real", $p),

            // Communication
            'messages' => $this->n('SELECT COUNT(*) FROM messages WHERE created_at >= ? AND created_at < ?', $p),
            'announcements' => $this->n("SELECT COUNT(*) FROM conversations WHERE kind = 'announcement' AND created_at >= ? AND created_at < ?", $p),
            'support_rooms' => $this->n("SELECT COUNT(*) FROM conversations WHERE kind = 'support' AND created_at >= ? AND created_at < ?", $p),
            'emails_sent' => $this->n("SELECT COUNT(*) FROM mail_queue WHERE status = 'sent' AND sent_at >= ? AND sent_at < ?", $p),
            'emails_failed' => $this->n("SELECT COUNT(*) FROM mail_queue WHERE status = 'failed' AND created_at >= ? AND created_at < ?", $p),
            'emails_waiting' => $this->n("SELECT COUNT(*) FROM mail_queue WHERE status = 'queued'"),
            'notifications' => $this->n('SELECT COUNT(*) FROM notifications WHERE created_at >= ? AND created_at < ?', $p),
            'office_slots' => $this->n('SELECT COUNT(*) FROM office_hours WHERE starts_at >= ? AND starts_at < ?', $p),
            'office_bookings' => $this->n('SELECT COUNT(*) FROM office_hour_bookings WHERE created_at >= ? AND created_at < ?', $p),
            'feedback' => $this->n('SELECT COUNT(*) FROM term_feedback WHERE created_on >= DATE(?) AND created_on < DATE(?)', $p),
            'clarity' => $this->f('SELECT AVG(clarity) FROM term_feedback WHERE created_on >= DATE(?) AND created_on < DATE(?)', $p),

            // Community
            'comments' => $this->n('SELECT COUNT(*) FROM comments WHERE created_at >= ? AND created_at < ?', $p),
            'reactions' => $this->n('SELECT COUNT(*) FROM reactions WHERE created_at >= ? AND created_at < ?', $p),
            'wall_posts' => $this->n('SELECT COUNT(*) FROM wall_posts WHERE created_at >= ? AND created_at < ?', $p),
            'alumni_posts' => $this->n('SELECT (SELECT COUNT(*) FROM community_posts WHERE created_at >= ? AND created_at < ?) + (SELECT COUNT(*) FROM community_replies WHERE created_at >= ? AND created_at < ?)', [$from, $to, $from, $to]),
            'challenges' => $this->n('SELECT COUNT(*) FROM challenges WHERE created_at >= ? AND created_at < ?', $p),
            'achievements' => $this->n('SELECT COUNT(*) FROM achievements WHERE earned_at >= ? AND earned_at < ?', $p),
            'reports_open' => $this->n("SELECT COUNT(*) FROM content_reports WHERE status = 'open'"),

            // Partner teachers and the team
            'calendar_checks' => $this->n('SELECT COUNT(*) FROM calendar_confirmations WHERE created_at >= ? AND created_at < ?', $p),
            'school_resources' => $this->n('SELECT COUNT(*) FROM school_resources WHERE created_at >= ? AND created_at < ?', $p),
            'topic_suggestions' => $this->n('SELECT COUNT(*) FROM topic_suggestions WHERE created_at >= ? AND created_at < ?', $p),
            'question_suggestions' => $this->n('SELECT COUNT(*) FROM question_suggestions WHERE created_at >= ? AND created_at < ?', $p),
            'note_reviews' => $this->n('SELECT COUNT(*) FROM note_reviews WHERE created_at >= ? AND created_at < ?', $p),
            'lesson_reviews' => $this->n('SELECT COUNT(*) FROM lesson_reviews WHERE created_at >= ? AND created_at < ?', $p),
            'documents' => $this->n('SELECT COUNT(*) FROM issued_documents WHERE issued_at >= ? AND issued_at < ?', $p),
        ];
    }

    /** @return list<array{form: int, gender: string, n: int}> active students by form and gender */
    public function studentsByForm(): array
    {
        return array_map(static fn (array $r): array => ['form' => (int) $r['form'], 'gender' => (string) $r['gender'], 'n' => (int) $r['n']], $this->db->all(
            "SELECT sp.form, COALESCE(u.gender, '') AS gender, COUNT(*) AS n FROM student_profiles sp JOIN users u ON u.id = sp.user_id
             WHERE sp.status = 'active' AND u.status = 'active' AND u.is_practice = 0 GROUP BY sp.form, u.gender ORDER BY sp.form"
        ));
    }

    /** @return list<array{role: string, logins: int, people: int}> */
    public function loginsByRole(string $from, string $to): array
    {
        return array_map(static fn (array $r): array => ['role' => (string) $r['role'], 'logins' => (int) $r['logins'], 'people' => (int) $r['people']], $this->db->all(
            'SELECT u.role, COUNT(*) AS logins, COUNT(DISTINCT u.id) AS people FROM login_attempts la JOIN users u ON u.phone = la.phone
             WHERE la.succeeded = 1 AND la.created_at >= ? AND la.created_at < ? AND u.is_practice = 0 GROUP BY u.role ORDER BY logins DESC',
            [$from, $to]
        ));
    }

    /** @return list<array{label: string, n: int}> */
    public function grouped(string $table, string $column, string $dateColumn, string $from, string $to): array
    {
        $allowed = ['applications' => ['status'], 'topic_requests' => ['status'], 'lessons' => ['subject'], 'assessments' => ['kind'], 'mail_queue' => ['status'], 'conversations' => ['kind']];
        if (!in_array($column, $allowed[$table] ?? [], true) || !preg_match('/^[a-z_]+$/', $dateColumn)) {
            return [];
        }

        return array_map(static fn (array $r): array => ['label' => (string) $r['label'], 'n' => (int) $r['n']], $this->db->all(
            "SELECT $column AS label, COUNT(*) AS n FROM $table WHERE $dateColumn >= ? AND $dateColumn < ? GROUP BY $column ORDER BY n DESC",
            [$from, $to]
        ));
    }

    /** @return list<array{title: string, subject: string, form: int, viewers: int, completed: int}> most watched lessons */
    public function topLessons(string $from, string $to, int $limit = 8): array
    {
        return array_map(static fn (array $r): array => ['title' => (string) $r['title'], 'subject' => (string) $r['subject'], 'form' => (int) $r['form'], 'viewers' => (int) $r['viewers'], 'completed' => (int) $r['completed']], $this->db->all(
            'SELECT l.title, l.subject, l.form, COUNT(*) AS viewers, SUM(v.completed_at IS NOT NULL) AS completed
             FROM lesson_views v JOIN lessons l ON l.id = v.lesson_id JOIN users u ON u.id = v.user_id
             WHERE v.last_watched_at >= ? AND v.last_watched_at < ? AND u.is_practice = 0
             GROUP BY l.id, l.title, l.subject, l.form ORDER BY viewers DESC, l.title LIMIT ' . max(1, min(50, $limit)),
            [$from, $to]
        ));
    }

    /** @return list<array{full_name: string, form: int, last_login_at: ?string}> active students not seen for 14 days */
    public function quietStudents(int $limit = 15): array
    {
        return $this->db->all(
            "SELECT u.full_name, sp.form, u.last_login_at FROM users u JOIN student_profiles sp ON sp.user_id = u.id
             WHERE sp.status = 'active' AND u.status = 'active' AND u.is_practice = 0
               AND (u.last_login_at IS NULL OR u.last_login_at < NOW() - INTERVAL 14 DAY)
             ORDER BY u.last_login_at IS NULL DESC, u.last_login_at LIMIT " . max(1, min(100, $limit))
        );
    }

    /** @return list<array<string, mixed>> the latest admin actions (audit log) */
    public function auditLog(string $from, string $to, int $limit = 15): array
    {
        return $this->db->all(
            'SELECT a.action, a.details, a.created_at, u.full_name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.created_at >= ? AND a.created_at < ? ORDER BY a.id DESC LIMIT ' . max(1, min(100, $limit)),
            [$from, $to]
        );
    }
}
