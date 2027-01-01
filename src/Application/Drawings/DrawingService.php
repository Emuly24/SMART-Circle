<?php

declare(strict_types=1);

namespace SmartCircle\Application\Drawings;

use SmartCircle\Application\Assessments\ExamService;
use SmartCircle\Application\Community\DiscussionService;
use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Data\Repositories\AssessmentRepository;
use SmartCircle\Data\Repositories\DrawingRepository;
use SmartCircle\Data\Repositories\SubmissionRepository;

/**
 * Drawings (and photos of paper) in answers, in questions under a lesson or notes, and in the entry quiz.
 *  - Who may draw follows from who may answer: ExamService and DiscussionService decide, so the honesty rule holds.
 *  - An answer can be changed until it is marked; later versions are kept beside it for the tutor.
 *  - The tutor writes on a layer over the drawing, which the student can switch on and off.
 */
final class DrawingService
{
    public function __construct(
        private readonly DrawingRepository $drawings,
        private readonly DrawingFile $files,
        private readonly ExamService $exams,
        private readonly AssessmentRepository $assessments,
        private readonly SubmissionRepository $submissions,
        private readonly NotificationService $notifications,
        private readonly bool $vector = true,
    ) {
    }

    /* ---------- Reading what a page sends ---------- */

    /**
     * @param array<string, mixed> $in picture (data address), kind, strokes, key
     * @return array{error: string, picture: array{bytes: string, mime: string, width: int, height: int}|null, strokes: ?string, key: ?string, kind: string}
     */
    public function read(array $in): array
    {
        $picture = DrawingFile::fromDataUrl(is_string($in['picture'] ?? null) ? $in['picture'] : '');
        $strokes = $this->vector && isset($in['strokes']) ? DrawingRules::strokes($in['strokes']) : null;
        $key = is_string($in['key'] ?? null) && preg_match('/^[0-9a-f-]{36}$/', $in['key']) === 1 ? $in['key'] : null;

        return ['error' => $picture === null ? 'This drawing could not be read. Open it again, or use a smaller picture.' : '', 'picture' => $picture,
            'strokes' => $strokes, 'key' => $key, 'kind' => ($in['kind'] ?? '') === 'photo' ? 'photo' : 'drawing'];
    }

    /** @param array<string, mixed> $read from read() @param array<string, mixed> $where @return array<string, mixed>|null the stored row */
    private function store(array $read, array $where): ?array
    {
        $path = $this->files->keep($read['picture']);
        if ($path === null) {
            return null;
        }
        $id = $this->drawings->add($where + ['kind' => $read['kind'], 'file_path' => $path, 'mime' => $read['picture']['mime'], 'width' => $read['picture']['width'],
            'height' => $read['picture']['height'], 'bytes' => strlen($read['picture']['bytes']), 'strokes' => $read['strokes'], 'client_key' => $read['key'], 'stage' => 'answer']);
        // No cron on the host: now and then, one month of pictures is tidied after deleted homework and questions.
        $months = $this->files->months();
        if ($months !== [] && random_int(1, 50) === 1) {
            $this->files->sweep($months[array_rand($months)], $this->drawings->usedPaths(...));
        }

        return $this->drawings->find($id);
    }

    /** @param array<string, mixed> $row */
    private function drop(array $row): void
    {
        $this->drawings->delete((int) $row['id']);
        $this->files->drop($row['file_path']);
        $this->files->drop($row['marks_path']);
    }

    /** @return array{ok: bool, error: string, id: ?int, stage: string} */
    private static function no(string $error): array
    {
        return ['ok' => false, 'error' => $error, 'id' => null, 'stage' => ''];
    }

    /* ---------- Answers ---------- */

