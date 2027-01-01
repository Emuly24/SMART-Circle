<?php

declare(strict_types=1);

namespace SmartCircle\Application\Admissions;

use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Data\Repositories\EntryQuizRepository;
use SmartCircle\Support\Subjects;

/** The tutor's entry quiz questions: approve drafts, correct them, add more, switch them off. */
final class QuizBank
{
    /** Level 0 is primary school work, for Form 1 applicants. */
    public const LEVELS = [0 => 'Standard 8', 1 => 'Form 1', 2 => 'Form 2', 3 => 'Form 3', 4 => 'Form 4'];

    public function __construct(
        private readonly EntryQuizRepository $quiz,
        private readonly TopicService $topics,
    ) {
    }

    public function ready(): bool
    {
        return $this->quiz->ready();
    }

    /** @return array<int, array<string, array{asked: int, drafts: int}>> level => subject => numbers */
    public function counts(): array
    {
        $out = [];
        foreach (array_keys(self::LEVELS) as $level) {
            $out[$level] = array_fill_keys(array_keys(Subjects::NAMES), ['asked' => 0, 'drafts' => 0]);
        }
        foreach ($this->quiz->counts() as $c) {
            $out[(int) $c['form']][(string) $c['subject']] = ['asked' => (int) $c['asked'], 'drafts' => (int) $c['drafts']];
        }

        return $out;
    }

    public function drafts(): int
    {
        return $this->ready() ? (int) array_sum(array_map(static fn (array $c): int => (int) $c['drafts'], $this->quiz->counts())) : 0;
    }

    /** @return list<array<string, mixed>> */
    public function list(int $level, string $subject): array
    {
        return $this->quiz->forLevel($level, $subject);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->quiz->find($id);
    }

    /** @return list<array{id: int, form: int, subject: string, label: string}> */
    public function topicOptions(int $level, string $subject): array
    {
        return $level === 0 ? [] : $this->topics->optionsFor($level, $subject, true);
    }

    /**
     * @param array<string, mixed> $in
     * @return array{errors: array<string, string>, id: ?int}
     */
    public function save(?int $id, array $in): array
    {
        $text = static fn (string $k, int $max): string => mb_substr(trim((string) preg_replace('/[ \t]+/', ' ', (string) ($in[$k] ?? ''))), 0, $max);
        $level = (int) ($in['form'] ?? -1);
        $q = [
            'form' => $level,
            'subject' => (string) ($in['subject'] ?? ''),
            'topic_id' => $level === 0 ? null : (int) ($in['topic_id'] ?? 0),
            'question' => $text('question', 1000),
            'option_a' => $text('option_a', 255),
            'option_b' => $text('option_b', 255),
            'option_c' => $text('option_c', 255),
            'option_d' => $text('option_d', 255),
            'correct' => (string) ($in['correct'] ?? ''),
            'explanation' => $text('explanation', 1000),
            'is_active' => empty($in['is_active']) ? 0 : 1,
            'allow_drawing' => empty($in['allow_drawing']) ? 0 : 1,
        ];
        $errors = [];
        if (!isset(self::LEVELS[$level])) {
            $errors['form'] = 'Choose the level.';
        }
        if (!isset(Subjects::NAMES[$q['subject']])) {
            $errors['subject'] = 'Choose the subject.';
        }
        if ($errors === [] && $level > 0 && !$this->topics->matches((int) $q['topic_id'], $level, $q['subject'])) {
            $errors['topic_id'] = 'Choose the topic. The question is only asked when the class has covered it.';
        }
        if ($q['question'] === '') {
            $errors['question'] = 'Type the question.';
        }
        $options = [$q['option_a'], $q['option_b'], $q['option_c'], $q['option_d']];
        if (in_array('', $options, true)) {
            $errors['options'] = 'Fill in all four choices.';
        } elseif (count(array_unique($options)) < 4) {
            $errors['options'] = 'Two choices are the same.';
        }
        if (!in_array($q['correct'], ['a', 'b', 'c', 'd'], true)) {
            $errors['correct'] = 'Mark the right choice.';
        }
        if ($errors !== []) {
            return ['errors' => $errors, 'id' => null];
        }

        return ['errors' => [], 'id' => $this->quiz->save($id, $q)];
    }

    /** @param list<int> $ids */
    public function approve(array $ids): void
    {
        $this->quiz->approve($ids);
    }

    /** @return bool false when applicants have answered it (switch it off instead) */
    public function delete(int $id): bool
    {
        return $this->quiz->delete($id);
    }
}
