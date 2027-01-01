<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

use SmartCircle\Application\Assessments\AssessmentService;
use SmartCircle\Application\Assessments\Attempt;
use SmartCircle\Application\Assessments\ExamService;
use SmartCircle\Application\Booklets\BookletService;
use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Data\Repositories\AssessmentRepository;
use SmartCircle\Data\Repositories\NoteRepository;
use SmartCircle\Data\Repositories\StudentRepository;
use SmartCircle\Data\Repositories\SubmissionRepository;
use SmartCircle\Data\Repositories\TopicRepository;
use SmartCircle\Support\Subjects;
use SmartCircle\Support\UploadedFile;

/**
 * Notes and slides with checkpoint exercises.
 *  - Notes are blocks in order: text (simple markup), images (slides, diagrams) and checkpoints.
 *  - A student reads up to the first checkpoint they have not submitted; everything after it is
 *    never sent to their device. Submitting opens the next part (marking can come later).
 *  - The honesty rule applies: notes open once the student's school has taught their topic.
 */
final class NoteService
{
    public const KINDS = ['notes' => 'Written notes', 'slides' => 'Slides'];
    public const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
    /** Where a picture or drawing sits; text and equations are laid out by NoteMarkup. */
    public const ALIGN = ['center' => 'Centre', 'left' => 'Left (text beside it)', 'right' => 'Right (text beside it)'];

    public function __construct(
        private readonly NoteRepository $notes,
        private readonly AssessmentRepository $assessments,
        private readonly SubmissionRepository $submissions,
        private readonly TopicRepository $topics,
        private readonly StudentRepository $students,
        private readonly AccessService $access,
        private readonly ExamService $exams,
        private readonly NotificationService $notifications,
        private readonly string $storageRoot,
        private readonly ?BookletService $booklets = null,
        private readonly bool $indexed = false,
    ) {
    }

    /* ---------- Tutor ---------- */

