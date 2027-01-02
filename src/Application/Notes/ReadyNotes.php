<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

use SmartCircle\Application\Assessments\QuestionForm;
use SmartCircle\Application\Booklets\BookletService;
use SmartCircle\Application\Library\LibraryService;
use SmartCircle\Data\Repositories\AssessmentRepository;
use SmartCircle\Data\Repositories\NoteRepository;
use SmartCircle\Data\Repositories\QuestionRepository;
use SmartCircle\Data\Repositories\TopicRepository;

/**
 * Ready-made notes that come with the site (database/notes). A tutor looks at them and adds them with one button; from
 * then on they are ordinary notes: everyone reads the text and pictures in the free library, admitted students also
 * get the exercises, and the tutor changes what they like.
 */
final class ReadyNotes
{
    public const AUTHORS = 'The SMART Circle team';
    /** File name: form-subject-words.txt */
    private const KEY = '/^([1-4])-([a-z]+)-[a-z0-9-]+$/';

    public function __construct(
        private readonly string $dir,
        private readonly NoteRepository $notes,
        private readonly NoteService $service,
        private readonly TopicRepository $topics,
        private readonly AssessmentRepository $assessments,
        private readonly QuestionRepository $questions,
        private readonly BookletService $booklets,
        private readonly LibraryService $library,
    ) {
    }

    /**
     * Every set, with the notes made from it (if any) and its topic in this site's list.
     * @return list<array<string, mixed>> key, form, subject, title, topic, topic_id, summary, sections, pictures, exercises, questions, note_id, newer, work, practicals
     */
    public function all(): array
    {
        $made = $this->notes->readyKeys();
        $versions = $this->notes->readyVersions();
        $topics = [];
        $out = [];
        foreach (glob($this->dir . '/*.txt') ?: [] as $file) {
            $key = basename($file, '.txt');
            if (preg_match(self::KEY, $key, $m) !== 1) {
                continue;
            }
            $text = (string) file_get_contents($file);
            $n = ReadyNotesText::parse($text);
            $topics[$m[1] . $m[2]] ??= $this->topics->forFormSubject((int) $m[1], $m[2], true);
            $count = static fn (string $type): int => count(array_filter($n['parts'], static fn (array $p): bool => $p['type'] === $type));
            $out[] = ['key' => $key, 'form' => (int) $m[1], 'subject' => $m[2], 'title' => $n['title'], 'topic' => $n['topic'], 'summary' => $n['summary'],
                'topic_id' => self::topicId($topics[$m[1] . $m[2]], $n['topic']), 'sections' => $count('text'), 'pictures' => $count('picture'), 'exercises' => $count('exercise'),
                'questions' => array_sum(array_map(static fn (array $p): int => count($p['questions'] ?? []), $n['parts'])), 'note_id' => $made[$key] ?? null,
                'work' => array_column($n['work'], 'name'), 'practicals' => preg_match_all('/^# Practical: /m', $text),
                'newer' => self::newer($text, $made[$key] ?? null, $versions)];
        }

        return $out;
    }

    /** @return array<string, mixed>|null the whole set, to look at before adding it */
    public function find(string $key): ?array
    {
        $file = $this->dir . '/' . $key . '.txt';
        if (preg_match(self::KEY, $key, $m) !== 1 || !is_file($file)) {
            return null;
        }

        $text = (string) file_get_contents($file);
        $note = $this->notes->readyKeys()[$key] ?? null;

        return ['key' => $key, 'form' => (int) $m[1], 'subject' => $m[2], 'note_id' => $note, 'version' => self::version($text), 'newer' => self::newer($text, $note, $this->notes->readyVersions())]
            + ReadyNotesText::parse($text);
    }

    private static function version(string $text): string
    {
        return substr(sha1(str_replace("\r\n", "\n", $text)), 0, 8);
    }

    /** Was it added from an older text than the one the site has now? @param array<int, string>|null $versions */
    private static function newer(string $text, ?int $noteId, ?array $versions): bool
    {
        return $noteId !== null && $versions !== null && ($versions[$noteId] ?? '') !== self::version($text);
    }

    public function picture(string $name): ?string
    {
        $file = $this->dir . '/pictures/' . $name . '.png';

        return preg_match('/^[a-z0-9-]+$/', $name) === 1 && is_file($file) ? $file : null;
    }

