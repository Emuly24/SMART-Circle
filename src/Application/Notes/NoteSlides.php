<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

/**
 * Notes shown as slides. Slides are never a copy: they are worked out from the same text each time, always in the
 * same way, so there is one source for each section. Editing a slide changes the notes (replace), and editing the
 * notes changes the slides.
 *
 *   - A heading (# or ##) starts a slide; so does a "---" line, which writers can use to choose where.
 *   - What does not fit goes on to the next slide with the same title. Nothing is left out or shortened.
 *   - A long paragraph is shown sentence by sentence, as points. Only the look changes, not the words.
 *   - A picture placed left or right stands beside the words before it; any other picture has its own slide.
 *
 * A slide: kind text|image|checkpoint, title (markup), more (goes on from the slide before), blocks (NoteParser),
 * block (note_blocks.id), from/to (its place in the parsed text of that block), picture (a side picture or null).
 */
final class NoteSlides
{
    /** How much fits on one slide, in lines. */
    private const ROOM = 9.0;
    private const LINE = 58;
    private const LONG = 130;
    private const SHORT_FORMS = '/\b(?:e\.g|i\.e|etc|vs|approx|Fig|No|Mr|Mrs|Ms|Dr|St|Prof)\.$/i';

    /**
     * @param list<array<string, mixed>> $blocks blocks of one note, in order (for a student: only the open ones)
     * @return list<array<string, mixed>>
     */
    public static function of(array $blocks, string $noteTitle): array
    {
        $out = [];
        $title = $noteTitle;
        foreach ($blocks as $b) {
            if ($b['type'] === 'text') {
                array_push($out, ...self::text((int) $b['id'], (string) $b['body'], $title));
                $title = $out === [] ? $title : (string) $out[array_key_last($out)]['title'];
            } elseif ($b['type'] === 'image') {
                $last = array_key_last($out);
                $beside = $last !== null && $out[$last]['kind'] === 'text' && $out[$last]['picture'] === null
                    && ($out[$last]['blocks'] === [] || (in_array($b['align'] ?? 'center', ['left', 'right'], true) && self::weight($out[$last]['blocks']) <= self::ROOM * 0.7));
                if ($beside) {
                    $out[$last]['picture'] = $b;
                } else {
                    $out[] = ['kind' => 'image', 'title' => $title, 'more' => true, 'blocks' => [], 'block' => (int) $b['id'], 'from' => 0, 'to' => 0, 'picture' => $b];
                }
            } else {
                $out[] = ['kind' => 'checkpoint', 'title' => !empty($b['is_final']) ? 'End of unit exercise' : 'Checkpoint', 'more' => false, 'blocks' => [], 'block' => (int) $b['id'], 'from' => 0, 'to' => 0, 'picture' => null, 'state' => $b['state'] ?? 'open'];
            }
        }

        return $out;
    }

    /** The markup behind one slide, for its editor. @param array<string, mixed> $slide */
    public static function source(string $body, array $slide): string
    {
        return NoteWriter::write(array_slice(NoteParser::parse($body), (int) $slide['from'], $slide['to'] - $slide['from']));
    }

    /** Puts new words in the place of one slide; the rest of the section stays as it is. */
    public static function replace(string $body, int $from, int $to, string $words): string
    {
        $blocks = NoteParser::parse($body);
        $parts = [NoteWriter::write(array_slice($blocks, 0, $from)), trim($words, "\r\n"), NoteWriter::write(array_slice($blocks, $to))];

        return implode("\n\n", array_filter($parts, static fn (string $p): bool => trim($p) !== ''));
    }