    /**
     * @param array<string, mixed> $in kind, title, form, subject, topic_id, summary
     * @return array{errors: array<string, string>, clean: array<string, mixed>}
     */
    public function validate(array $in): array
    {
        $kind = (string) ($in['kind'] ?? 'notes');
        $title = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['title'] ?? '')));
        $form = (int) ($in['form'] ?? 0);
        $subject = (string) ($in['subject'] ?? '');
        $topicId = (int) ($in['topic_id'] ?? 0);
        $errors = [];
        if (!isset(self::KINDS[$kind])) {
            $errors['kind'] = 'Choose notes or slides.';
        }
        if (mb_strlen($title) < 3 || mb_strlen($title) > 200) {
            $errors['title'] = 'Give it a title (3–200 characters).';
        }
        if ($form < 1 || $form > 4) {
            $errors['form'] = 'Choose the form.';
        }
        if (!isset(Subjects::NAMES[$subject])) {
            $errors['subject'] = 'Choose the subject.';
        }
        $topic = $topicId > 0 ? $this->topics->find($topicId) : null;
        if ($topic === null || (int) $topic['form'] !== $form || $topic['subject'] !== $subject) {
            $errors['topic_id'] = 'Choose the topic (from the same form and subject). Students get these notes once their school has taught it.';
        }

        return ['errors' => $errors, 'clean' => [
            'kind' => $kind, 'title' => $title, 'form' => $form, 'subject' => $subject, 'topic_id' => $topicId,
            'summary' => trim((string) ($in['summary'] ?? '')) ?: null,
        ]];
    }

    /** @return array{errors: array<string, string>, id: ?int} */
    public function save(?int $id, array $input, int $tutorId): array
    {
        $v = $this->validate($input);
        if ($v['errors'] !== []) {
            return ['errors' => $v['errors'], 'id' => null];
        }
        if ($id === null) {
            return ['errors' => [], 'id' => $this->notes->create($v['clean'], $tutorId)];
        }
        $current = $this->notes->find($id);
        $hasCheckpoints = array_filter($this->notes->blocks($id), static fn (array $b): bool => $b['type'] === 'checkpoint') !== [];
        if ($current !== null && $hasCheckpoints && ((int) $current['form'] !== $v['clean']['form'] || $current['subject'] !== $v['clean']['subject'])) {
            return ['errors' => ['form' => 'Remove the checkpoints first to change the form or subject.'], 'id' => null];
        }
        if ($current !== null && $v['clean']['summary'] === null && $current['summary'] !== null && $current['status'] === 'published' && (int) $current['in_library'] === 1) {
            return ['errors' => ['summary' => 'These notes are open to everyone, so they need a short summary.'], 'id' => null];
        }
        $this->notes->update($id, $v['clean']);

        return ['errors' => [], 'id' => $id];
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->notes->all();
    }

    /**
     * Every note with its sections, for the lesson board's picker.
     * @return list<array{note: array<string, mixed>, sections: list<array{title: string, search: string, blocks: list<array<string, mixed>>}>}>
     */
    public function allSections(): array
    {
        $blocks = [];
        foreach ($this->notes->readableBlocks() as $b) {
            $blocks[(int) $b['note_id']][] = $b;
        }

        return array_map(static fn (array $n): array => ['note' => $n, 'sections' => NoteSections::of($blocks[(int) $n['id']] ?? [])], $this->notes->all());
    }

    /**
     * Sections anywhere in the notes that hold all the words: note id => section numbers. With full_text_search the database's index finds them.
     * @return array<int, list<int>>
     */
    public function searchSections(string $text): array
    {
        $hits = array_flip($this->notes->searchBlocks(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [], $this->indexed));
        $out = [];
        foreach ($hits === [] ? [] : $this->allSections() as ['note' => $n, 'sections' => $sections]) {
            foreach ($sections as $i => $s) {
                if (array_intersect_key($hits, array_flip(array_map('intval', array_column($s['blocks'], 'id')))) !== []) {
                    $out[(int) $n['id']][] = $i;
                }
            }
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->notes->find($id);
    }

    /**
     * Blocks for the editor, each checkpoint with its question count.
     * @return list<array<string, mixed>>
     */
    public function blocksForEditor(int $noteId): array
    {
        $out = [];
        $n = 0;
        foreach ($this->notes->blocks($noteId) as $b) {
            if ($b['type'] === 'checkpoint') {
                $b['number'] = ++$n;
                $b['questions'] = $b['assessment_id'] !== null ? count($this->assessments->questions((int) $b['assessment_id'])) : 0;
                $b['answered'] = $b['assessment_id'] !== null ? count($this->submissions->forAssessment((int) $b['assessment_id'])) : 0;
            }
            $out[] = $b;
        }

        return $out;
    }

    /** @param int|null $after put it after this part; 0 = first; null = last */
    public function addText(int $noteId, string $body, ?int $after = null): string
    {
        $body = trim(str_replace("\r\n", "\n", $body), "\n\r");
        if (trim($body) === '') {
            return 'Write something first.';
        }
        $this->place($noteId, $this->notes->addBlock($noteId, 'text', mb_substr($body, 0, 60000)), $after);

        return '';
    }

    public function addImage(int $noteId, ?UploadedFile $file, string $caption, string $align = 'center', string $alt = '', ?int $after = null): string
    {
        if ($file === null || !$file->ok()) {
            return 'The picture did not upload. Try again, or use a smaller picture.';
        }
        if ($file->size > self::MAX_IMAGE_BYTES) {
            return 'The picture is too large (maximum 5 MB). Export the slide at a smaller size.';
        }
        $mime = $file->mime();
        if (!isset(self::IMAGE_TYPES[$mime])) {
            return 'Use a JPG, PNG or WebP picture (export slides as pictures).';
        }
        $relative = 'uploads/notes/' . $noteId . '/' . bin2hex(random_bytes(8)) . '.' . self::IMAGE_TYPES[$mime];
        if (!$file->moveTo($this->storageRoot . '/' . $relative)) {
            return 'The picture could not be saved. Please try again.';
        }
        $block = $this->notes->addBlock($noteId, 'image', mb_substr(trim($caption), 0, 500) ?: null, $relative, null, false, isset(self::ALIGN[$align]) ? $align : 'center');
        $this->notes->setAlt($block, mb_substr(trim($alt), 0, 300) ?: null);
        $this->place($noteId, $block, $after);

        return '';
    }

    /** A picture taken out of a document. @return bool false when it is not a picture we can show */
    public function addImageData(int $noteId, string $data, string $ext, string $caption, string $alt = ''): bool
    {
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($data);
        $relative = 'uploads/notes/' . $noteId . '/' . bin2hex(random_bytes(8)) . '.' . (self::IMAGE_TYPES[$mime] ?? $ext);
        $path = $this->storageRoot . '/' . $relative;
        if (!isset(self::IMAGE_TYPES[$mime]) || strlen($data) > self::MAX_IMAGE_BYTES
            || (!is_dir(dirname($path)) && !mkdir(dirname($path), 0755, true) && !is_dir(dirname($path)))
            || file_put_contents($path, $data) === false) {
            return false;
        }
        $block = $this->notes->addBlock($noteId, 'image', mb_substr(trim($caption), 0, 500) ?: null, $relative);
        if (trim($alt) !== '') {
            $this->notes->setAlt($block, mb_substr(trim($alt), 0, 300));
        }

        return true;
    }

    /** Moves a new part to where it was asked for. */
    private function place(int $noteId, int $blockId, ?int $after): void
    {
        if ($after === null) {
            return;
        }
        $ids = array_values(array_diff($this->ids($noteId), [$blockId]));
        $at = $after === 0 ? 0 : array_search($after, $ids, true);
        if ($at !== false) {
            array_splice($ids, $after === 0 ? 0 : $at + 1, 0, [$blockId]);
            $this->notes->setOrder($ids);
        }
    }

    /**
     * Saves a new order for all parts at once.
     * @param list<int> $ids every part of these notes, in the new order
     * @return string error
     */
    public function reorder(int $noteId, array $ids): string
    {
        $now = $this->ids($noteId);
        $sorted = $ids;
        sort($now);
        sort($sorted);
        if ($now !== $sorted) {
            return 'These notes were changed somewhere else, so the new order was not saved. Reload the page and try again.';
        }
        $this->notes->setOrder($ids);

        return '';
    }

    /** @return list<int> */
    private function ids(int $noteId): array
    {
        return array_map(static fn (array $b): int => (int) $b['id'], $this->notes->blocks($noteId));
    }

    /** The newest part (after adding one). */
    public function newestBlock(int $noteId): ?int
    {
        return ($ids = $this->ids($noteId)) === [] ? null : max($ids);
    }

    /** @return string error ('' when saved) */
    public function setAlign(int $noteId, int $blockId, string $align): string
    {
        $b = $this->notes->block($blockId);
        if ($b === null || (int) $b['note_id'] !== $noteId || $b['type'] !== 'image' || !isset(self::ALIGN[$align])) {
            return 'That picture was not found.';
        }
        $this->notes->setAlign($blockId, $align);

        return '';
    }

    /** A checkpoint exercise; questions are then added from the bank in the exercise builder. */
    public function addCheckpoint(int $noteId, bool $final, int $tutorId, ?int $after = null): int
    {
        $note = $this->notes->find($noteId) ?? throw new \RuntimeException('Note not found');
        $count = count(array_filter($this->notes->blocks($noteId), static fn (array $b): bool => $b['type'] === 'checkpoint'));
        $title = ($final ? 'End of unit exercise' : 'Checkpoint ' . ($count + 1)) . ': ' . $note['title'];
        $assessmentId = $this->assessments->createForNote($noteId, mb_substr($title, 0, 200), (int) $note['form'], (string) $note['subject'], $tutorId);
        if ($note['status'] === 'published') {
            $this->assessments->setStatus($assessmentId, 'published');
        }
        $this->place($noteId, $this->notes->addBlock($noteId, 'checkpoint', null, null, $assessmentId, $final), $after);

        return $assessmentId;
    }

    public function updateBlock(int $noteId, int $blockId, string $body, ?string $alt = null): string
    {
        $b = $this->notes->block($blockId);
        if ($b === null || (int) $b['note_id'] !== $noteId || $b['type'] === 'checkpoint') {
            return 'That part cannot be edited here.';
        }
        $body = trim(str_replace("\r\n", "\n", $body), "\n\r");
        if ($b['type'] === 'text' && trim($body) === '') {
            return 'Write something, or delete this part.';
        }
        $this->notes->updateBody($blockId, $body === '' ? null : mb_substr($body, 0, $b['type'] === 'image' ? 500 : 60000));
        if ($b['type'] === 'image' && $alt !== null) {
            $this->notes->setAlt($blockId, mb_substr(trim($alt), 0, 300) ?: null);
        }

        return '';
    }

    /**
     * Saves the words of one slide into the notes it comes from.
     * @param string $seen what the section was when the writer opened the slide (textVersion)
     */
    public function updateSlide(int $noteId, int $blockId, int $from, int $to, string $seen, string $words): string
    {
        $b = $this->notes->block($blockId);
        if ($b === null || (int) $b['note_id'] !== $noteId || $b['type'] !== 'text' || $from < 0 || $to < $from) {
            return 'That slide was not found.';
        }
        if (!hash_equals(self::textVersion((string) $b['body']), $seen)) {
            return 'These notes were changed somewhere else, so your slide was not saved. Copy your words, reload the page and try again.';
        }

        return $this->updateBlock($noteId, $blockId, NoteSlides::replace((string) $b['body'], $from, $to, $words));
    }

    public static function textVersion(string $body): string
    {
        return substr(hash('sha256', $body), 0, 16);
    }

    /** Notes become slides, or slides become notes: the text and pictures stay the same, only the first view changes. */
    public function setKind(int $noteId, string $kind): void
    {
        if (isset(self::KINDS[$kind])) {
            $this->notes->setKind($noteId, $kind);
        }
    }

    public function deleteBlock(int $noteId, int $blockId): string
    {
        $b = $this->notes->block($blockId);
        if ($b === null || (int) $b['note_id'] !== $noteId) {
            return 'Not found.';
        }
        if ($b['type'] === 'checkpoint' && $b['assessment_id'] !== null) {
            if ($this->submissions->forAssessment((int) $b['assessment_id']) !== []) {
                return 'Students have answered this checkpoint, so it cannot be deleted.';
            }
            $this->assessments->delete((int) $b['assessment_id']);
        }
        if ($b['image_path'] !== null) {
            @unlink($this->storageRoot . '/' . $b['image_path']);
        }
        $this->notes->deleteBlock($blockId);

        return '';
    }

    public function moveBlock(int $noteId, int $blockId, int $direction): void
    {
        $this->notes->moveBlock($noteId, $blockId, $direction < 0 ? -1 : 1);
    }

    /** Publish the notes and their checkpoints, and tell the students who can read them (unless someone else tells them). */
    public function publish(int $noteId, bool $tell = true): string
    {
        $note = $this->notes->find($noteId);
        if ($note === null) {
            return 'Not found.';
        }
        $blocks = $this->notes->blocks($noteId);
        if (array_filter($blocks, static fn (array $b): bool => $b['type'] !== 'checkpoint') === []) {
            return 'Add some notes or slides before publishing.';
        }
        foreach ($blocks as $b) {
            if ($b['type'] === 'checkpoint' && ($b['assessment_id'] === null || $this->assessments->questions((int) $b['assessment_id']) === [])) {
                return 'Every checkpoint needs at least one question. Open it and add questions from the bank.';
            }
        }
        if ((int) ($note['in_library'] ?? 0) === 1 && ($missing = $this->booklets?->missingForEveryone($noteId) ?? '') !== '') {
            return $missing;
        }
        $this->notes->setStatus($noteId, 'published');
        $this->assessments->setStatusForNote($noteId, 'published');
        if ($tell) {
            $this->notifications->notify($this->readers($note), 'notes_published', 'New ' . ($note['kind'] === 'slides' ? 'slides' : 'notes') . ': ' . $note['title'],
                'Read them and do the exercises as you go.', '/notes/' . $noteId);
        }

        return '';
    }

    /** One message for many new notes: each student hears about those they can open. @param list<int> $noteIds */
    public function tellReaders(array $noteIds): void
    {
        $count = [];
        foreach ($noteIds as $id) {
            foreach (($note = $this->notes->find($id)) !== null ? $this->readers($note) : [] as $student) {
                $count[$student] = ($count[$student] ?? 0) + 1;
            }
        }
        foreach (array_unique($count) as $n) {
            $this->notifications->notify(array_keys($count, $n, true), 'notes_published', $n === 1 ? 'A new set of notes is open to you' : $n . ' new sets of notes are open to you',
                'Read them and do the exercises as you go.', '/notes');
        }
    }

    /** Students of the form and subject whose school has taught the topic. @param array<string, mixed> $note @return list<int> */
    private function readers(array $note): array
    {
        $readers = [];
        foreach ($this->access->allStudents() as $s) {
            if ((int) $s['form'] === (int) $note['form'] && in_array($note['subject'], Subjects::forTrack((string) $s['track']), true)) {
                $decide = $this->access->forStudent((int) $s['user_id']);
                if ($decide !== null && $decide((int) $note['topic_id'])['open']) {
                    $readers[] = (int) $s['user_id'];
                }
            }
        }

        return $readers;
    }

    public function unpublish(int $noteId): void
    {
        $this->notes->setStatus($noteId, 'draft');
        $this->assessments->setStatusForNote($noteId, 'draft');
    }

    public function delete(int $noteId): string
    {
        foreach ($this->notes->blocks($noteId) as $b) {
            if ($b['assessment_id'] !== null && $this->submissions->forAssessment((int) $b['assessment_id']) !== []) {
                return 'Students have answered its exercises. Unpublish it instead.';
            }
        }
        foreach ($this->notes->blocks($noteId) as $b) {
            if ($b['image_path'] !== null) {
                @unlink($this->storageRoot . '/' . $b['image_path']);
            }
        }
        $this->booklets?->forget($noteId);
        $this->notes->delete($noteId);

        return '';
    }

    /* ---------- Students ---------- */

    /**
     * Published notes for the student's form and subjects, with access and progress.
     * @return list<array<string, mixed>>
     */
    public function listFor(int $userId): array
    {
        $profile = $this->access->withRevision($this->students->profile($userId));
        $decide = $this->access->forStudent($userId);
        if ($profile === null || $decide === null) {
            return [];
        }
        $out = [];
        $notes = [];
        $done = $this->notes->exercisesDone($userId);
        foreach ($profile['forms'] as $form) {
            array_push($notes, ...$this->notes->publishedForForm((int) $form));
        }
        foreach ($notes as $n) {
            if (!in_array($n['subject'], Subjects::forTrack((string) $profile['track']), true)) {
                continue;
            }
            $n['access'] = $decide((int) $n['topic_id']);
            $n['done'] = $done[(int) $n['id']] ?? 0;
            $out[] = $n;
        }

        return $out;
    }

    /**
     * What the student may see: blocks up to and including the first checkpoint they have not
     * submitted. Later blocks are not returned at all.
     * @param array<int, string> $checkpointStates assessment id => submitted | open
     * @param list<array<string, mixed>> $blocks
     * @return array{visible: list<array<string, mixed>>, hidden: int, active: ?int}
     */
    public static function gate(array $blocks, array $checkpointStates): array
    {
        $visible = [];
        foreach ($blocks as $i => $b) {
            $visible[] = $b;
            if ($b['type'] === 'checkpoint' && ($checkpointStates[(int) $b['assessment_id']] ?? 'open') !== 'submitted') {
                return ['visible' => $visible, 'hidden' => count($blocks) - $i - 1, 'active' => (int) $b['id']];
            }
        }

        return ['visible' => $visible, 'hidden' => 0, 'active' => null];
    }

    /**
     * The reader for one student, or null if the notes are not theirs to see.
     * @return array<string, mixed>|null
     */
    public function read(int $noteId, int $userId): ?array
    {
        $note = null;
        foreach ($this->listFor($userId) as $n) {
            if ((int) $n['id'] === $noteId) {
                $note = $n;
            }
        }
        if ($note === null) {
            return null;
        }
        if (!$note['access']['open']) {
            return ['note' => $note, 'locked' => true];
        }
        $blocks = $this->notes->blocks($noteId);
        $states = [];
        $checkpoints = [];
        foreach ($blocks as $b) {
            if ($b['type'] === 'checkpoint' && $b['assessment_id'] !== null) {
                $aid = (int) $b['assessment_id'];
                $view = $this->exams->forStudent($aid, $userId);
                $states[$aid] = $view !== null && self::submitted($view['submission']) ? 'submitted' : 'open';
                $checkpoints[$aid] = $view;
            }
        }
        $gate = self::gate($blocks, $states);
        foreach ($gate['visible'] as &$b) {
            if ($b['type'] === 'checkpoint' && $b['assessment_id'] !== null) {
                $aid = (int) $b['assessment_id'];
                $b['view'] = $checkpoints[$aid];
                $b['state'] = $states[$aid];
                if (($b['view']['state'] ?? '') === 'results') {
                    $b['result'] = $this->exams->result($aid, $userId);
                }
                if ($states[$aid] !== 'submitted') {
                    // The exercise itself, without answers (the exam engine hides them).
                    $this->exams->start($aid, $userId);
                    $b['attempt'] = $this->exams->attempt($aid, $userId);
                }
            }
        }
        unset($b);

        return ['note' => $note, 'locked' => false, 'blocks' => $gate['visible'], 'hidden' => $gate['hidden'],
            'total_checkpoints' => count($checkpoints), 'done' => count(array_filter($states, static fn (string $s): bool => $s === 'submitted'))];
    }

    /**
     * Submit the checkpoint the student is on (no skipping ahead, and no empty answers).
     * @param array<string, mixed> $answers
     * @return array{error: string, state: ?string, missing?: int} missing: the first question without a try
     */
    public function submitCheckpoint(int $noteId, int $blockId, int $userId, array $answers): array
    {
        $r = $this->read($noteId, $userId);
        if ($r === null || $r['locked']) {
            return ['error' => 'These notes are not open to you.', 'state' => null];
        }
        $active = null;
        foreach ($r['blocks'] as $b) {
            if ((int) $b['id'] === $blockId && $b['type'] === 'checkpoint' && $b['state'] !== 'submitted') {
                $active = $b;
            }
        }
        if ($active === null) {
            return ['error' => 'Finish the exercise you are on first.', 'state' => null];
        }
        $exercise = (int) $active['assessment_id'];
        $this->exams->save($exercise, $userId, $answers, false); // what they wrote is kept, whatever happens next
        $missing = $this->exams->withoutTry($exercise, $userId);
        if ($missing !== []) {
            return ['error' => Attempt::message($missing), 'state' => 'in_progress', 'missing' => (int) array_key_first($missing)];
        }
        $res = $this->exams->save($exercise, $userId, [], true);

        return ['error' => $res['error'], 'state' => $res['state']];
    }

    /** Absolute path of an image the viewer may see, or null. */
    public function imagePath(int $noteId, int $blockId, ?int $userId, bool $isTutor): ?string
    {
        $b = $this->notes->block($blockId);
        if ($b === null || (int) $b['note_id'] !== $noteId || $b['image_path'] === null) {
            return null;
        }
        if (!$isTutor) {
            $r = $userId !== null ? $this->read($noteId, $userId) : null;
            if ($r === null || $r['locked'] || !in_array($blockId, array_map(static fn (array $x): int => (int) $x['id'], $r['blocks']), true)) {
                return null;   // locked notes, or a slide after an unfinished checkpoint
            }
        }
        $path = $this->storageRoot . '/' . $b['image_path'];

        return is_file($path) ? $path : null;
    }

    /** @param array<string, mixed>|null $submission */
    private static function submitted(?array $submission): bool
    {
        return $submission !== null && $submission['status'] !== 'in_progress';
    }

    public static function kindLabel(string $kind): string
    {
        return AssessmentService::KINDS[$kind] ?? ($kind === 'note_check' ? 'Checkpoint in notes' : $kind);
    }
}
