<?php

declare(strict_types=1);

namespace SmartCircle\Application\English;

use SmartCircle\Data\EnglishCorpus;
use SmartCircle\Data\Repositories\EnglishRepository;
use SmartCircle\Support\EnglishTopics;

/**
 * The English section: the word lists with the tutor's corrections. Everyone may read and practise, without an account.
 * These are general English, not school topics, so the honesty rule does not apply to them; notes and lessons on English
 * grammar keep it.
 */
final class EnglishService
{
    public const PER_PAGE = 25;
    private const SEARCH_MAX = 200;
    private const LIMITS = ['term' => 200, 'meaning' => 500, 'example' => 500, 'note' => 500];

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $fixes = [];

    public function __construct(private readonly EnglishCorpus $corpus, private readonly EnglishRepository $repo)
    {
    }

    /** @return array<string, int> how many entries each topic shows, nearly (hidden ones are few) */
    public function counts(): array
    {
        $counts = [];
        foreach (array_keys(EnglishTopics::ALL) as $t) {
            $counts[$t] = $this->corpus->index($t)['count'];
        }

        return $counts;
    }

    /** @return array{count: int, groups: list<array{name: string, from: int, count: int}>, sets: list<array{name: string, ids: list<int>}>, held: list<int>} */
    public function index(string $topic): array
    {
        return $this->corpus->index($topic);
    }

    public function guide(string $topic): string
    {
        return $this->corpus->guide($topic);
    }

    public function chunks(string $topic): int
    {
        return $this->corpus->chunks($topic);
    }

    /** The same idiom for everybody on one day, from the ones to learn first. @return array<string, mixed>|null */
    public function ofTheDay(string $date): ?array
    {
        $ids = array_merge(...array_column($this->corpus->index('idioms')['sets'], 'ids') ?: [[]]);
        if ($ids === []) {
            return null;
        }
        $id = $ids[crc32('sc ' . $date) % count($ids)];

        return $this->shown('idioms', $this->corpus->entries('idioms', [$id]))[0] ?? null;
    }

    /**
     * One page of a list: everything, a group, a "start here" set, or what a search finds.
     *
     * @return array{entries: list<array<string, mixed>>, page: int, pages: int, total: int, more: bool}
     */
    public function page(string $topic, int $page, ?int $group = null, ?int $set = null, string $search = ''): array
    {
        $index = $this->corpus->index($topic);
        $search = trim(mb_substr($search, 0, 60));
        $more = false;
        if ($search !== '') {
            $found = $this->search($topic, $search);
            $more = count($found) > self::SEARCH_MAX;
            $found = array_slice($found, 0, self::SEARCH_MAX);
            [$page, $pages] = self::limits($page, count($found));

            return ['entries' => array_slice($found, ($page - 1) * self::PER_PAGE, self::PER_PAGE), 'page' => $page, 'pages' => $pages, 'total' => count($found), 'more' => $more];
        }
        if ($set !== null && isset($index['sets'][$set])) {
            $ids = $index['sets'][$set]['ids'];
        } else {
            $g = $group !== null ? ($index['groups'][$group] ?? null) : null;
            $ids = $g !== null ? range($g['from'], $g['from'] + max(1, $g['count']) - 1) : range(1, max(1, $index['count']));
        }
        [$page, $pages] = self::limits($page, count($ids));

        return ['entries' => $this->shown($topic, $this->corpus->entries($topic, array_slice($ids, ($page - 1) * self::PER_PAGE, self::PER_PAGE))),
            'page' => $page, 'pages' => $pages, 'total' => count($ids), 'more' => false];
    }

    /** @return array{entries: list<array<string, mixed>>, etag: string}|null one file of a list for the playground, or null */
    public function chunk(string $topic, int $n): ?array
    {
        if ($n < 1 || $n > $this->corpus->chunks($topic)) {
            return null;
        }
        $fixes = array_filter($this->fixes($topic), static fn (int $id): bool => intdiv($id - 1, EnglishCorpus::CHUNK) + 1 === $n, ARRAY_FILTER_USE_KEY);

        return ['entries' => $this->shown($topic, $this->corpus->chunk($topic, $n)),
            'etag' => '"' . $this->corpus->version($topic, $n) . '-' . substr(md5((string) json_encode($fixes)), 0, 10) . '"'];
    }

    /* ---------- Corrections (tutor, and team tutors of English) ---------- */

    /** @return array{now: array<string, mixed>, original: array<string, mixed>, hidden: bool, changed: bool}|null */
    public function forEditing(string $topic, int $id): ?array
    {
        $original = $this->corpus->entries($topic, [$id])[$id] ?? null;
        if ($original === null) {
            return null;
        }

        return ['now' => $this->fixed($topic, $original), 'original' => $original, 'hidden' => $this->hidden($topic, $original), 'changed' => isset($this->fixes($topic)[$id])];
    }

