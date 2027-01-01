<?php

declare(strict_types=1);

namespace SmartCircle\Application\Assessments;

use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Data\Repositories\QuestionSectionRepository;

/** Sections of the question bank, and adding a whole section of questions at once. */
final class QuestionSectionService
{
    public function __construct(
        private readonly QuestionSectionRepository $sections,
        private readonly AssessmentService $assessments,
        private readonly TopicService $topics,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->sections->find($id);
    }

    /** @return list<array{id: int, label: string}> */
    public function optionsFor(int $form, string $subject): array
    {
        return array_map(static fn (array $s): array => ['id' => (int) $s['id'], 'label' => self::label($s)], $this->sections->forFormSubject($form, $subject));
    }

    /** "Section A: Mechanics" @param array<string, mixed> $s */
    public static function label(array $s): string
    {
        return (($s['number'] ?? '') !== '' && $s['number'] !== null ? 'Section ' . $s['number'] . ': ' : '') . $s['title'];
    }

    /** @return array<string, string> errors */
    public function update(int $id, string $number, string $title, string $instructions): array
    {
        $s = self::clean(['form' => 1, 'subject' => '', 'section_number' => $number, 'section_title' => $title, 'section_instructions' => $instructions]);
        if ($s['title'] === '') {
            return ['section_title' => 'Give the section a title.'];
        }
        $this->sections->update($id, $s['number'], $s['title'], $s['instructions']);

        return [];
    }

    public function delete(int $id): void
    {
        $this->sections->delete($id);
    }

    /**
     * Which section was chosen in a form: none, one from the bank, or a new one.
     * @param array<string, mixed> $in form, subject, section_id ('', an id or 'new'), section_number, section_title, section_instructions
     * @return array{errors: array<string, string>, id: ?int, new: array{form: int, subject: string, number: string, title: string, instructions: string}|null}
     */
    public function choose(array $in): array
    {
        $choice = (string) ($in['section_id'] ?? '');
        $none = ['errors' => [], 'id' => null, 'new' => null];
        if ($choice === 'new') {
            $new = self::clean($in);

            return $new['title'] === '' ? ['errors' => ['section_title' => 'Give the section a title, e.g. Mechanics.']] + $none : ['new' => $new] + $none;
        }
        if ((int) $choice === 0) {
            return $none;
        }
        $s = $this->sections->find((int) $choice);

        return $s === null || (int) $s['form'] !== (int) ($in['form'] ?? 0) || $s['subject'] !== ($in['subject'] ?? '')
            ? ['errors' => ['section_id' => 'Choose a section from the same form and subject.']] + $none
            : ['id' => (int) $s['id']] + $none;
    }

    /** Saves the section of one question. @param array{id: ?int, new: ?array<string, mixed>} $choice from choose() */
    public function assign(int $questionId, array $choice, int $userId): ?int
    {
        $id = $choice['new'] !== null ? $this->sections->create($choice['new'], $userId) : $choice['id'];
        $q = $this->assessments->question($questionId);
        if ($id !== null || ($q['section_id'] ?? null) !== null) {
            $this->sections->assign($questionId, $id);
        }

        return $id;
    }

    /**
     * Reads the questions typed in one editor and checks each of them.
     * @param array<string, mixed> $in form, subject, topic_id, section fields, questions (the text),
     *        marks, own, real (lists by question number, from the preview)
     * @return array{errors: array<string, string>, items: list<array{fields: array<string, mixed>, clean: array<string, mixed>, errors: array<string, string>}>, section: array<string, mixed>}
     */
    public function preview(array $in, ?int $assessmentId = null): array
    {
        $section = $this->choose($in);
        $errors = $section['errors'];
        $topic = (int) ($in['topic_id'] ?? 0);
        if ($topic > 0 && !$this->topics->matches($topic, (int) $in['form'], (string) $in['subject'])) {
            $errors['topic_id'] = 'Choose a topic from the same form and subject (or none).';
        }
        if ($assessmentId !== null && ($e = $this->assessments->cannotAdd($assessmentId, (int) $in['form'], (string) $in['subject'])) !== '') {
            $errors['questions'] = $e;
        }
        $items = [];
        foreach (QuestionBatch::parse((string) ($in['questions'] ?? '')) as $i => $q) {
            if (in_array((string) $i, array_map('strval', (array) ($in['own'] ?? [])), true)) {
                $q['type'] = 'short_text';
            }
            $fields = ['form' => $in['form'], 'subject' => $in['subject'], 'topic_id' => $topic, 'marks' => $in['marks'][$i] ?? $q['marks'],
                'is_application' => in_array((string) $i, array_map('strval', (array) ($in['real'] ?? [])), true) ? '1' : ''] + $q;
            $v = QuestionForm::validate($fields);
            if ($q['answer_text'] === '' && $q['type'] !== 'mcq') {
                $v['errors']['answer'] = 'Type the answer on its own line, after A:';
            } elseif ($q['type'] === 'mcq' && isset($v['errors']['correct'])) {
                $v['errors']['correct'] = 'Say which choice is right: A: b';
            }
            $items[] = ['fields' => $fields, 'clean' => $v['clean'], 'errors' => array_diff_key($v['errors'], ['form' => 1, 'subject' => 1])];
        }
        if ($items === [] && !isset($errors['questions'])) {
            $errors['questions'] = 'Type or paste at least one question. Start each with Q: and its answer with A:';
        } elseif (count($items) > QuestionBatch::MAX) {
            $errors['questions'] = 'That is more than ' . QuestionBatch::MAX . ' questions. Save them in two parts.';
        }

        return ['errors' => $errors, 'items' => $items, 'section' => $section];
    }

    /**
     * Saves the section and all its questions, or nothing.
     * @param array<string, mixed> $in as for preview()
     * @return array{saved: ?int, section: ?int, preview: array<string, mixed>} saved: how many, or null when something must be put right
     */
    public function commit(array $in, ?int $assessmentId, int $userId): array
    {
        $p = $this->preview($in, $assessmentId);
        if ($p['errors'] !== [] || array_filter($p['items'], static fn (array $i): bool => $i['errors'] !== []) !== []) {
            return ['saved' => null, 'section' => null, 'preview' => $p];
        }
        $id = $this->sections->saveAll($p['section']['new'], $p['section']['id'], array_column($p['items'], 'clean'), $assessmentId, $userId);

        return ['saved' => count($p['items']), 'section' => $id, 'preview' => $p];
    }

    /** @param array<string, mixed> $in @return array{form: int, subject: string, number: string, title: string, instructions: string} */
    private static function clean(array $in): array
    {
        $line = static fn (string $k, int $max): string => mb_substr(trim((string) preg_replace('/\s+/u', ' ', (string) ($in[$k] ?? ''))), 0, $max);

        return ['form' => (int) $in['form'], 'subject' => (string) $in['subject'],
            // "Section A:" typed whole becomes "A": the word is added when it is shown.
            'number' => mb_substr(trim((string) preg_replace('/^section\b/i', '', $line('section_number', 40)), ' :.'), 0, 20),
            'title' => $line('section_title', 200),
            'instructions' => mb_substr(trim(str_replace("\r\n", "\n", (string) ($in['section_instructions'] ?? ''))), 0, 5000)];
    }
}
