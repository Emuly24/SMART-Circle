<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use PDOException;
use SmartCircle\Data\Database;

/** Entry quiz questions and each applicant's own quiz. */
final class EntryQuizRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** False until the tutor has pressed "Update database" for migration 0033. */
    public function ready(): bool
    {
        try {
            $this->db->one('SELECT q.is_draft, a.quiz_set FROM entry_quiz_questions q JOIN applications a ON a.id = 0 LIMIT 1');

            return true;
        } catch (PDOException $e) {
            if (!in_array($e->getCode(), ['42S22', '42S02'], true)) {
                throw $e;
            }

            return false;
        }
    }

    /* ---------- One applicant's quiz ---------- */

    /**
     * Questions that may be asked: the tutor uses them, and they are Standard 8 work or on one of these topics.
     * @param list<string> $subjects @param list<int> $topicIds
     * @return list<array<string, mixed>>
     */
    public function pool(array $subjects, array $topicIds, bool $standardEight): array
    {
        if ($subjects === [] || ($topicIds === [] && !$standardEight)) {
            return [];
        }
        $marks = static fn (array $list): string => implode(', ', array_fill(0, count($list), '?'));
        $where = array_filter([
            $standardEight ? 'form = 0' : '',
            $topicIds !== [] ? 'topic_id IN (' . $marks($topicIds) . ')' : '',
        ]);

        return $this->db->all(
            'SELECT id, form, subject, topic_id FROM entry_quiz_questions
             WHERE is_active = 1 AND is_draft = 0 AND subject IN (' . $marks($subjects) . ') AND (' . implode(' OR ', $where) . ') ORDER BY id',
            [...$subjects, ...$topicIds]
        );
    }

    /** @return list<int> questions this phone number has had in earlier applications */
    public function seenBy(string $phone, int $exceptApplication): array
    {
        return array_map(static fn (array $r): int => (int) $r['question_id'], $this->db->all(
            'SELECT DISTINCT q.question_id FROM entry_quiz_answers q JOIN applications a ON a.id = q.application_id WHERE a.phone = ? AND a.id <> ?',
            [$phone, $exceptApplication]
        ));
    }

    public function setUsed(int $intakeId, string $fingerprint): bool
    {
        return $this->db->one('SELECT id FROM applications WHERE intake_id = ? AND quiz_set = ? LIMIT 1', [$intakeId, $fingerprint]) !== null;
    }

    /**
     * Keep the applicant's covered topics and their questions, and start the clock. Only the first call counts.
     * @param list<int> $covered @param list<int> $questionIds in the order they are asked
     */
    public function start(int $applicationId, array $covered, array $questionIds, string $fingerprint): void
    {
        $this->db->transaction(static function (Database $db) use ($applicationId, $covered, $questionIds, $fingerprint): void {
            $app = $db->one('SELECT quiz_set, quiz_finished_at FROM applications WHERE id = ? FOR UPDATE', [$applicationId]);
            if ($app === null || $app['quiz_set'] !== null || $app['quiz_finished_at'] !== null) {
                return;
            }
            foreach ($questionIds as $i => $id) {
                $db->run('INSERT INTO entry_quiz_answers (application_id, question_id, position) VALUES (?, ?, ?)', [$applicationId, $id, $i + 1]);
            }
            $db->run('UPDATE applications SET quiz_covered = ?, quiz_set = ?, quiz_started_at = NOW() WHERE id = ?', [json_encode($covered), $fingerprint, $applicationId]);
        });
    }

    /** @return list<array<string, mixed>> the applicant's questions, with what they chose */
    public function questionsOf(int $applicationId): array
    {
        return $this->db->all(
            'SELECT q.*, a.chosen, a.is_correct, t.title AS topic_title FROM entry_quiz_answers a
             JOIN entry_quiz_questions q ON q.id = a.question_id LEFT JOIN topics t ON t.id = q.topic_id
             WHERE a.application_id = ? ORDER BY a.position, q.sort_order, q.id',
            [$applicationId]
        );
    }

    /** @param array<int, array{chosen: ?string, is_correct: bool}> $answers question id => answer */
    public function finish(int $applicationId, array $answers, int $score, int $total): void
    {
        $this->db->transaction(static function (Database $db) use ($applicationId, $answers, $score, $total): void {
            $app = $db->one('SELECT quiz_finished_at FROM applications WHERE id = ? FOR UPDATE', [$applicationId]);
            if ($app === null || $app['quiz_finished_at'] !== null) {
                return; // a double tap: the first answers stand
            }
            foreach ($answers as $id => $a) {
                $db->run('UPDATE entry_quiz_answers SET chosen = ?, is_correct = ? WHERE application_id = ? AND question_id = ?', [$a['chosen'], $a['is_correct'] ? 1 : 0, $applicationId, $id]);
            }
            $db->run('UPDATE applications SET quiz_score = ?, quiz_total = ?, quiz_finished_at = NOW() WHERE id = ?', [$score, $total, $applicationId]);
        });
    }

    /* ---------- The tutor's questions ---------- */

    /** @return list<array<string, mixed>> */
    public function forLevel(int $level, string $subject): array
    {
        return $this->db->all(
            'SELECT q.*, t.title AS topic_title, (SELECT COUNT(*) FROM entry_quiz_answers a WHERE a.question_id = q.id) AS used
             FROM entry_quiz_questions q LEFT JOIN topics t ON t.id = q.topic_id
             WHERE q.form = ? AND q.subject = ? ORDER BY q.is_draft DESC, t.sort_order, q.sort_order, q.id',
            [$level, $subject]
        );
    }

    /** @return list<array{form: int|string, subject: string, asked: int|string, drafts: int|string}> */
    public function counts(): array
    {
        return $this->db->all(
            'SELECT form, subject, COALESCE(SUM(is_active = 1 AND is_draft = 0), 0) AS asked, COALESCE(SUM(is_draft), 0) AS drafts FROM entry_quiz_questions GROUP BY form, subject'
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one('SELECT q.*, (SELECT COUNT(*) FROM entry_quiz_answers a WHERE a.question_id = q.id) AS used FROM entry_quiz_questions q WHERE q.id = ?', [$id]);
    }

    /** @param array<string, mixed> $q cleaned by QuizBank. Saving by the tutor approves it. */
    public function save(?int $id, array $q): int
    {
        $values = [$q['form'], $q['subject'], $q['topic_id'], $q['question'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $q['correct'], $q['explanation'], $q['is_active'], $q['allow_drawing']];
        if ($id === null) {
            return $this->db->insert(
                'INSERT INTO entry_quiz_questions (form, subject, topic_id, question, option_a, option_b, option_c, option_d, correct, explanation, is_active, allow_drawing, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1000)',
                $values
            );
        }
        $this->db->run(
            'UPDATE entry_quiz_questions SET form = ?, subject = ?, topic_id = ?, question = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?,
             correct = ?, explanation = ?, is_active = ?, allow_drawing = ?, is_draft = 0 WHERE id = ?',
            [...$values, $id]
        );

        return $id;
    }

    /** @param list<int> $ids */
    public function approve(array $ids): void
    {
        foreach ($ids as $id) {
            $this->db->run('UPDATE entry_quiz_questions SET is_active = 1, is_draft = 0 WHERE id = ? AND is_draft = 1', [$id]);
        }
    }

    /** Only a question nobody has had can go: the answers of applicants stay complete. */
    public function delete(int $id): bool
    {
        if ($this->db->one('SELECT question_id FROM entry_quiz_answers WHERE question_id = ? LIMIT 1', [$id]) !== null) {
            return false;
        }
        $this->db->run('DELETE FROM entry_quiz_questions WHERE id = ?', [$id]);

        return true;
    }
}
