<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

use SmartCircle\Support\ReferenceTables;

/**
 * Reads the simple markup tutors write notes in and returns its blocks. This is the ONE place that decides what
 * the markup means: pages, printed handouts, slides, the board and imported documents all use these blocks.
 *
 * Blocks:
 *   heading {level 1-3, text}      para {lines}          calc {lines}      rule {}
 *   list {kind 1|a|A|i|I|ul, start, items: list<{value, blocks}>}
 *   box {variant, label, blocks}   table {head, rows, title, note, key}    missing {text}
 *
 * Rules worth knowing:
 *   - A box ("> Real life: ...") goes on until a blank line, whether or not the next lines start with ">".
 *     A line with only ">" is an empty line inside the box. (A heading also ends it: headings start a new part.)
 *   - In a "Stop and think" box, what follows a line that starts with "Answer:" stays closed until it is asked for (answer()).
 *   - Numbering goes on after a paragraph, picture, table or box, even when the writer types 1 again. A typed
 *     number other than 1 is always kept. A heading or a "---" line starts again at 1.
 *   - Lists inside lists: indent them, or simply use the next kind (1. then a) then i) then -).
 */
final class NoteParser
{
    /** Labels that start a box, and the colour each gives it. */
    private const LABELS = [
        'real life' => 'life', 'in real life' => 'life', 'where it is used' => 'life', "where it's used" => 'life', 'reality' => 'life',
        'why it matters' => 'life', 'did you know' => 'life', 'remember' => 'key', 'key idea' => 'key',
        'key point' => 'key', 'note' => 'key', 'tip' => 'tip', 'example' => 'tip', 'careful' => 'warn', 'warning' => 'warn',
        'imagine' => 'imagine', 'think of' => 'imagine', 'picture this' => 'imagine',
        'stop and think' => 'think', 'try it' => 'think',
        'new word' => 'word', 'new words' => 'word', 'key word' => 'word', 'key words' => 'word',
    ];
    /** Which list goes inside which when nothing is indented. */
    private const RANK = ['1' => 0, 'A' => 1, 'a' => 1, 'I' => 2, 'i' => 2, 'ul' => 3];
    private const MAX_DEPTH = 6;

    /** @return list<array<string, mixed>> */
    public static function parse(string $text): array
    {
        return self::blocks(explode("\n", str_replace(["\r\n", "\r", "\u{2028}"], "\n", $text)), 0);
    }

    /**
     * The headings (# and ##) of a section, with the anchors the page gives them.
     * @return list<array{level: int, text: string, id: string}>
     */
    public static function headings(string $text, string $prefix): array
    {
        $out = [];
        $n = 0;
        foreach (self::parse($text) as $b) {
            if ($b['t'] === 'heading' && ++$n && $b['level'] <= 2) {
                $out[] = ['level' => $b['level'], 'text' => $b['text'], 'id' => self::anchor($prefix, $n)];
            }
        }

        return $out;
    }

    public static function anchor(string $prefix, int $n): string
    {
        return $prefix . '-h' . $n;
    }

    /** Splits "| a | b |" into its cells. @return list<string> */
    public static function cells(string $row): array
    {
        return array_map('trim', explode('|', (string) preg_replace('/^\||\|$/', '', trim($row))));
    }

    /** True for a "|---|:---:|" separator row. */
    public static function isSeparator(string $row): bool
    {
        return (bool) preg_match('/^\s*\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?\s*$/', $row);
    }

    /** @param list<string> $lines @return list<array<string, mixed>> */
    private static function blocks(array $lines, int $depth): array
    {
        $out = [];
        $open = '';       // para | calc | box | table | list
        $buffer = [];
        $blank = false;   // a blank line was seen while a list is open
        $counter = 0;     // the last top-level number, so numbering can go on

        $close = static function () use (&$out, &$open, &$buffer, &$blank, &$counter, $depth): void {
            foreach ($open === '' ? [] : match ($open) {
                'para', 'calc' => [['t' => $open, 'lines' => $buffer]],
                'box' => [self::box($buffer, $depth)],
                'table' => self::table($buffer),
                default => self::lists($buffer, $counter, $depth),
            } as $b) {
                $out[] = $b;
            }
            [$open, $buffer, $blank] = ['', [], false];
        };
        $add = static function (string $kind, mixed $line) use (&$open, &$buffer, $close): void {
            if ($open !== $kind) {
                $close();
                $open = $kind;
            }
            $buffer[] = $line;
        };

        foreach ($lines as $raw) {
            $t = rtrim($raw);
            if (trim($t) === '') {
                if ($open === 'list') {
                    $blank = true; // the list may go on after it
                } else {
                    $close();
                }
                continue;
            }
            if ($open === 'box' && $depth < self::MAX_DEPTH && preg_match('/^#{1,3}\s/', $t) !== 1) {
                $buffer[] = (string) preg_replace('/^\s*>\s?/', '', $t);
                continue;
            }
            $item = self::item($t);
            if ($item !== null) {
                $add('list', $item);
                $blank = false;
                continue;
            }
            if ($open === 'list' && preg_match('/^(?: {2,}|\t)/', $t) === 1) {
                $last = array_key_last($buffer); // an indented line belongs to the item above it
                if ($blank) {
                    $buffer[$last]['lines'][] = '';
                    $blank = false;
                }
                $buffer[$last]['lines'][] = ltrim($t);
                continue;
            }
            if (preg_match('/^\s*\|.*$/', $t) === 1) {
                $add('table', $t);
            } elseif (preg_match('/^\s*\[table:\s*([A-Za-z0-9]+)\s*\]\s*$/', $t, $m) === 1) {
                $close();
                $ref = ReferenceTables::get($m[1]);
                $out[] = $ref === null ? ['t' => 'missing', 'text' => trim($t)]
                    : ['t' => 'table', 'head' => $ref['cols'], 'rows' => $ref['rows'], 'title' => $ref['title'], 'note' => $ref['note'] ?? '', 'key' => $m[1]];
            } elseif (preg_match('/^\s*>\s?(.*)$/', $t, $m) === 1) {
                $add('box', $m[1]);
            } elseif (preg_match('/^=\s+(.+)$/', ltrim($t), $m) === 1) {
                $add('calc', $m[1]);
            } elseif (preg_match('/^\s*(?:-{3,}|\*{3,}|_{3,})$/', $t) === 1) {
                $close();
                $out[] = ['t' => 'rule'];
                $counter = 0;
            } elseif (preg_match('/^(#{1,3})\s+(.+)$/', $t, $m) === 1) {
                $close();
                $out[] = ['t' => 'heading', 'level' => strlen($m[1]), 'text' => $m[2]];
                $counter = 0;
            } else {
                $add('para', $t);
            }
        }
        $close();

        return $out;
    }