    /** @param array<string, string> $in @return list<string> what is wrong; empty when saved */
    public function correct(string $topic, int $id, array $in, bool $hide, int $userId): array
    {
        $e = $this->forEditing($topic, $id);
        if ($e === null) {
            return ['That entry does not exist.'];
        }
        $o = $e['original'];
        $fix = [];
        foreach (['term' => 't', 'meaning' => 'm', 'example' => 'x', 'note' => 'n'] as $field => $k) {
            $v = trim((string) preg_replace('/\s+/u', ' ', $in[$field] ?? ''));
            if (mb_strlen($v) > self::LIMITS[$field]) {
                return ['The ' . $field . ' is too long (at most ' . self::LIMITS[$field] . ' letters).'];
            }
            $fix[$field] = $v === (string) ($o[$k] ?? '') ? null : $v;
        }
        if ($fix['term'] === '' || $fix['meaning'] === '') {
            return ['Write the word and its meaning.'];
        }
        // The playground takes out the bold part, so an example that has one keeps one.
        if ($fix['example'] !== null && str_contains((string) ($o['x'] ?? ''), '**') && !preg_match('/\*\*[^*]+\*\*/', $fix['example'])) {
            return ['Put ** before and after the words that the example teaches, like **this**.'];
        }
        $fix['hidden'] = $hide === !empty($o['h']) ? null : (int) $hide;
        unset($this->fixes[$topic]);
        if (array_filter($fix, static fn (string|int|null $v): bool => $v !== null) === []) {
            $this->repo->removeFix($topic, $id);
        } else {
            $this->repo->saveFix($topic, $id, $fix, $userId);
        }

        return [];
    }

    public function restore(string $topic, int $id): void
    {
        unset($this->fixes[$topic]);
        $this->repo->removeFix($topic, $id);
    }

    /** What is hidden, and what was changed. @return array{hidden: list<array<string, mixed>>, changed: list<array<string, mixed>>} */
    public function review(): array
    {
        $out = ['hidden' => [], 'changed' => []];
        foreach ($this->repo->fixes() as $f) {
            $topic = (string) $f['topic'];
            $o = EnglishTopics::exists($topic) ? ($this->corpus->entries($topic, [(int) $f['entry_id']])[(int) $f['entry_id']] ?? null) : null;
            if ($o !== null) {
                $out[$this->hidden($topic, $o) ? 'hidden' : 'changed'][] = ['topic' => $topic, 'who' => $f['who'], 'at' => $f['updated_at']] + $this->fixed($topic, $o);
            }
        }
        foreach (array_keys(EnglishTopics::ALL) as $topic) {
            foreach ($this->corpus->entries($topic, $this->corpus->index($topic)['held']) as $e) {
                if (!isset($this->fixes($topic)[(int) $e['i']])) {
                    $out['hidden'][] = ['topic' => $topic, 'who' => null, 'at' => null] + $e;
                }
            }
        }

        return $out;
    }

    /* ---------- Progress (a student's own choice) ---------- */

    /** @return array<string, array<string, mixed>> */
    public function progress(int $userId): array
    {
        return array_intersect_key($this->repo->progress($userId), EnglishTopics::ALL);
    }

    /** @param array<string, mixed> $in totals of this device */
    public function saveProgress(int $userId, array $in): bool
    {
        $topic = is_string($in['topic'] ?? null) ? $in['topic'] : '';
        if (!EnglishTopics::exists($topic)) {
            return false;
        }
        $n = static fn (string $k, int $max): int => max(0, min($max, is_numeric($in[$k] ?? null) ? (int) $in[$k] : 0));
        $answered = $n('answered', 1000000);
        $got = $n('got_it', $answered);
        $this->repo->saveProgress($userId, $topic, $n('read', $this->corpus->index($topic)['count']), $answered, $got, $n('partly', $answered - $got));

        return true;
    }

    /* ---------- */

    /** @return list<array<string, mixed>> best first: the words themselves, then their start, then anywhere, then the meaning */
    private function search(string $topic, string $search): array
    {
        $q = mb_strtolower($search);
        $found = [[], [], [], []];
        for ($n = 1, $of = $this->corpus->chunks($topic); $n <= $of; $n++) {
            foreach ($this->shown($topic, $this->corpus->chunk($topic, $n)) as $e) {
                $t = mb_strtolower((string) $e['t']);
                $rank = $t === $q ? 0 : (str_starts_with($t, $q) ? 1 : (str_contains($t, $q) || in_array($q, explode('/', mb_strtolower(implode('/', $e['f'] ?? []))), true) ? 2 : (str_contains(mb_strtolower((string) $e['m']), $q) ? 3 : null)));
                if ($rank !== null) {
                    $found[$rank][] = $e;
                }
            }
        }

        return array_merge(...$found);
    }

    /** @param array<int, array<string, mixed>> $entries @return list<array<string, mixed>> corrected, without the hidden ones */
    private function shown(string $topic, array $entries): array
    {
        $out = [];
        foreach ($entries as $e) {
            if (!$this->hidden($topic, $e)) {
                $e = $this->fixed($topic, $e);
                unset($e['h']);
                $out[] = $e;
            }
        }

        return $out;
    }

    /** @param array<string, mixed> $e */
    private function hidden(string $topic, array $e): bool
    {
        $fix = $this->fixes($topic)[(int) $e['i']]['hidden'] ?? null;

        return $fix === null ? !empty($e['h']) : (bool) $fix;
    }

    /** @param array<string, mixed> $e @return array<string, mixed> */
    private function fixed(string $topic, array $e): array
    {
        $fix = $this->fixes($topic)[(int) $e['i']] ?? [];
        foreach (['term' => 't', 'meaning' => 'm', 'example' => 'x', 'note' => 'n'] as $field => $k) {
            if (isset($fix[$field])) {
                $e[$k] = (string) $fix[$field];
            }
        }

        return $e;
    }

    /** @return array<int, array<string, mixed>> */
    private function fixes(string $topic): array
    {
        return $this->fixes[$topic] ??= array_column($this->repo->fixes($topic), null, 'entry_id');
    }

    /** @return array{int, int} */
    private static function limits(int $page, int $total): array
    {
        $pages = max(1, (int) ceil($total / self::PER_PAGE));

        return [max(1, min($page, $pages)), $pages];
    }
}
