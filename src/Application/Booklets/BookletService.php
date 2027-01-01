<?php

declare(strict_types=1);

namespace SmartCircle\Application\Booklets;

use SmartCircle\Application\Notes\NoteParser;
use SmartCircle\Application\Security\RateLimiter;
use SmartCircle\Data\Repositories\BookletRepository;
use SmartCircle\Data\Repositories\NoteRepository;

/**
 * Every note is also a small booklet: to print, or to download as a PDF.
 *  - The tutor gives it a description, objectives, a dedication and the names of the authors. A checklist helps, and
 *    only notes in the free library MUST have a description and objectives before everyone can read them.
 *  - A PDF is made once and kept until anything in the booklet changes.
 */
final class BookletService
{
    public const AUDIENCES = ['public', 'students'];
    private const MAX_OBJECTIVES = 10;
    /** Headings that say nothing about what one learns. */
    private const EMPTY_HEADINGS = '/^(introduction|summary|examples?|exercises?|practice|conclusion|references|answers|key (points|ideas|words|terms)|notes|more|recap|questions)\b.{0,12}$/iu';

    public function __construct(
        private readonly BookletRepository $repo,
        private readonly NoteRepository $notes,
        private readonly string $storageRoot,
        private readonly ?RateLimiter $limiter = null,
        private readonly bool $metadata = true, // the flag booklet_metadata
    ) {
    }

    /* ---------- What the tutor says about it ---------- */

    /** Is there a form and a checklist for it? */
    public function editable(): bool
    {
        return $this->metadata && $this->repo->ready();
    }

    /**
     * @param array<string, mixed> $note
     * @param list<array<string, mixed>> $blocks
     * @return array{objectives: list<string>, proposed: bool, dedication: string, authors: string, own_authors: string, skipped: list<string>}
     */
    public function details(array $note, array $blocks): array
    {
        $m = $this->editable() ? $this->repo->meta((int) $note['id']) : null;
        $objectives = self::lines((string) ($m['objectives'] ?? ''));

        return [
            'objectives' => $objectives !== [] ? $objectives : self::propose($blocks),
            'proposed' => $objectives === [],
            'dedication' => (string) ($m['dedication'] ?? ''),
            'authors' => ($m['authors'] ?? null) ?: self::writerName($this->repo->writer((int) $note['id'])),
            'own_authors' => (string) ($m['authors'] ?? ''),
            'skipped' => array_values(array_filter(explode(',', (string) ($m['skipped'] ?? '')))),
        ];
    }

    /** Volunteers are shown by their first name only. @param array{full_name: string, role: string}|null $w */
    public static function writerName(?array $w): string
    {
        if ($w === null) {
            return 'The SMART Circle team';
        }

        return $w['role'] === 'team' ? (string) strtok(trim($w['full_name']), ' ') : $w['full_name'];
    }

    /** @return array<string, string> errors */
    public function save(int $noteId, array $in, int $userId): array
    {
        $note = $this->notes->find($noteId);
        if ($note === null || !$this->editable()) {
            return ['form' => 'This cannot be saved yet. Ask the tutor to press "Update database".'];
        }
        $clean = static fn (string $k): string => trim((string) preg_replace('/\s+/u', ' ', (string) ($in[$k] ?? '')));
        $objectives = self::lines((string) ($in['objectives'] ?? ''));
        $errors = [];
        if (count($objectives) > self::MAX_OBJECTIVES) {
            $errors['objectives'] = 'At most ' . self::MAX_OBJECTIVES . ' objectives: a reader cannot keep more in mind.';
        } elseif (array_filter($objectives, static fn (string $o): bool => mb_strlen($o) > 200) !== []) {
            $errors['objectives'] = 'Keep each objective under 200 letters, one on each line.';
        }
        foreach (['summary' => 300, 'dedication' => 200, 'authors' => 200] as $k => $max) {
            if (mb_strlen($clean($k)) > $max) {
                $errors[$k] = "Keep this under $max letters.";
            }
        }
        if (self::isPublic($note)) {
            if ($clean('summary') === '') {
                $errors['summary'] = 'These notes are open to everyone, so they need a description.';
            }
            if ($objectives === []) {
                $errors['objectives'] = 'These notes are open to everyone, so they need objectives.';
            }
        }
        if ($errors === []) {
            $this->notes->setSummary($noteId, $clean('summary') ?: null);
            $this->repo->saveMeta($noteId, ['objectives' => implode("\n", $objectives) ?: null, 'dedication' => $clean('dedication') ?: null, 'authors' => $clean('authors') ?: null], $userId);
        }

        return $errors;
    }