    /**
     * @param array<string, mixed> $read from read()
     * @return array{ok: bool, error: string, id: ?int, stage: string}
     */
    public function saveAnswer(int $assessmentId, int $questionId, int $userId, array $read): array
    {
        if ($read['error'] !== '') {
            return self::no($read['error']);
        }
        $before = $read['key'] === null ? null : $this->drawings->byKey($read['key']);
        if ($before !== null) {
            return (int) $before['user_id'] === $userId ? ['ok' => true, 'error' => '', 'id' => (int) $before['id'], 'stage' => (string) $before['stage']] : self::no('This drawing could not be saved.');
        }
        $v = $this->exams->forStudent($assessmentId, $userId);
        $question = array_values(array_filter($v === null ? [] : $this->assessments->questions($assessmentId), static fn (array $q): bool => (int) $q['id'] === $questionId))[0] ?? null;
        if ($v === null || $question === null || DrawingRules::forQuestion($question) === null) {
            return self::no('This question does not take a drawing.');
        }
        $stage = $this->stage($v);
        if ($stage === '') {
            return self::no('Start this work first, then add your drawing.');
        }
        $sub = (int) $v['submission']['id'];
        $versions = DrawingRules::versions($this->drawings->where(['submission_id' => $sub, 'question_id' => $questionId]));
        if ($stage !== 'answer' && count($versions['later']) >= DrawingRules::MAX_LATER) {
            return self::no('You have already sent ' . DrawingRules::MAX_LATER . ' new versions. Wait for the tutor to look at them.');
        }
        $row = $this->store($read, ['user_id' => $userId, 'submission_id' => $sub, 'question_id' => $questionId, 'stage' => $stage]);
        if ($row === null) {
            return self::no('The drawing could not be saved. Please try again later.');
        }
        if ($stage === 'answer' && $versions['now'] !== null) {
            $this->drop($versions['now']);
        }
        if ($stage !== 'answer') {
            $this->notifications->notifyTutors('to_mark', ($stage === 'late' ? 'A drawing arrived late: ' : 'A new try after your feedback: ') . $v['assessment']['title'],
                $stage === 'late' ? 'It waited on a device without internet. You decide whether it counts.' : 'A student has drawn an answer again.', '/studio/submissions/' . $sub . '#q' . $questionId);
        }

        return ['ok' => true, 'error' => '', 'id' => (int) $row['id'], 'stage' => $stage];
    }

    /** @param array{assessment: array<string, mixed>, state: string, submission: ?array<string, mixed>} $v */
    private function stage(array $v): string
    {
        $past = $v['submission'] !== null && $this->submissions->isPastDeadline((int) $v['submission']['id'], ExamService::GRACE_SECONDS);

        return DrawingRules::stage($v['assessment'], $v['submission'], $past, ExamService::resultsVisible($v['assessment']), $v['state'] === 'missed' || $v['assessment']['status'] === 'closed');
    }

    /** The student takes a drawing out of an answer that is not marked yet. @return string error */
    public function removeAnswer(int $id, int $userId): string
    {
        $row = $this->drawings->find($id);
        if ($row === null) {
            return '';                      // already gone: the same tap twice
        }
        if ((int) $row['user_id'] !== $userId || $row['submission_id'] === null) {
            return 'This drawing is not yours to remove.';
        }
        $sub = $this->submissions->find((int) $row['submission_id']);
        $v = $sub === null ? null : $this->exams->forStudent((int) $sub['assessment_id'], $userId);
        if ($row['stage'] !== 'answer' || $v === null || $this->stage($v) !== 'answer') {
            return 'This answer can no longer be changed.';
        }
        $this->drop($row);

        return '';
    }

    /** @return array<int, array{now: ?array<string, mixed>, later: list<array<string, mixed>>}> question id => versions */
    public function forSubmission(int $submissionId): array
    {
        $by = [];
        foreach ($this->drawings->where(['submission_id' => $submissionId]) as $d) {
            $by[(int) $d['question_id']][] = $d;
        }

        return array_map(DrawingRules::versions(...), $by);
    }

    /** May a drawing in this attempt still be changed, or a new version be sent? @return string answer | late | revision | '' */
    public function stageOf(int $assessmentId, int $userId): string
    {
        $v = $this->exams->forStudent($assessmentId, $userId);

        return $v === null ? '' : $this->stage($v);
    }

    /* ---------- Questions under a lesson or notes ---------- */

    /** @param array<string, mixed> $read from read(); the comment was just posted by this person @return bool */
    public function addToComment(int $commentId, int $userId, array $read): bool
    {
        return $read['error'] === '' && $this->store($read, ['user_id' => $userId, 'comment_id' => $commentId]) !== null;
    }

    /* ---------- Entry quiz ---------- */

    /** @param array<string, mixed> $app @param array<string, mixed> $read @return array{ok: bool, error: string, id: ?int, stage: string} */
    public function saveQuiz(array $app, int $questionId, array $read): array
    {
        if ($read['error'] !== '') {
            return self::no($read['error']);
        }
        if ($app['quiz_started_at'] === null || $app['quiz_finished_at'] !== null || !$this->drawings->quizAllows((int) $app['id'], $questionId)) {
            return self::no('This quiz is finished, so the drawing was not added.');
        }
        $old = $this->drawings->where(['application_id' => (int) $app['id'], 'entry_question_id' => $questionId]);
        foreach ($old as $o) {
            if ($read['key'] !== null && ($this->drawings->byKey($read['key'])['id'] ?? null) === $o['id']) {
                return ['ok' => true, 'error' => '', 'id' => (int) $o['id'], 'stage' => 'answer'];
            }
        }
        $row = $this->store($read, ['application_id' => (int) $app['id'], 'entry_question_id' => $questionId]);
        if ($row === null) {
            return self::no('The drawing could not be saved. Please go on with the quiz.');
        }
        array_walk($old, fn (array $o) => $this->drop($o));

        return ['ok' => true, 'error' => '', 'id' => (int) $row['id'], 'stage' => 'answer'];
    }

