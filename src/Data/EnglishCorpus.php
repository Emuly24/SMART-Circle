<?php

declare(strict_types=1);

namespace SmartCircle\Data;

use SmartCircle\Support\EnglishTopics;

/** Reads the English word lists: files of 100 entries each, in the order of their numbers. Written only by tools/build-english.php. */
final class EnglishCorpus
{
    public const CHUNK = 100;

    /** @var array<string, array<string, mixed>> */
    private array $indexes = [];

    public function __construct(private readonly string $directory)
    {
    }

    /** @return array{count: int, groups: list<array{name: string, from: int, count: int}>, sets: list<array{name: string, ids: list<int>}>, held: list<int>} */
    public function index(string $topic): array
    {
        return $this->indexes[$topic] ??= $this->read($topic, 'index.json') + ['count' => 0, 'groups' => [], 'sets' => [], 'held' => []];
    }

    /** @return list<array<string, mixed>> the entries numbered 100(n-1)+1 to 100n */
    public function chunk(string $topic, int $n): array
    {
        return array_values($this->read($topic, sprintf('%03d.json', $n)));
    }

    /** Changes when the files change (for the ETag). */
    public function version(string $topic, int $n): string
    {
        $file = $this->path($topic, sprintf('%03d.json', $n));

        return is_file($file) ? dechex((int) filesize($file)) . '-' . dechex((int) filemtime($file)) : '';
    }

    public function chunks(string $topic): int
    {
        return (int) ceil($this->index($topic)['count'] / self::CHUNK);
    }

    /** @param list<int> $ids @return array<int, array<string, mixed>> by number, in the order asked for */
    public function entries(string $topic, array $ids): array
    {
        $found = [];
        foreach (array_unique(array_map(static fn (int $id): int => intdiv($id - 1, self::CHUNK) + 1, $ids)) as $n) {
            foreach ($this->chunk($topic, $n) as $e) {
                $found[(int) $e['i']] = $e;
            }
        }
        $entries = [];
        foreach ($ids as $id) {
            if (isset($found[$id])) {
                $entries[$id] = $found[$id];
            }
        }

        return $entries;
    }

    public function guide(string $topic): string
    {
        $file = $this->path($topic, 'guide.txt');

        return is_file($file) ? (string) file_get_contents($file) : '';
    }

    /** @return array<mixed> */
    private function read(string $topic, string $name): array
    {
        $file = $this->path($topic, $name);
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? $data : [];
    }

    private function path(string $topic, string $name): string
    {
        // Only known topics become part of a path.
        return $this->directory . '/' . (EnglishTopics::exists($topic) ? $topic : '-') . '/' . $name;
    }
}
