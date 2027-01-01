<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use PDOException;
use SmartCircle\Data\Database;

/** Sections of the question bank: a number, a title and instructions for a group of questions. */
final class QuestionSectionRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM question_sections WHERE id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> (none until the database has been updated) */
    public function forFormSubject(int $form, string $subject): array
    {
        try {
            return $this->db->all('SELECT * FROM question_sections WHERE form = ? AND subject = ? ORDER BY id', [$form, $subject]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }

            return [];
        }
    }

    /** @param array{form: int, subject: string, number: string, title: string, instructions: string} $s */
    public function create(array $s, int $userId): int
    {
        return $this->db->insert(
            'INSERT INTO question_sections (form, subject, number, title, instructions, created_by) VALUES (?, ?, ?, ?, ?, ?)',
            [$s['form'], $s['subject'], $s['number'] ?: null, $s['title'], $s['instructions'] ?: null, $userId]
        );
    }

    /** Its questions count as changed too, so that a teacher who approved them is asked to look again. */
    public function update(int $id, string $number, string $title, string $instructions): void
    {
        $this->db->run('UPDATE question_sections SET number = ?, title = ?, instructions = ? WHERE id = ?', [$number ?: null, $title, $instructions ?: null, $id]);
        $this->db->run('UPDATE questions SET updated_at = NOW() WHERE section_id = ?', [$id]);
    }

    /** The questions stay in the bank, without a section. */
    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM question_sections WHERE id = ?', [$id]);
    }

    public function assign(int $questionId, ?int $sectionId): void
    {
        $this->db->run('UPDATE questions SET section_id = ? WHERE id = ?', [$sectionId, $questionId]);
    }

    /**
     * A whole section at once: the section (when new), its questions, and their place in an exam. All or nothing.
     * @param array{form: int, subject: string, number: string, title: string, instructions: string}|null $new
     * @param list<array<string, mixed>> $questions as for QuestionRepository::create
     */
    public function saveAll(?array $new, ?int $sectionId, array $questions, ?int $assessmentId, int $userId): ?int
    {
        return $this->db->transaction(function (Database $db) use ($new, $sectionId, $questions, $assessmentId, $userId): ?int {
            $bank = new QuestionRepository($db);
            $exams = new AssessmentRepository($db);
            $id = $new !== null ? $this->create($new, $userId) : $sectionId;
            foreach ($questions as $q) {
                $qid = $bank->create($q, $userId);
                if ($id !== null) {
                    $this->assign($qid, $id);
                }
                if ($assessmentId !== null) {
                    $exams->addQuestion($assessmentId, $qid);
                }
            }

            return $id;
        });
    }

    /**
     * Puts each question's section with it, as 'section'. @param list<array<string, mixed>> $questions
     * @return list<array<string, mixed>>
     */
    public static function attach(Database $db, array $questions): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (array $q): int => (int) ($q['section_id'] ?? 0), $questions))));
        if ($ids === []) {
            return $questions;
        }
        $rows = $db->all('SELECT * FROM question_sections WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
        $by = array_column($rows, null, 'id');

        return array_map(static fn (array $q): array => $q + ['section' => $by[(int) ($q['section_id'] ?? 0)] ?? null], $questions);
    }
}
