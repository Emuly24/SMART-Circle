<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

/** Writes blocks (NoteParser) back as markup. Reading the result again gives the same blocks. */
final class NoteWriter
{
    /** @param list<array<string, mixed>> $blocks */
    public static function write(array $blocks): string
    {
        return implode("\n\n", array_map([self::class, 'block'], $blocks));
    }

    /** @param array<string, mixed> $b */
    private static function block(array $b): string
    {
        return match ($b['t']) {
            'heading' => str_repeat('#', $b['level']) . ' ' . $b['text'],
            'para' => implode("\n", $b['lines']),
            'calc' => implode("\n", array_map(static fn (string $l): string => '= ' . $l, $b['lines'])),
            'rule' => '---',
            'missing' => $b['text'],
            'table' => $b['key'] !== '' ? '[table: ' . $b['key'] . ']' : self::table($b),
            'box' => self::box($b),
            default => self::list($b, 0),
        };
    }

    /** @param array<string, mixed> $b */
    private static function table(array $b): string
    {
        $row = static fn (array $cells): string => '| ' . implode(' | ', $cells) . ' |';

        return implode("\n", [$row($b['head']), $row(array_fill(0, count($b['head']), '---')), ...array_map($row, $b['rows'])]);
    }

    /** @param array<string, mixed> $b */
    private static function box(array $b): string
    {
        $body = self::write($b['blocks']);
        $text = $b['label'] === '' ? $body : rtrim($b['label'] . (($b['blocks'][0]['t'] ?? 'para') === 'para' ? ' ' : "\n") . $body);

        return implode("\n", array_map(static fn (string $l): string => rtrim('> ' . $l), explode("\n", $text)));
    }

    /** @param array<string, mixed> $list */
    private static function list(array $list, int $indent): string
    {
        $out = [];
        foreach ($list['items'] as $item) {
            $mark = self::mark((string) $list['kind'], (int) $item['value']);
            $pad = str_repeat(' ', $indent);
            $lines = [];
            foreach ($item['blocks'] as $i => $b) {
                if ($b['t'] === 'list') {
                    $inner = self::list($b, $indent + 3);
                    $lines[] = $i === 0 ? $pad . $mark . ' ' . ltrim($inner) : $inner;
                    continue;
                }
                $text = explode("\n", self::block($b));
                foreach ($text as $k => $line) {
                    $first = $i === 0 && $k === 0;
                    if ($i > 0 && $k === 0) {
                        $lines[] = '';
                    }
                    $lines[] = $first ? $pad . $mark . ' ' . $line : rtrim($pad . '   ' . $line);
                }
            }
            $out[] = implode("\n", $lines);
        }

        return implode("\n", $out);
    }

    private static function mark(string $kind, int $n): string
    {
        return match ($kind) {
            'ul' => '-',
            '1' => $n . '.',
            'a' => chr(96 + max(1, min(26, $n))) . ')',
            'A' => chr(64 + max(1, min(26, $n))) . ')',
            'i' => NoteParser::toRoman($n) . ')',
            default => strtoupper(NoteParser::toRoman($n)) . ')',
        };
    }
}
