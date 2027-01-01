<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/**
 * Practice accounts and their sample school for the admin's "Try as" test mode.
 * Everything here is marked is_practice and removed by reset().
 */
final class PracticeRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function isActiveAdmin(int $userId): bool
    {
        return (int) $this->db->scalar("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'tutor' AND status = 'active' AND is_practice = 0", [$userId]) === 1;
    }

    public function userByPhone(string $phone): ?int
    {
        $id = $this->db->scalar('SELECT id FROM users WHERE phone = ? AND is_practice = 1', [$phone]);

        return $id === null ? null : (int) $id;
    }

    public function count(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM users WHERE is_practice = 1');
    }

    public function createSchool(string $name): int
    {
        return $this->db->insert("INSERT INTO schools (name, district, is_practice) VALUES (?, 'Practice', 1)", [$name]);
    }

    public function createUser(string $role, string $name, string $phone, string $gender): int
    {
        return $this->db->insert(
            'INSERT INTO users (role, full_name, phone, gender, password_hash, is_practice) VALUES (?, ?, ?, ?, ?, 1)',
            // Nobody can log in to a practice account with a password; the admin enters it from the dashboard.
            [$role, $name, $phone, $gender, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT)]
        );
    }

    public function studentProfile(int $userId, int $form, string $track, int $schoolId): void
    {
        $this->db->run(
            "INSERT INTO student_profiles (user_id, form, track, school_id, guardian_name, guardian_phone, study_mode, agreement_accepted_at, guardian_confirmed_at)
             VALUES (?, ?, ?, ?, 'Practice Guardian', '+265100000999', 'day', NOW(), NOW())",
            [$userId, $form, $track, $schoolId]
        );
    }

    public function graduate(int $userId, string $stage = 'not_started'): void
    {
        $this->db->run("UPDATE student_profiles SET status = 'graduated' WHERE user_id = ?", [$userId]);
        $this->db->run("INSERT INTO alumni_profiles (user_id, left_year, now_doing, institution, stage, settled_in_at) VALUES (?, YEAR(NOW()) - 1, ?, ?, ?, ?)",
            [$userId, in_array($stage, ['preparing', 'waiting'], true) ? 'waiting' : 'university', $stage === 'preparing' ? null : 'Practice University', $stage, $stage === 'settled' ? date('Y-m-d') : null]);
        $done = ['preparing' => ['choosing' => 'done', 'documents' => 'doing'], 'waiting' => ['choosing' => 'done', 'documents' => 'done', 'forms' => 'done', 'nche' => 'done', 'loans' => 'doing']][$stage] ?? [];
        foreach ($done as $step => $status) {
            $this->db->run("INSERT INTO alumni_application_steps (user_id, step_key, status, helped_by) VALUES (?, ?, ?, 'The tutor')", [$userId, $step, $status]);
        }
    }

    /** The practice school. */
    public function school(): int
    {
        return (int) ($this->db->scalar('SELECT id FROM schools WHERE is_practice = 1 ORDER BY id LIMIT 1') ?? $this->createSchool('Practice Secondary School'));
    }

    public function partnerProfile(int $userId, int $schoolId, int $adminId, string $subjects = 'mathematics,physics,chemistry,biology,agriculture,english'): void
    {
        $this->db->run(
            "INSERT INTO partner_profiles (user_id, school_id, subjects, verified_at, verified_by) VALUES (?, ?, ?, NOW(), ?)",
            [$userId, $schoolId, $subjects, $adminId]
        );
    }

    public function teamProfile(int $userId, int $adminId, string $subjects): void
    {
        $this->db->run(
            "INSERT INTO team_profiles (user_id, subjects, status, agreement_version, agreed_at, invited_by) VALUES (?, ?, 'active', 'practice', NOW(), ?)",
            [$userId, $subjects, $adminId]
        );
    }

    /** Marks the first few main topics of every form and subject as taught at the practice school. */
    public function coverage(int $schoolId, int $userId): void
    {
        foreach ($this->db->all('SELECT form, subject FROM topics WHERE is_active = 1 AND parent_id IS NULL GROUP BY form, subject') as $g) {
            $ids = $this->db->all(
                'SELECT id FROM topics WHERE is_active = 1 AND parent_id IS NULL AND form = ? AND subject = ? ORDER BY sort_order, id LIMIT 4',
                [$g['form'], $g['subject']]
            );
            foreach ($ids as $i => $t) {
                $this->db->run(
                    "INSERT IGNORE INTO topic_coverage (school_id, topic_id, status, source, reported_by) VALUES (?, ?, ?, 'partner', ?)",
                    [$schoolId, $t['id'], $i < 3 ? 'covered' : 'covering', $userId]
                );
            }
        }
    }

    /* ---------- Sample work with the story's people: only ever at the practice school, never published ---------- */

    /** A class with its teacher and its first two topics ticked. */
    public function sampleClass(int $schoolId, int $form, string $name, int $teacherId, string $subject): void
    {
        $class = $this->db->insert('INSERT INTO school_classes (school_id, form, name, created_by) VALUES (?, ?, ?, ?)', [$schoolId, $form, $name, $teacherId]);
        $this->db->run('INSERT INTO class_teachers (class_id, user_id, subject) VALUES (?, ?, ?)', [$class, $teacherId, $subject]);
        foreach ($this->db->all('SELECT id FROM topics WHERE is_active = 1 AND parent_id IS NULL AND form = ? AND subject = ? ORDER BY sort_order, id LIMIT 2', [$form, $subject]) as $t) {
            $this->db->run("INSERT INTO class_coverage (class_id, topic_id, status, taught_on, reported_by) VALUES (?, ?, 'covered', CURDATE(), ?)", [$class, $t['id'], $teacherId]);
        }
    }

    /** Draft notes that were sent to a partner teacher, with the teacher's comment. */
    public function sampleNote(int $authorId, int $reviewerId, string $reviewer, string $school): void
    {
        $topic = $this->biologyTopic();
        if ($topic === null) {
            return;
        }
        $note = $this->db->insert("INSERT INTO notes (title, summary, form, subject, topic_id, status, review_requested_at, created_by) VALUES ('The cell (practice)', 'What cells are made of, and what each part does.', ?, 'biology', ?, 'draft', NOW(), ?)",
            [$topic['form'], $topic['id'], $authorId]);
        $this->db->run("INSERT INTO note_blocks (note_id, type, body, sort_order) VALUES (?, 'text', ?, 1)", [$note, "## Parts of a cell\n\nThe nucleus controls the cell. The membrane decides what goes in and out."]);
        $this->db->run("INSERT INTO note_reviews (note_id, reviewer_id, decision, comment, content_hash, reviewer_name, school_name) VALUES (?, ?, 'changes', 'Please add the cell wall, which plant cells have and animal cells do not.', ?, ?, ?)",
            [$note, $reviewerId, hash('sha256', 'practice'), $reviewer, $school]);
    }

    /** An invitation to present a lesson, still to be answered. */
    public function sampleInvitation(int $teacherId, int $adminId): void
    {
        $topic = $this->biologyTopic();
        if ($topic !== null) {
            $this->db->run("INSERT INTO guest_invitations (user_id, topic_id, note, until_day, invited_by) VALUES (?, ?, 'Form 4 asked for the food tests practical. Would you present it?', CURDATE() + INTERVAL 60 DAY, ?)", [$teacherId, $topic['id'], $adminId]);
        }
    }

    public function sampleStory(int $userId): void
    {
        $this->db->run("INSERT INTO alumni_story_cards (user_id, headline, started, helped, now_text) VALUES (?, 'From one borrowed book to nursing', 'I shared one Biology book with four classmates.', 'I replayed the lessons at night, and had help with the forms.', 'I am in my first year of nursing.')", [$userId]);
    }

    /** @return array<string, mixed>|null */
    private function biologyTopic(): ?array
    {
        return $this->db->one("SELECT id, form FROM topics WHERE is_active = 1 AND parent_id IS NULL AND subject = 'biology' ORDER BY form = 4 DESC, sort_order, id LIMIT 1");
    }

    /** Removes every practice account and school, and everything that belongs to them. */
    public function reset(): void
    {
        $this->db->transaction(function (Database $db): void {
            $db->run('DELETE FROM conversations WHERE created_by IN (SELECT id FROM users WHERE is_practice = 1)
                      OR student_id IN (SELECT id FROM users WHERE is_practice = 1)');
            $db->run('DELETE FROM community_posts WHERE user_id IN (SELECT id FROM users WHERE is_practice = 1)');
            $db->run('DELETE FROM assessments WHERE created_by IN (SELECT id FROM users WHERE is_practice = 1)');
            $db->run('DELETE FROM notes WHERE created_by IN (SELECT id FROM users WHERE is_practice = 1)');
            $db->run('DELETE FROM questions WHERE created_by IN (SELECT id FROM users WHERE is_practice = 1)');
            $db->run('DELETE FROM users WHERE is_practice = 1');
            $db->run('DELETE FROM schools WHERE is_practice = 1');
        });
    }
}