    /**
     * How to use these notes on the board: short, and only what fits these notes.
     * @param list<array<string, mixed>> $blocks
     * @return list<string>
     */
    public static function advice(array $blocks, string $title): array
    {
        $slides = array_filter(self::of($blocks, $title), static fn (array $s): bool => $s['kind'] !== 'checkpoint');
        if ($slides === []) {
            return [];
        }
        $sections = NoteSections::of($blocks);
        $n = static fn (int $c, string $one): string => $c . ' ' . $one . ($c === 1 ? '' : 's');
        $out = [sprintf('On the lesson board press Add, then Notes and slides, and choose “%s”. You get %s, or %s with the points one by one.', $title, $n(count($sections), 'page'), $n(count($slides), 'slide'))];

        $kinds = [];
        $long = [];
        foreach ($sections as $s) {
            $parsed = [];
            foreach ($s['blocks'] as $b) {
                array_push($parsed, ...($b['type'] === 'text' ? NoteParser::parse((string) $b['body']) : []));
            }
            foreach ($parsed as $b) {
                $kinds[$b['t'] . ($b['variant'] ?? '')] = true;
            }
            if (self::weight($parsed) > self::ROOM * 1.8) {
                $long[] = '“' . $s['title'] . '”';
            }
        }
        if ($long !== []) {
            $out[] = (count($long) === 1 ? $long[0] . ' is longer than the screen' : implode(', ', array_slice($long, 0, 3)) . ' are longer than the screen') . '. Use slides there, or scroll the page while you speak.';
        }
        if (isset($kinds['calc']) || isset($kinds['list'])) {
            $out[] = 'Press Next point only when you have explained the one before. Students copy the last line while you speak about the next.';
        }
        if (isset($kinds['table']) || in_array('image', array_column($blocks, 'type'), true)) {
            $out[] = 'Hold the space bar, or use Point, to show which part of a picture or table you mean. Students see the ring in the replay.';
        }
        if (in_array('checkpoint', array_column($blocks, 'type'), true)) {
            $out[] = 'Stop and save at each checkpoint: a new part there lets students do the exercise before they go on.';
        }
        $out[] = isset($kinds['boxlife'])
            ? 'Start with the real life box: it answers “why does this matter?” before the rules come.'
            : 'There is no real life box yet. Add one (> Real life: …), because every lesson answers “where is this used?”.';

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private static function text(int $id, string $body, string $title): array
    {
        $out = [];
        $new = static fn (string $t, bool $more, int $at): array => ['kind' => 'text', 'title' => $t, 'more' => $more, 'blocks' => [], 'block' => $id, 'from' => $at, 'to' => $at, 'picture' => null];
        $slide = null;
        $flush = static function () use (&$out, &$slide): void {
            if ($slide !== null) {
                $out[] = $slide;
                $slide = null;
            }
        };
        $own = false;       // the slide has a heading of its own
        foreach (NoteParser::parse($body) as $i => $b) {
            if ($b['t'] === 'rule') {
                $flush();
                continue;
            }
            if ($b['t'] === 'heading' && $b['level'] <= 2 && !($slide !== null && $own && $slide['blocks'] === [])) {
                $flush();
                $title = (string) $b['text'];
                $slide = $new($title, false, $i);
                $slide['to'] = $i + 1;
                $own = true;
                continue;
            }
            foreach (self::pieces($b) as $piece) {
                if ($slide !== null && $slide['blocks'] !== [] && self::weight([...$slide['blocks'], $piece]) > self::ROOM) {
                    // A small heading goes along with what it is about.
                    $carry = end($slide['blocks'])['t'] === 'heading' && count($slide['blocks']) > 1 ? [array_pop($slide['blocks'])] : [];
                    $slide['to'] -= $carry === [] || $slide['to'] > $i ? 0 : 1;
                    $flush();
                    $slide = $new($title, true, $i - count($carry));
                    $slide['blocks'] = $carry;
                    $own = false;
                }
                if ($slide === null) {
                    $slide = $new($title, true, $i);
                    $own = false;
                }
                self::append($slide['blocks'], $piece);
                $slide['to'] = $i + 1;
            }
        }
        $flush();

        return $out;
    }

    /** What may stand on different slides: the items of a list, the steps of a calculation, the sentences of a long paragraph. @param array<string, mixed> $b @return list<array<string, mixed>> */
    private static function pieces(array $b): array
    {
        if ($b['t'] === 'list') {
            return array_map(static fn (array $item): array => ['start' => (int) $item['value'], 'items' => [$item]] + $b, $b['items']);
        }
        if ($b['t'] === 'calc') {
            return array_map(static fn (string $l): array => ['t' => 'calc', 'lines' => [$l]], $b['lines']);
        }
        if ($b['t'] === 'para' && mb_strlen(implode(' ', $b['lines'])) > self::LONG) {
            $said = count($b['lines']) > 1 ? $b['lines'] : self::sentences($b['lines'][0]);
            if (count($said) > 1) {
                return array_map(static fn (string $s): array => ['t' => 'list', 'kind' => 'ul', 'start' => 1, 'items' => [['value' => 1, 'blocks' => [['t' => 'para', 'lines' => [$s]]]]], 'said' => true], $said);
            }
        }

        return [$b];
    }

    /** Joins a piece to the list or calculation it came from. @param list<array<string, mixed>> $blocks @param array<string, mixed> $piece */
    private static function append(array &$blocks, array $piece): void
    {
        $last = array_key_last($blocks);
        if ($last !== null && $piece['t'] === $blocks[$last]['t']) {
            $before = $blocks[$last];
            if ($piece['t'] === 'calc') {
                $blocks[$last]['lines'][] = $piece['lines'][0];
                return;
            }
            if ($piece['t'] === 'list' && $before['kind'] === $piece['kind'] && isset($before['said']) === isset($piece['said'])) {
                $blocks[$last]['items'][] = $piece['items'][0];
                return;
            }
        }
        $blocks[] = $piece;
    }

    /** Splits where a sentence ends, never inside bold words, links or fractions. @return list<string> */
    public static function sentences(string $text): array
    {
        $out = [''];
        foreach (preg_split('/(?<=[.!?]|[.!?]\*|[.!?]\*\*)\s+(?=[\p{Lu}“"*\[])/u', $text) ?: [$text] as $part) {
            $last = array_key_last($out);
            $open = $out[$last];
            $whole = $open !== '' && substr_count($open, '**') % 2 === 0 && substr_count(str_replace('**', '', $open), '*') % 2 === 0 && preg_match(self::SHORT_FORMS, $open) !== 1
                && substr_count($open, '{') === substr_count($open, '}') && substr_count($open, '[') === substr_count($open, ']') && substr_count($open, '(') === substr_count($open, ')');
            if ($whole) {
                $out[] = $part;
            } else {
                $out[$last] = ltrim($open . ' ' . $part);
            }
        }

        return $out;
    }

    /** How many lines something takes on a slide. @param list<array<string, mixed>> $blocks */
    private static function weight(array $blocks): float
    {
        $line = static fn (string $t): float => max(1.0, ceil(mb_strlen(NoteSections::plain($t)) / self::LINE));
        $sum = 0.0;
        foreach ($blocks as $b) {
            $sum += match ($b['t']) {
                'heading' => 1.2,
                'para' => array_sum(array_map($line, $b['lines'])) + 0.3,
                'calc' => count($b['lines']) * 1.2,
                'list' => array_sum(array_map(static fn (array $i): float => self::weight($i['blocks']), $b['items'])),
                'box' => 0.8 + self::weight($b['blocks']),
                'table' => 1 + count($b['rows']) * 0.9,
                default => 1.0,
            };
        }

        return $sum;
    }
}
