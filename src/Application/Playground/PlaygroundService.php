<?php

declare(strict_types=1);

namespace SmartCircle\Application\Playground;

use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Data\Repositories\PlaygroundRepository;
use SmartCircle\Support\Subjects;

/**
 * Practice for every topic, and who may open it. Students see a topic only when the honesty rule opens it (AccessService);
 * visitors see what the tutor made public; tutors and teachers see everything that is published.
 * Drafts that came with the site are in database/practice/{form}-{subject}.txt; nobody sees one until a tutor publishes it.
 */
final class PlaygroundService
{
    private const STAFF = ['tutor', 'team', 'partner', 'alumni'];

    /** @var array<string, array<string, string>> */
    private array $drafts = [];

    public function __construct(
        private readonly PlaygroundRepository $repo,
        private readonly TopicService $topics,
        private readonly AccessService $access,
        private readonly string $draftDir,
    ) {
    }

    public function ready(): bool
    {
        return $this->repo->ready();
    }

    /* ---------- Who sees what ---------- */

    /**
     * The topics with practice this person could ever open, each with 'open' and why not.
     * @return list<array<string, mixed>>
     */
    public function topicsFor(?int $userId, ?string $role, string $subject): array
    {
        [$decide, $profile] = $this->student($userId, $role);
        $out = [];
        foreach ($this->repo->topics($subject) as $t) {
            if ((int) $t['is_live'] !== 1 || !$this->mayBrowse($role, $profile, $t)) {
                continue;
            }
            $d = $decide !== null ? $decide((int) $t['id']) : ['open' => true, 'state' => ''];
            $out[] = ['open' => $d['open'], 'state' => AccessService::STATES[$d['state']] ?? '', 'counts' => self::counts($t)] + $t;
        }

        return $out;
    }

    /** Subjects this person can practise, with how many topics are open. @return array<string, array{open: int, all: int, practicals: int}> */
    public function subjects(?int $userId, ?string $role): array
    {
        [$decide, $profile] = $this->student($userId, $role);
        $out = array_fill_keys(array_keys(Subjects::NAMES), ['open' => 0, 'all' => 0, 'practicals' => 0]);
        foreach ($this->repo->live(!$this->signedIn($role)) as $t) {
            if (!$this->mayBrowse($role, $profile, $t + ['is_public' => 1])) {
                continue;
            }
            $open = $decide === null || $decide((int) $t['id'])['open'];
            $s = (string) $t['subject'];
            $out[$s]['all']++;
            $out[$s]['open'] += $open ? 1 : 0;
            $out[$s]['practicals'] += $open ? count(self::counts($t)['practicals']) : 0;
        }

        return array_filter($out, static fn (array $s): bool => $s['all'] > 0);
    }

    /**
     * One topic's practice for this person.
     * @return array{topic: array<string, mixed>, open: bool, state: string, parts: list<array<string, mixed>>, updated: string}|null null: nothing here for them
     */
    public function page(int $topicId, ?int $userId, ?string $role): ?array
    {
        $topic = $this->topics->find($topicId);
        $page = $this->repo->find($topicId);
        if ($topic === null || (int) $topic['is_active'] !== 1 || $page === null || $page['live'] === null) {
            return null;
        }
        [$decide, $profile] = $this->student($userId, $role);
        if (!$this->mayBrowse($role, $profile, ['is_public' => $page['is_public']] + $topic)) {
            return null;
        }
        $d = $decide !== null ? $decide($topicId) : ['open' => true, 'state' => ''];
        $out = ['topic' => $topic, 'open' => $d['open'], 'state' => AccessService::STATES[$d['state']] ?? '', 'parts' => [], 'updated' => (string) $page['published_at']];
        if (!$d['open']) {
            return $out; // what is behind the door never leaves the server
        }
        foreach (PracticeText::parse((string) $page['live'])['parts'] as $p) {
            $out['parts'][] = $p + ['waits' => $decide !== null && (
                ($p['lesson'] !== null && !$this->repo->watched((int) $userId, $p['lesson'])) || ($p['note'] !== null && !$this->repo->noteDone((int) $userId, $p['note'])))];
        }

        return $out;
    }

    /** Is there published practice for this topic? Who may open it is page()'s decision. */
    public function has(int $topicId): bool
    {
        return $this->ready() && ($this->repo->find($topicId)['live'] ?? null) !== null;
    }

    private function signedIn(?string $role): bool
    {
        return $role === 'student' || in_array($role, self::STAFF, true);
    }

    /** @return array{0: (\Closure(int): array<string, mixed>)|null, 1: array<string, mixed>|null} */
    private function student(?int $userId, ?string $role): array
    {
        if ($role !== 'student' || $userId === null) {
            return [null, null];
        }

        // A student without a class (not set up yet) has nothing open.
        return [$this->access->forStudent($userId) ?? static fn (int $id): array => ['open' => false, 'state' => 'unknown'], $this->access->withRevision($this->topics->studentProfile($userId))];
    }

    /** @param array<string, mixed>|null $profile @param array<string, mixed> $t */
    private function mayBrowse(?string $role, ?array $profile, array $t): bool
    {
        if ($role === 'student') {
            return $profile !== null && TopicService::mayBrowse($profile, (int) $t['form'], (string) $t['subject']);
        }

        return in_array($role, self::STAFF, true) || (int) ($t['is_public'] ?? 0) === 1;
    }