    /** @param list<array<string, mixed>> $topics */
    private static function topicId(array $topics, string $title): ?int
    {
        foreach ($topics as $t) {
            if ($t['parent_id'] === null && mb_strtolower(trim((string) $t['title'])) === mb_strtolower($title)) {
                return (int) $t['id'];
            }
        }

        return null;
    }

    /**
     * Makes notes from one set: text, pictures, exercises with their questions, and the booklet's cover.
     * @return array{error: string, id: ?int}
     */
    public function add(string $key, int $userId): array
    {
        $set = $this->find($key);
        if ($set === null) {
            return ['error' => 'These notes were not found.', 'id' => null];
        }
        if ($set['note_id'] !== null) {
            return ['error' => '', 'id' => (int) $set['note_id']];
        }
        $topic = self::topicId($this->topics->forFormSubject($set['form'], $set['subject'], true), $set['topic']);
        if ($topic === null) {
            return ['error' => '“' . $set['title'] . '” needs the topic “' . $set['topic'] . '” in Form ' . $set['form'] . '. Add it under Topics, then try again.', 'id' => null];
        }
        $saved = $this->service->save(null, ['kind' => 'notes', 'title' => $set['title'], 'form' => $set['form'], 'subject' => $set['subject'], 'topic_id' => $topic, 'summary' => $set['summary']], $userId);
        $id = $saved['id'];
        if ($id === null) {
            return ['error' => (string) reset($saved['errors']), 'id' => null];
        }
        $error = $this->fill($id, $set, $topic, $userId);
        if ($error !== '') {
            return $this->undo($id, $error);
        }
        $this->booklets->save($id, ['summary' => $set['summary'], 'objectives' => implode("\n", $set['objectives']), 'authors' => self::AUTHORS], $userId);
        $this->notes->setReadyKey($id, $key, $set['version']); // last: half-made notes are not taken for finished ones

        return ['error' => '', 'id' => $id];
    }

    /**
     * Puts the new version of a set in the place of the one that was added: same page, same links, as open as it was.
     * The old text, with the exercises students have answered, goes into a draft; nothing is lost.
     * @return string error
     */
    public function renew(string $key, int $userId): string
    {
        $set = $this->find($key);
        $note = $set === null || $set['note_id'] === null ? null : $this->service->find((int) $set['note_id']);
        if ($set === null || $note === null) {
            return 'These notes were not found.';
        }
        if (!$set['newer']) {
            return '';
        }
        $id = (int) $note['id'];
        $fields = ['kind' => 'notes', 'title' => $set['title'], 'form' => $set['form'], 'subject' => $set['subject'], 'topic_id' => (int) $note['topic_id'], 'summary' => $set['summary']];
        $old = $this->service->save(null, ['title' => mb_substr((string) $note['title'], 0, 180) . ' (old version)', 'summary' => (string) $note['summary']] + $fields, $userId);
        if ($old['id'] === null) {
            return (string) reset($old['errors']);
        }
        $this->notes->moveBlocks($id, $old['id']);
        $error = $this->fill($id, $set, (int) $note['topic_id'], $userId);
        if ($error !== '') {
            $this->clear($id);
            $this->notes->moveBlocks($old['id'], $id);
            $this->service->delete($old['id']);

            return $error;
        }
        $this->service->save($id, $fields, $userId);
        $this->booklets->save($id, ['summary' => $set['summary'], 'objectives' => implode("\n", $set['objectives']), 'authors' => self::AUTHORS], $userId);
        $this->service->unpublish($old['id']);
        $this->notes->setReadyKey($id, $key, $set['version']);

        return $note['status'] === 'published' ? $this->service->publish($id, false) : '';
    }

    /**
     * Several sets, as many as fit in the time of one page.
     * @param list<string> $keys
     * @return array{done: int, left: int, errors: list<string>}
     */
    public function renewAll(array $keys, int $userId, float $seconds = 12.0): array
    {
        $until = microtime(true) + $seconds;
        $out = ['done' => 0, 'left' => 0, 'errors' => []];
        foreach ($keys as $key) {
            if (microtime(true) > $until) {
                $out['left']++;
                continue;
            }
            $error = $this->renew($key, $userId);
            $error === '' ? $out['done']++ : $out['errors'][] = $error;
        }

        return $out;
    }