    /** One list line, or null. @return array{indent: int, mark: string, lines: list<string>}|null */
    private static function item(string $line): ?array
    {
        if (preg_match('/^(\s*)(?:([-*•])|(\d{1,3})[.)]|\(?([a-z]|[ivxl]{2,6}|[A-Z]|[IVXL]{2,6})\))\s+(.+)$/u', $line, $m) !== 1) {
            return null;
        }
        $mark = $m[2] !== '' ? '-' : ($m[3] !== '' ? $m[3] : $m[4]);
        if (preg_match('/^[a-z]{2,}$/i', $mark) === 1 && self::roman($mark) === null) {
            return null;
        }

        return ['indent' => strlen(str_replace("\t", '    ', $m[1])), 'mark' => $mark, 'lines' => [$m[5]]];
    }

    /** @param list<string> $lines @return array<string, mixed> */
    private static function box(array $lines, int $depth): array
    {
        [$variant, $label] = ['life', ''];
        if (preg_match('/^\s*([A-Za-z\' ]{2,20}?)\s*([:?])\s*(.*)$/u', $lines[0], $m) === 1 && isset(self::LABELS[strtolower(trim($m[1]))])) {
            [$variant, $label, $lines[0]] = [self::LABELS[strtolower(trim($m[1]))], trim($m[1]) . $m[2], $m[3]];
        }

        return ['t' => 'box', 'variant' => $variant, 'label' => $label, 'blocks' => self::blocks($lines, $depth + 1)];
    }

    /**
     * The blocks of a "Stop and think" box: the question, and what follows "Answer:".
     * @param list<array<string, mixed>> $blocks
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    public static function answer(array $blocks): array
    {
        foreach ($blocks as $i => $b) {
            foreach ($b['t'] === 'para' ? $b['lines'] : [] as $k => $line) {
                if (preg_match('/^\s*Answer:\s*(.*)$/u', $line, $m) !== 1) {
                    continue;
                }
                $para = static fn (array $lines): array => $lines === [] ? [] : [['t' => 'para', 'lines' => $lines]];

                return [
                    [...array_slice($blocks, 0, $i), ...$para(array_slice($b['lines'], 0, $k))],
                    [...$para([...($m[1] === '' ? [] : [$m[1]]), ...array_slice($b['lines'], $k + 1)]), ...array_slice($blocks, $i + 1)],
                ];
            }
        }

        return [$blocks, []];
    }

    /** @param list<string> $rows @return list<array<string, mixed>> */
    private static function table(array $rows): array
    {
        $data = array_map([self::class, 'cells'], array_values(array_filter($rows, static fn (string $r): bool => !self::isSeparator($r))));

        return $data === [] ? [] : [['t' => 'table', 'head' => $data[0], 'rows' => array_slice($data, 1), 'title' => '', 'note' => '', 'key' => '']];
    }