    /** @param array<string, mixed> $row @return array{questions: int, words: int, orders: int, drills: int, parts: list<string>, practicals: list<string>} */
    private static function counts(array $row): array
    {
        return (json_decode((string) ($row['counts'] ?? ''), true) ?: []) + PracticeText::counts([]);
    }

    /* ---------- Saving a summary ---------- */

    /** @return array<int, array<string, mixed>> */
    public function progress(int $userId): array
    {
        return $this->ready() ? $this->repo->progress($userId) : [];
    }

    /** @param array<string, mixed> $in topic, answered, got_it, partly (totals of this device) */
    public function saveProgress(int $userId, array $in): bool
    {
        $n = static fn (string $k, int $max): int => max(0, min($max, is_numeric($in[$k] ?? null) ? (int) $in[$k] : 0));
        $topic = $n('topic', PHP_INT_MAX);
        $page = $this->page($topic, $userId, 'student');
        if ($page === null || !$page['open']) {
            return false;
        }
        $answered = $n('answered', 1000000);
        $got = $n('got_it', $answered);
        $this->repo->saveProgress($userId, $topic, $answered, $got, $n('partly', $answered - $got));

        return true;
    }

    /* ---------- Writing it ---------- */

    /** Every topic of a class with its practice, for tutors. @return list<array<string, mixed>> */
    public function forStudio(int $form, string $subject): array
    {
        $drafts = $this->drafts($form, $subject);

        return array_map(static fn (array $t): array => ['counts' => self::counts($t), 'draft' => (int) $t['has_page'] === 0 && isset($drafts[self::key((string) $t['title'])])] + $t, $this->repo->topics($subject, $form));
    }

    /** What the editor shows: the page, or else the draft that came with the site. @return array{body: string, page: ?array<string, mixed>, draft: bool, others: list<string>} */
    public function forEditing(int $form, string $subject, int $topicId, string $title, string $wanted = ''): array
    {
        $page = $this->repo->find($topicId);
        $drafts = $this->drafts($form, $subject);
        $draft = $drafts[self::key($wanted !== '' ? $wanted : $title)] ?? '';
        $titles = array_map(static fn (array $t): string => self::key((string) $t['title']), $this->repo->topics($subject, $form));

        return ['body' => $page !== null && $wanted === '' ? (string) $page['body'] : $draft, 'page' => $page, 'draft' => $draft !== '' && ($page === null || $wanted !== ''),
            // Drafts whose topic has another name here (renamed or deleted) can be used for any topic.
            'others' => array_values(array_diff(array_keys($drafts), $titles))];
    }

    /**
     * Keeps the text; publishes it when it has no mistakes.
     * @return array{errors: list<string>, parts: list<array<string, mixed>>, published: bool}
     */
    public function save(int $topicId, string $body, bool $publish, int $userId): array
    {
        $body = trim(str_replace("\r\n", "\n", mb_substr($body, 0, PracticeText::MAX)));
        $r = PracticeText::parse($body);
        $errors = $r['errors'];
        if ($publish && $r['parts'] === []) {
            $errors[] = 'There is nothing to publish yet.';
        }
        $this->repo->save($topicId, $body, $userId);
        if ($publish && $errors === []) {
            $this->repo->publish($topicId, PracticeText::counts($r['parts']));
        }

        return ['errors' => $errors, 'parts' => $r['parts'], 'published' => $publish && $errors === []];
    }

    /** Publishes the drafts that came with the site for topics the tutor ticked. @param list<int> $topicIds */
    public function publishDrafts(int $form, string $subject, array $topicIds, int $userId): int
    {
        $n = 0;
        $drafts = $this->drafts($form, $subject);
        foreach ($this->repo->topics($subject, $form) as $t) {
            if (in_array((int) $t['id'], $topicIds, true) && (int) $t['has_page'] === 0 && isset($drafts[self::key((string) $t['title'])])) {
                $n += $this->save((int) $t['id'], $drafts[self::key((string) $t['title'])], true, $userId)['published'] ? 1 : 0;
            }
        }

        return $n;
    }

    public function unpublish(int $topicId): void
    {
        $this->repo->unpublish($topicId);
    }

    public function setPublic(int $topicId, bool $on): void
    {
        $this->repo->setPublic($topicId, $on);
    }

    /** Back to nothing, or to the draft that came with the site. */
    public function delete(int $topicId): void
    {
        $this->repo->delete($topicId);
    }

    /** @return array<string, string> topic title in small letters => text */
    public function drafts(int $form, string $subject): array
    {
        return $this->drafts["$form-$subject"] ??= self::readDrafts("{$this->draftDir}/$form-$subject.txt");
    }

    /** @return array<string, string> */
    public static function readDrafts(string $file): array
    {
        $out = [];
        if (!is_file($file)) {
            return $out;
        }
        foreach (array_slice(preg_split('/^# (?=\S)/m', str_replace("\r\n", "\n", (string) file_get_contents($file))) ?: [], 1) as $piece) {
            [$title, $text] = explode("\n", $piece, 2) + [1 => ''];
            $out[self::key($title)] = trim($text);
        }

        return $out;
    }

    private static function key(string $title): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', str_replace(['’', '‘'], "'", $title))));
    }
}
