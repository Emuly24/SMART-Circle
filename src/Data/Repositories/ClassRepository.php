<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Classes of a school, who teaches them, and what each has covered. */
final class ClassRepository
{
    private const COLUMNS = "c.id, c.school_id, c.form, c.name, c.created_at, c.ended_at, s.name AS school_name,
        (SELECT COUNT(*) FROM student_profiles sp WHERE sp.class_id = c.id AND sp.status = 'active') AS students";

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one('SELECT ' . self::COLUMNS . ' FROM school_classes c JOIN schools s ON s.id = c.school_id WHERE c.id = ?', [$id]);
    }

    public function schoolOf(int $id): ?int
    {
        $v = $this->db->scalar('SELECT school_id FROM school_classes WHERE id = ?', [$id]);

        return $v === null ? null : (int) $v;
    }

    /** @return list<array<string, mixed>> classes of this school year, with teachers as "Name (subject)" */
    public function forSchool(int $schoolId): array
    {
        return $this->db->all(
            'SELECT ' . self::COLUMNS . ",
                (SELECT GROUP_CONCAT(CONCAT(u.full_name, '|', ct.subject) ORDER BY ct.subject SEPARATOR ';')
                   FROM class_teachers ct JOIN users u ON u.id = ct.user_id WHERE ct.class_id = c.id) AS teachers
             FROM school_classes c JOIN schools s ON s.id = c.school_id
             WHERE c.school_id = ? AND c.ended_at IS NULL ORDER BY c.form, c.name",
            [$schoolId]
        );
    }

    /** @return list<array<string, mixed>> a teacher's classes of this school year, with their subjects */
    public function forTeacher(int $userId): array
    {
        return $this->db->all(
            'SELECT ' . self::COLUMNS . ", GROUP_CONCAT(ct.subject ORDER BY ct.subject) AS subjects
             FROM class_teachers ct JOIN school_classes c ON c.id = ct.class_id JOIN schools s ON s.id = c.school_id
             WHERE ct.user_id = ? AND c.ended_at IS NULL
             GROUP BY c.id, c.school_id, c.form, c.name, c.created_at, c.ended_at, s.name ORDER BY c.form, c.name",
            [$userId]
        );
    }

    /** @return list<array{id: int|string, name: string}> */
    public function options(int $schoolId, int $form): array
    {
        return $this->db->all('SELECT id, name FROM school_classes WHERE school_id = ? AND form = ? AND ended_at IS NULL ORDER BY name', [$schoolId, $form]);
    }

    public function findOrCreate(int $schoolId, int $form, string $name, int $userId): int
    {
        $id = $this->db->scalar('SELECT id FROM school_classes WHERE school_id = ? AND form = ? AND name = ? AND ended_at IS NULL', [$schoolId, $form, $name]);

        return $id !== null ? (int) $id : $this->db->insert('INSERT INTO school_classes (school_id, form, name, created_by) VALUES (?, ?, ?, ?)', [$schoolId, $form, $name, $userId]);
    }

    public function addTeacher(int $classId, int $userId, string $subject): void
    {
        $this->db->run('INSERT IGNORE INTO class_teachers (class_id, user_id, subject) VALUES (?, ?, ?)', [$classId, $userId, $subject]);
    }

    public function removeTeacher(int $classId, int $userId): void
    {
        $this->db->run('DELETE FROM class_teachers WHERE class_id = ? AND user_id = ?', [$classId, $userId]);
    }

    /** @return list<string> the subjects a teacher gives in a class */
    public function subjects(int $classId, int $userId): array
    {
        return array_map('strval', array_column($this->db->all('SELECT subject FROM class_teachers WHERE class_id = ? AND user_id = ? ORDER BY subject', [$classId, $userId]), 'subject'));
    }

    /* ---------- Students ---------- */

    public function setStudent(int $userId, ?int $classId): void
    {
        $this->db->run('UPDATE student_profiles SET class_id = ? WHERE user_id = ?', [$classId, $userId]);
    }

    /** @return list<int> active students of a school and form who have not said which class they are in */
    public function unplaced(int $schoolId, int $form): array
    {
        return array_map('intval', array_column($this->db->all(
            "SELECT sp.user_id FROM student_profiles sp JOIN users u ON u.id = sp.user_id
             WHERE sp.school_id = ? AND sp.form = ? AND sp.class_id IS NULL AND sp.status = 'active' AND u.status = 'active'",
            [$schoolId, $form]
        ), 'user_id'));
    }

    /* ---------- What a class has covered ---------- */

    /** @return array<int, array{status: string, taught_on: ?string}> topic id => the class's tick */
    public function coverage(int $classId, string $subject): array
    {
        $out = [];
        foreach ($this->db->all(
            'SELECT cc.topic_id, cc.status, cc.taught_on FROM class_coverage cc JOIN topics t ON t.id = cc.topic_id WHERE cc.class_id = ? AND t.subject = ?',
            [$classId, $subject]
        ) as $r) {
            $out[(int) $r['topic_id']] = ['status' => (string) $r['status'], 'taught_on' => $r['taught_on']];
        }

        return $out;
    }

    /**
     * Keeps changed ticks and writes each into the log.
     * @param array<int, array{from: ?string, to: string, taught_on: ?string}> $changes topic id => change
     */
    public function save(int $classId, int $schoolId, array $changes, int $userId, ?string $reason): void
    {
        $this->db->transaction(static function (Database $db) use ($classId, $schoolId, $changes, $userId, $reason): void {
            foreach ($changes as $topicId => $c) {
                $db->run(
                    'INSERT INTO class_coverage (class_id, topic_id, status, taught_on, reported_by) VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE status = VALUES(status), taught_on = VALUES(taught_on), reported_by = VALUES(reported_by), reported_at = NOW()',
                    [$classId, $topicId, $c['to'], $c['taught_on'], $userId]
                );
                CoverageRepository::log($db, $schoolId, $classId, $topicId, $c['from'], $c['to'], $c['taught_on'], $c['to'] === 'not_yet' ? $reason : null, $userId);
            }
        });
    }

    /** @return list<array<string, mixed>> newest first */
    public function log(int $classId, string $subject, int $limit = 30): array
    {
        return $this->db->all(
            'SELECT l.*, t.title, u.full_name FROM coverage_log l JOIN topics t ON t.id = l.topic_id LEFT JOIN users u ON u.id = l.user_id
             WHERE l.class_id = ? AND t.subject = ? ORDER BY l.id DESC LIMIT ' . max(1, min(100, $limit)),
            [$classId, $subject]
        );
    }

    /** When a student's class covered a topic (or its main topic). */
    public function taughtOn(int $userId, int $topicId): ?string
    {
        $v = $this->db->scalar(
            "SELECT cc.taught_on FROM student_profiles sp JOIN class_coverage cc ON cc.class_id = sp.class_id JOIN topics t ON t.id = ?
             WHERE sp.user_id = ? AND cc.status IN ('covered', 'covering') AND cc.topic_id IN (t.id, COALESCE(t.parent_id, t.id)) ORDER BY cc.topic_id = t.id DESC LIMIT 1",
            [$topicId, $userId]
        );

        return $v === null ? null : (string) $v;
    }

    /* ---------- End of the year ---------- */

    public function end(int $classId): void
    {
        $this->db->transaction(static function (Database $db) use ($classId): void {
            $db->run('UPDATE school_classes SET ended_at = NOW() WHERE id = ? AND ended_at IS NULL', [$classId]);
            $db->run('UPDATE student_profiles SET class_id = NULL WHERE class_id = ?', [$classId]);
        });
    }

    /** @return list<int> running classes made before a day */
    public function olderThan(string $day): array
    {
        return array_map('intval', array_column($this->db->all('SELECT id FROM school_classes WHERE ended_at IS NULL AND created_at < ?', [$day]), 'id'));
    }
}
