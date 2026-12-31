<?php

declare(strict_types=1);

namespace SmartCircle\Application\Lessons;

/**
 * Chapters and captions of a lesson: checking what a lesson file or a teacher gives, and writing it back as text
 * that can be edited. Pure.
 */
final class LessonTimeline
{
    public const MAX_CHAPTERS = 60;
    public const MAX_CUES = 5000;
    private const CUE_MS = 5000;

    /**
     * Chapters as the recording device listed them.
     * @param mixed $raw list of {t, title, note?, block?}
     * @return list<array{t: int, title: string, note: ?int, block: ?int}>
     */
    public static function chapters(mixed $raw, int $durationMs): array
    {
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $c) {
            if (!is_array($c) || !is_numeric($c['t'] ?? null) || !is_string($c['title'] ?? null)) {
                continue;
            }
            $t = max(0, (int) $c['t']);
            $title = self::line($c['title'], 120);
            if ($title === '' || ($durationMs > 0 && $t > $durationMs)) {
                continue;
            }
            $id = static fn (string $k): ?int => is_int($c[$k] ?? null) && $c[$k] > 0 ? $c[$k] : null;
            $out[$t] = ['t' => $t, 'title' => $title, 'note' => $id('note'), 'block' => $id('block')];
        }
        ksort($out);