    /** @param array<string, mixed> $app @return string error */
    public function removeQuiz(array $app, int $id): string
    {
        $row = $this->drawings->find($id);
        if ($row !== null && ((int) $row['application_id'] !== (int) $app['id'] || $app['quiz_finished_at'] !== null)) {
            return 'This drawing can no longer be changed.';
        }
        if ($row !== null) {
            $this->drop($row);
        }

        return '';
    }

    /** @return array<int, array<string, mixed>> question id => drawing */
    public function forApplication(int $applicationId): array
    {
        $out = [];
        foreach ($this->drawings->where(['application_id' => $applicationId]) as $d) {
            $out[(int) $d['entry_question_id']] = $d;
        }

        return $out;
    }

    /* ---------- The tutor's layer ---------- */

    /** @param array<string, mixed> $read @return string error */
    public function saveMarks(int $submissionId, int $id, int $tutorId, array $read): string
    {
        $row = $this->drawings->find($id);
        if ($row === null || (int) $row['submission_id'] !== $submissionId) {
            return 'The student has changed this drawing. Open the page again to see the new one.';
        }
        if ($read['error'] !== '' || $read['picture']['mime'] !== 'image/png') {
            return 'Your writing could not be saved. Please try again.';
        }
        $path = $this->files->keep($read['picture']);
        if ($path === null) {
            return 'Your writing could not be saved. Please try again later.';
        }
        $this->drawings->saveMarks($id, $tutorId, $path, strlen($read['picture']['bytes']), $read['strokes']);
        $this->files->drop($row['marks_path']);

        return '';
    }

    public function clearMarks(int $submissionId, int $id): void
    {
        $row = $this->drawings->find($id);
        if ($row !== null && (int) $row['submission_id'] === $submissionId) {
            $this->drawings->deleteMarks($id);
            $this->files->drop($row['marks_path']);
        }
    }

    /* ---------- Opening ---------- */

    /**
     * A drawing this person may open. A student sees their own, and those in questions they can read; the tutor's writing
     * reaches the student together with the marks, not before.
     * @param callable(string): bool $teaches
     * @param callable(string, int): bool $inDiscussion may they take part in the discussion on this lesson or these notes?
     * @return array<string, mixed>|null
     */
    public function open(int $id, int $userId, string $role, callable $teaches, callable $inDiscussion): ?array
    {
        $row = $this->drawings->find($id);
        if ($row === null) {
            return null;
        }
        if ($role === 'tutor' || ($role === 'team' && $row['application_id'] === null && $teaches($this->drawings->subject($id)))) {
            return $row;
        }
        if ($row['comment_id'] !== null) {
            $c = $this->drawings->comment((int) $row['comment_id']);

            return $c !== null && $c['status'] === 'visible' && $inDiscussion((string) $c['target_type'], (int) $c['target_id']) ? $row : null;
        }
        if ($row['user_id'] === null || (int) $row['user_id'] !== $userId) {
            return null;
        }
        if ($row['marks_path'] !== null && !$this->marksVisible($row)) {
            $row['marks_path'] = null;
        }

        return $row;
    }

    /** @param array<string, mixed> $row */
    private function marksVisible(array $row): bool
    {
        $sub = $this->submissions->find((int) $row['submission_id']);
        $a = $sub === null ? null : $this->assessments->find((int) $sub['assessment_id']);

        return $a !== null && $sub['status'] === 'marked' && ExamService::resultsVisible($a);
    }

    /** @return array<string, mixed>|null an applicant's own drawing, or (for the admin) any drawing of that application */
    public function ofApplication(int $id, int $applicationId): ?array
    {
        $row = $this->drawings->find($id);

        return $row !== null && $row['application_id'] !== null && (int) $row['application_id'] === $applicationId ? $row : null;
    }

    /** @param array<string, mixed> $row */
    public function file(array $row, bool $marks = false): ?string
    {
        $path = $marks ? $row['marks_path'] : $row['file_path'];

        return $path === null ? null : $this->files->path((string) $path);
    }

    /** The strokes, as JSON text ("[]" when only a picture was kept). */
    public function strokes(int $id, bool $marks = false): string
    {
        return ($marks ? $this->drawings->markStrokes($id) : $this->drawings->strokes($id)) ?? '[]';
    }
}