    /* ---------- The checklist ---------- */

    /**
     * @param array<string, mixed> $note
     * @param array<string, mixed> $details from details()
     * @return list<array{key: string, label: string, why: string, state: string}> state: done | needed | suggested | skipped
     */
    public static function checklist(array $note, array $details): array
    {
        $public = (bool) ($note['in_library'] ?? false);
        $skipped = $details['skipped'];
        $item = static fn (string $key, string $label, bool $done, bool $needed, string $why): array => [
            'key' => $key, 'label' => $label, 'why' => $why,
            'state' => $done ? 'done' : ($needed ? 'needed' : (in_array($key, $skipped, true) ? 'skipped' : 'suggested')),
        ];

        return [
            $item('title', 'Title, subject, form and topic', trim((string) $note['title']) !== '' && (int) $note['topic_id'] > 0, true, 'They stand on the cover, and decide which students can open the notes.'),
            $item('summary', 'Short description', trim((string) ($note['summary'] ?? '')) !== '', $public, 'One sentence on the cover, in the library and in shared links: it tells a reader whether this is for them.'),
            $item('objectives', 'Objectives', !$details['proposed'], $public, 'What the reader will be able to do. We propose some from your headings: change them or save them as they are.'),
            $item('dedication', 'Dedication', $details['dedication'] !== '', false, 'One line for somebody who matters to this booklet. Many booklets do well without it.'),
        ];
    }

    /** @param array<string, mixed> $note */
    private static function isPublic(array $note): bool
    {
        return (bool) ($note['in_library'] ?? false) && $note['status'] === 'published';
    }

    /** What these notes still need before everyone may read them, or ''. */
    public function missingForEveryone(int $noteId): string
    {
        $note = $this->notes->find($noteId);
        if ($note === null || !$this->editable()) {
            return '';
        }
        $list = self::checklist(['in_library' => 1] + $note, $this->details($note, []));
        $missing = array_column(array_filter($list, static fn (array $i): bool => $i['state'] === 'needed'), 'label');

        return $missing === [] ? '' : 'Notes that everyone can read need ' . mb_strtolower(implode(' and ', $missing)) . '. Fill this in under "Booklet", then try again.';
    }

    public function skip(int $noteId, string $key, int $userId): void
    {
        $note = $this->notes->find($noteId);
        if ($note !== null && $this->editable() && in_array($key, ['summary', 'objectives', 'dedication'], true)) {
            $skipped = $this->details($note, [])['skipped'];
            $this->repo->setSkipped($noteId, implode(',', array_unique([...$skipped, $key])), $userId);
        }
    }