    /**
     * Makes a draft of the quiz, the assignment or the practical questions of a set, for the tutor to change and open. It can be made
     * again for another class: each draft has questions of its own.
     * @return array{error: string, id: ?int}
     */
    public function draft(string $key, string $which, int $userId): array
    {
        $set = $this->find($key);
        $w = $set['work'][$which] ?? null;
        if ($set === null || $w === null) {
            return ['error' => 'This work was not found.', 'id' => null];
        }
        $topic = self::topicId($this->topics->forFormSubject($set['form'], $set['subject'], true), $set['topic']);
        if ($topic === null) { // without its topic the honesty rule could not keep it closed
            return ['error' => 'It needs the topic “' . $set['topic'] . '” in Form ' . $set['form'] . '. Add it under Topics, then try again.', 'id' => null];
        }
        $clean = [];
        foreach ($w['questions'] as $q) {
            $v = QuestionForm::validate($q + ['form' => $set['form'], 'subject' => $set['subject'], 'topic_id' => $topic]);
            if ($v['errors'] !== []) {
                return ['error' => 'A question of “' . $set['title'] . '” could not be read.', 'id' => null];
            }
            $clean[] = $v['clean'];
        }
        $id = $this->assessments->create(['kind' => $w['kind'], 'title' => $w['name'] . ': ' . $set['topic'], 'form' => $set['form'], 'subject' => $set['subject'],
            'instructions' => $w['instructions'] ?: null, 'opens_at' => null, 'closes_at' => null, 'duration_min' => null], $userId);
        foreach ($clean as $q) {
            $this->assessments->addQuestion($id, $this->questions->create($q, $userId));
        }

        return ['error' => '', 'id' => $id];
    }

    /** Puts the text, pictures and exercises of a set into notes that are empty. @param array<string, mixed> $set @return string error */
    private function fill(int $id, array $set, int $topic, int $userId): string
    {
        foreach ($set['parts'] as $p) {
            if ($p['type'] === 'text') {
                $this->service->addText($id, $p['body']);
            } elseif ($p['type'] === 'picture') {
                $file = $this->picture((string) $p['name']);
                if ($file === null || !$this->service->addImageData($id, (string) file_get_contents($file), 'png', $p['body'], (string) $p['alt'])) {
                    return 'A picture of “' . $set['title'] . '” could not be stored. Is there space left on the server?';
                }
            } else {
                $exercise = $this->service->addCheckpoint($id, (bool) $p['final'], $userId);
                foreach ($p['questions'] as $q) {
                    $v = QuestionForm::validate($q + ['form' => $set['form'], 'subject' => $set['subject'], 'topic_id' => $topic]);
                    if ($v['errors'] !== []) {
                        return 'A question of “' . $set['title'] . '” could not be read.';
                    }
                    $this->assessments->addQuestion($exercise, $this->questions->create($v['clean'], $userId));
                }
            }
        }

        return '';
    }

    /** Takes out everything fill() made. */
    private function clear(int $noteId): void
    {
        foreach ($this->notes->blocks($noteId) as $b) {
            foreach ($b['assessment_id'] !== null ? $this->assessments->questions((int) $b['assessment_id']) : [] as $q) {
                $this->questions->delete((int) $q['id']);
            }
            $this->service->deleteBlock($noteId, (int) $b['id']);
        }
    }

    /** @return array{error: string, id: null} */
    private function undo(int $noteId, string $error): array
    {
        $this->clear($noteId);
        $this->service->delete($noteId);

        return ['error' => $error, 'id' => null];
    }

    /**
     * Adds sets, opens them to everyone and tells students once. Stops when the time is used up (shared hosts cut
     * long requests), so the page can be asked for the rest.
     * @param list<string> $keys
     * @return array{added: int, left: int, errors: list<string>}
     */
    public function publish(array $keys, int $userId, float $seconds = 12.0): array
    {
        $until = microtime(true) + $seconds;
        $done = [];
        $errors = [];
        $left = 0;
        foreach ($keys as $key) {
            if (microtime(true) > $until) {
                $left++;
                continue;
            }
            $r = $this->add($key, $userId);
            if ($r['id'] === null) {
                $errors[] = $r['error'];
                continue;
            }
            $error = $this->service->publish($r['id'], false) ?: $this->library->setNoteInLibrary($r['id'], true);
            $error === '' ? $done[] = $r['id'] : $errors[] = $error;
        }
        $this->service->tellReaders($done);

        return ['added' => count($done), 'left' => $left, 'errors' => $errors];
    }
}