        return array_slice(array_values($out), 0, self::MAX_CHAPTERS);
    }

    /**
     * Chapters typed as lines, "3:20 Speed and velocity". A chapter that keeps its time or its title keeps its link to the notes.
     * @param list<array{t: int, title: string, note: ?int, block: ?int}> $before
     * @return array{chapters: list<array{t: int, title: string, note: ?int, block: ?int}>, error: string}
     */
    public static function parseChapters(string $text, int $durationMs, array $before = []): array
    {
        $out = [];
        foreach (preg_split('/\R/u', trim($text)) ?: [] as $n => $line) {
            if (trim($line) === '') {
                continue;
            }
            if (preg_match('/^\s*\[?((?:\d{1,2}:)?\d{1,3}:[0-5]\d)\]?[\s.:–-]+(\S.*)$/u', $line, $m) !== 1) {
                return ['chapters' => [], 'error' => 'Line ' . ($n + 1) . ' needs a time and a title, for example “3:20 Speed and velocity”.'];
            }
            $t = self::ms($m[1]);
            if ($durationMs > 0 && $t > $durationMs) {
                return ['chapters' => [], 'error' => 'Line ' . ($n + 1) . ' starts after the lesson has ended (' . self::clock($durationMs) . ').'];
            }
            $title = self::line($m[2], 120);
            $known = null;
            foreach ($before as $b) {
                if ($b['title'] === $title || ($known === null && intdiv($b['t'], 1000) === intdiv($t, 1000))) {
                    $known = $b;
                }
            }
            // Times are typed in whole seconds; an unchanged one keeps its exact place.
            $exact = $known !== null && intdiv($known['t'], 1000) === intdiv($t, 1000) ? $known['t'] : $t;
            $out[$exact] = ['t' => $exact, 'title' => $title, 'note' => $known['note'] ?? null, 'block' => $known['block'] ?? null];
        }
        ksort($out);

        return count($out) > self::MAX_CHAPTERS ? ['chapters' => [], 'error' => 'Please use at most ' . self::MAX_CHAPTERS . ' chapters.'] : ['chapters' => array_values($out), 'error' => ''];
    }

    /** @param list<array{t: int, title: string}> $chapters */
    public static function chaptersText(array $chapters): string
    {
        return implode("\n", array_map(static fn (array $c): string => self::clock($c['t']) . ' ' . $c['title'], $chapters));
    }

    /**
     * Captions from an .srt or .vtt file, or typed as lines that begin with a time.
     * @return array{cues: list<array{t: int, end: int, text: string}>, error: string}
     */
    public static function parseCaptions(string $text): array
    {
        $text = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', str_replace(["\r\n", "\r"], "\n", $text)));
        if ($text === '') {
            return ['cues' => [], 'error' => ''];
        }
        if (!mb_check_encoding($text, 'UTF-8')) {
            return ['cues' => [], 'error' => 'These captions are not plain text. Please save the file as UTF-8 text (.srt or .vtt).'];
        }
        $cues = str_contains($text, '-->') ? self::cueFile($text) : self::typedLines($text);
        if ($cues === []) {
            return ['cues' => [], 'error' => 'No captions were found. Use an .srt or .vtt file, or lines such as “0:12 Welcome to this lesson”.'];
        }
        if (count($cues) > self::MAX_CUES) {
            return ['cues' => [], 'error' => 'These captions are too long.'];
        }
        usort($cues, static fn (array $a, array $b): int => $a['t'] <=> $b['t']);

        return ['cues' => $cues, 'error' => ''];
    }

    /** @param list<array{t: int, end: int, text: string}> $cues */
    public static function captionsText(array $cues): string
    {
        $stamp = static fn (int $ms): string => sprintf('%02d:%02d:%02d.%03d', intdiv($ms, 3600000), intdiv($ms, 60000) % 60, intdiv($ms, 1000) % 60, $ms % 1000);

        return $cues === [] ? '' : "WEBVTT\n\n" . implode("\n\n", array_map(static fn (array $c): string => $stamp($c['t']) . ' --> ' . $stamp($c['end']) . "\n" . $c['text'], $cues));
    }

    public static function clock(int $ms): string
    {
        $s = intdiv(max(0, $ms), 1000);

        return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s, 60) % 60, $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    }

    /** @return list<array{t: int, end: int, text: string}> */
    private static function cueFile(string $text): array
    {
        $cues = [];
        foreach (preg_split('/\n\s*\n/', $text) ?: [] as $block) {
            if (preg_match('/(?:(\d+):)?(\d{1,2}):(\d{2})[.,](\d{3})\s*-->\s*(?:(\d+):)?(\d{1,2}):(\d{2})[.,](\d{3})[^\n]*\n(.+)$/s', $block, $m) !== 1) {
                continue;
            }
            $at = static fn (int $i): int => ((int) $m[$i] * 3600 + (int) $m[$i + 1] * 60 + (int) $m[$i + 2]) * 1000 + (int) $m[$i + 3];
            $words = self::words($m[9]);
            if ($words !== '') {
                $cues[] = ['t' => $at(1), 'end' => max($at(1) + 500, $at(5)), 'text' => $words];
            }
        }

        return $cues;
    }

    /** @return list<array{t: int, end: int, text: string}> */
    private static function typedLines(string $text): array
    {
        $cues = [];
        foreach (explode("\n", $text) as $line) {
            if (preg_match('/^\s*\[?((?:\d{1,2}:)?\d{1,3}:[0-5]\d)\]?[\s–-]+(\S.*)$/u', $line, $m) === 1) {
                $t = self::ms($m[1]);
                if ($cues !== []) {
                    $last = &$cues[count($cues) - 1];
                    $last['end'] = max($last['t'] + 500, min($last['end'], $t));
                    unset($last);
                }
                // Long lines stay longer: about 60 ms for each letter.
                $cues[] = ['t' => $t, 'end' => $t + max(self::CUE_MS, mb_strlen($m[2]) * 60), 'text' => self::words($m[2])];
            }
        }

        return $cues;
    }

    private static function words(string $text): string
    {
        $lines = array_filter(array_map(static fn (string $l): string => self::line($l, 200), explode("\n", (string) preg_replace('/<\/?[^>]+>/', '', $text))));

        return implode("\n", array_slice($lines, 0, 3));
    }

    private static function line(string $text, int $max): string
    {
        return rtrim(mb_substr(trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', $text)), 0, $max));
    }

    /** "3:20" or "1:03:20" in ms. */
    private static function ms(string $clock): int
    {
        return array_reduce(explode(':', $clock), static fn (int $sum, string $p): int => $sum * 60 + (int) $p, 0) * 1000;
    }
}