    /**
     * Objectives made from the headings. Pure.
     * @param list<array<string, mixed>> $blocks
     * @return list<string>
     */
    public static function propose(array $blocks): array
    {
        $text = implode("\n\n", array_map(static fn (array $b): string => $b['type'] === 'text' ? (string) $b['body'] : '', $blocks));
        $headings = NoteParser::headings($text, 'x');
        $top = array_filter($headings, static fn (array $h): bool => $h['level'] === 1);
        $out = [];
        foreach (count($top) >= 3 ? $top : $headings as $h) {
            $words = trim((string) preg_replace(['/\[([^\]]+)\]\([^)]*\)/u', '/^\s*\d+(\.\d+)*[.)]?\s+/u', '/\*+/', '/[\s.:]+$/u'], ['$1', '', '', ''], $h['text']));
            if (mb_strlen($words) < 3 || preg_match(self::EMPTY_HEADINGS, $words) === 1) {
                continue;
            }
            $first = (string) strtok($words, ' ');
            // "Mass" becomes "mass" when the notes write it so; "Newton" stays.
            $inside = preg_match('/(?<!\pL)' . preg_quote(mb_strtolower($first), '/') . '(?!\pL)/u', $text) === 1 ? mb_strtolower($first) . mb_substr($words, mb_strlen($first)) : $words;
            $out[] = match (true) {
                str_ends_with($words, '?') => 'Answer the question “' . $words . '”',
                preg_match('/^how to (.+)/iu', $words, $m) === 1 => mb_strtoupper(mb_substr($m[1], 0, 1)) . mb_substr($m[1], 1),
                preg_match('/^\pL{3,}ing\b/u', $words) === 1 && preg_match('/^(spring|string|king|ring|during|nothing|everything)\b/iu', $words) !== 1 => 'Practise ' . mb_strtolower(mb_substr($words, 0, 1)) . mb_substr($words, 1),
                default => 'Explain ' . $inside . ' in your own words',
            };
        }

        return array_slice(array_values(array_unique($out)), 0, 6);
    }

    /** One on each line, without bullets or numbers in front. @return list<string> */
    public static function lines(string $text): array
    {
        $lines = array_map(static fn (string $l): string => trim((string) preg_replace('/^\s*(?:[-•*✓]|\d+[.)])\s+/u', '', $l)), preg_split('/\R/u', $text) ?: []);

        return array_values(array_filter($lines, static fn (string $l): bool => $l !== ''));
    }

    /* ---------- The PDF files ---------- */

    /**
     * The PDF of these notes: made now only when something in it has changed since the last time.
     * @param string $html the whole booklet; any change in it is a new version
     * @param callable(): array{data: string, pages: int} $make
     * @param string $who who asks (address), for the limit on making new ones
     * @return array{path: string, version: string}|null null: too many were asked for, or it cannot be stored
     */
    public function pdf(int $noteId, string $audience, string $html, callable $make, string $who): ?array
    {
        $version = sha1($html);
        $ready = $this->repo->ready();
        $have = $ready ? $this->repo->file($noteId, $audience) : null;
        $path = $have !== null ? $this->storageRoot . '/' . $have['path'] : '';
        if ($have !== null && $have['version'] === $version && is_file($path)) {
            return ['path' => $path, 'version' => $version];
        }
        if ($this->limiter !== null && (!$this->limiter->allow('booklet', $who, 15, 900) || !$this->limiter->allow('booklet', 'all', 120, 3600))) {
            return null;
        }
        $made = $make();
        $relative = 'cache/booklets/' . $noteId . '-' . $audience . '-' . substr($version, 0, 12) . '.pdf';
        $to = $this->storageRoot . '/' . $relative;
        $part = $to . '.' . bin2hex(random_bytes(4));
        if ((!is_dir(dirname($to)) && !@mkdir(dirname($to), 0755, true) && !is_dir(dirname($to))) || @file_put_contents($part, $made['data']) === false || !@rename($part, $to)) {
            return null;
        }
        if ($ready) {
            $this->repo->saveFile($noteId, $audience, $version, $relative, strlen($made['data']), $made['pages']);
        }
        if ($path !== '' && $path !== $to) {
            @unlink($path);
        }

        return ['path' => $to, 'version' => $version];
    }

    /** @return list<array<string, mixed>> */
    public function files(int $noteId): array
    {
        return $this->repo->ready() ? $this->repo->files($noteId) : [];
    }

    /** Throws the files away, so that they are made again when someone asks. */
    public function forget(int $noteId): void
    {
        foreach ($this->files($noteId) as $f) {
            @unlink($this->storageRoot . '/' . $f['path']);
        }
        if ($this->repo->ready()) {
            $this->repo->forgetFiles($noteId);
        }
    }
}