    /**
     * Turns list lines into lists inside lists.
     * @param list<array{indent: int, mark: string, lines: list<string>}> $lines
     * @return list<array<string, mixed>>
     */
    private static function lists(array $lines, int &$counter, int $depth): array
    {
        $roots = [];
        /** @var list<object> $stack open lists, outermost first: kind, start, indent, next, items */
        $stack = [];
        foreach ($lines as $at => $l) {
            while (count($stack) > 1 && end($stack)->indent > $l['indent']) {
                array_pop($stack);
            }
            [$kind, $number] = self::kind($l['mark'], $stack);
            $top = end($stack) ?: null;
            $inside = $top !== null && $l['indent'] >= $top->indent + 2;
            if ($top !== null && !$inside && $kind !== $top->kind) {
                $inside = self::RANK[$kind] > self::RANK[$top->kind];
                for ($i = count($stack) - 1; !$inside && $i >= 0; $i--) {
                    if ($stack[$i]->kind === $kind || $i === 0 || $stack[$i - 1]->indent < $l['indent'] - 1) {
                        $stack = array_slice($stack, 0, $stack[$i]->kind === $kind ? $i + 1 : $i);
                        break;
                    }
                }
                $top = end($stack) ?: null;
                $inside = $inside || ($top !== null && $top->kind !== $kind);
            }
            if ($top === null || ($inside && count($stack) < self::MAX_DEPTH)) {
                if ($top === null && $kind === '1' && $number === 1 && $counter > 0 && !self::startsAgain($lines, $at)) {
                    $number = $counter + 1; // 1. 1. 1. goes on after a paragraph
                }
                $list = (object) ['kind' => $kind, 'start' => $number, 'indent' => $l['indent'], 'next' => $number, 'items' => []];
                if ($top === null) {
                    $roots[] = $list;
                } else {
                    $top->items[array_key_last($top->items)]->lists[] = $list;
                }
                $stack[] = $top = $list;
            }
            // 1. 1. 1. counts up; any other number the writer typed is kept.
            $value = $number === $top->next || $number === 1 || $number === $top->next - 1 ? $top->next : $number;
            $top->items[] = (object) ['value' => $value, 'lines' => $l['lines'], 'lists' => []];
            $top->next = $value + 1;
            if (count($stack) === 1 && $top->kind === '1') {
                $counter = $value;
            }
        }

        return array_map(static fn (object $r): array => self::listBlock($r, $depth), $roots);
    }

    /** A list typed 1. 2. 3. is a new list, even after another one. @param list<array{indent: int, mark: string, lines: list<string>}> $lines */
    private static function startsAgain(array $lines, int $at): bool
    {
        foreach (array_slice($lines, $at + 1) as $l) {
            if ($l['indent'] <= $lines[$at]['indent'] && preg_match('/\d+/', $l['mark'], $m) === 1) {
                return $m[0] === '2';
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private static function listBlock(object $list, int $depth): array
    {
        return ['t' => 'list', 'kind' => $list->kind, 'start' => $list->start, 'items' => array_map(static fn (object $i): array => [
            'value' => $i->value,
            'blocks' => self::joined([
                ...($depth < self::MAX_DEPTH ? self::blocks($i->lines, $depth + 1) : [['t' => 'para', 'lines' => $i->lines]]),
                ...array_map(static fn (object $l): array => self::listBlock($l, $depth), $i->lists),
            ]),
        ], $list->items)];
    }

    /** "1. a) x" and then "b) y" on the next line are one lettered list. @param list<array<string, mixed>> $blocks @return list<array<string, mixed>> */
    private static function joined(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $b) {
            $last = array_key_last($out);
            if ($last !== null && $b['t'] === 'list' && $out[$last]['t'] === 'list' && $out[$last]['kind'] === $b['kind']
                && ($b['kind'] === 'ul' || end($out[$last]['items'])['value'] + 1 === $b['start'])) {
                array_push($out[$last]['items'], ...$b['items']);
            } else {
                $out[] = $b;
            }
        }

        return $out;
    }

    /**
     * What kind of list a mark belongs to. "i)" may be a letter (after h) or a Roman number.
     * @param list<object> $stack @return array{0: string, 1: int}
     */
    private static function kind(string $mark, array $stack): array
    {
        if ($mark === '-') {
            return ['ul', 1];
        }
        if (ctype_digit($mark)) {
            return ['1', (int) $mark];
        }
        $upper = ctype_upper($mark);
        $roman = self::roman($mark);
        $letter = strlen($mark) === 1 ? ord(strtolower($mark)) - 96 : null;
        foreach (array_reverse($stack) as $list) {
            if ($letter !== null && $list->kind === ($upper ? 'A' : 'a') && $list->next === $letter) {
                return [$list->kind, $letter];
            }
            if ($roman !== null && $list->kind === ($upper ? 'I' : 'i') && $list->next === $roman) {
                return [$list->kind, $roman];
            }
        }

        return $roman !== null && ($letter === null || $roman === 1) ? [$upper ? 'I' : 'i', $roman] : [$upper ? 'A' : 'a', (int) $letter];
    }

    private static function roman(string $s): ?int
    {
        for ($n = 1; $n <= 60; $n++) {
            if (self::toRoman($n) === strtolower($s)) {
                return $n;
            }
        }

        return null;
    }

    /** 4 => iv (lists up to 89) */
    public static function toRoman(int $n): string
    {
        $out = '';
        foreach (['l' => 50, 'xl' => 40, 'x' => 10, 'ix' => 9, 'v' => 5, 'iv' => 4, 'i' => 1] as $r => $v) {
            $out .= str_repeat($r, intdiv($n, $v));
            $n %= $v;
        }

        return $out;
    }
}
