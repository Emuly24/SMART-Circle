<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\View;

use SmartCircle\Application\Notes\NoteParser;
use SmartCircle\Support\NoteLink;
use SmartCircle\Support\Symbols;

/**
 * Turns notes into safe HTML: NoteParser decides what each line is, and this gives it the brand's HTML.
 * Everything is escaped FIRST; only the patterns below become tags. Used by every page that shows notes, by the
 * printed handout and by the lesson board, so they always look the same.
 *
 *   # Heading   ## Smaller heading   ### Small heading       - item   1. item   a) item   i) item
 *   > Real life: ...  a box       = v = u + at  a centred equation step       | a | b |  a table row
 *   [table: bondEnthalpy]  a standard table        ---  a dividing line (numbering starts again)
 *   **bold**   *italic*   H_2O  CO_{2}  x^2  10^{-3}   frac{a}{b}   \alpha \Delta \deg ...
 *   ->  →     <-  ←     <=>  ⇌     <=  ≤   >=  ≥   !=  ≠   +-  ±   sqrt  √
 *   [words](note:12)  [words](table:indicators)  [words](https://...)   links (Support\NoteLink)
 * A blank line starts a new paragraph. The formatting guide (partials/formatting_guide.php) shows all of it.
 */
final class NoteMarkup
{
    /** @param string $anchor when given, headings get ids (for the table of contents) that start with it */
    public static function render(string $text, string $anchor = ''): string
    {
        $n = 0;
        $html = [];
        foreach (NoteParser::parse($text) as $b) {
            $html[] = $b['t'] === 'heading' && $anchor !== ''
                ? self::heading($b, ' id="' . e(NoteParser::anchor($anchor, ++$n)) . '" tabindex="-1"')
                : self::block($b);
        }

        return implode("\n", $html);
    }

    /** Blocks that were read already (slides). @param list<array<string, mixed>> $blocks */
    public static function blocks(array $blocks): string
    {
        return implode("\n", array_map([self::class, 'block'], $blocks));
    }

    /**
     * The table of contents of a page of notes.
     * @param array<string, string> $sections anchor prefix => the section's text
     * @return list<array{level: int, html: string, id: string}>
     */
    public static function contents(array $sections): array
    {
        $out = [];
        foreach ($sections as $anchor => $text) {
            foreach (NoteParser::headings($text, (string) $anchor) as $h) {
                $out[] = ['level' => $h['level'], 'html' => (string) preg_replace('#<span class="sr-only">[^<]*</span>|</?a\b[^>]*>#', '', self::inline($h['text'])), 'id' => $h['id']];
            }
        }

        return $out;
    }

    /** A standard table on its own, for links to it. */
    public static function standardTable(string $key): string
    {
        return self::render('[table: ' . $key . ']');
    }

    /** @param array<string, mixed> $b */
    private static function block(array $b): string
    {
        return match ($b['t']) {
            'heading' => self::heading($b, ''),
            'para' => '<p>' . self::lines($b['lines']) . '</p>',
            'calc' => '<div class="note-calc">' . implode('', array_map(static fn (string $l): string => '<p class="note-eq">' . self::math($l) . '</p>', $b['lines'])) . '</div>',
            'rule' => '<hr class="note-rule">',
            'missing' => '<p class="muted">' . self::inline($b['text']) . ' (no such table)</p>',
            'table' => self::table($b),
            'box' => self::box($b),
            default => self::list($b),
        };
    }

    /** @param array<string, mixed> $b */
    private static function heading(array $b, string $id): string
    {
        $tag = 'h' . ($b['level'] + 1);

        return "<$tag$id>" . self::inline($b['text']) . "</$tag>";
    }

    /** @param list<string> $lines */
    private static function lines(array $lines): string
    {
        return implode('<br>', array_map([self::class, 'inline'], $lines));
    }

    /** @param array<string, mixed> $b */
    private static function list(array $b): string
    {
        $next = $b['start'];
        $items = '';
        foreach ($b['items'] as $item) {
            $items .= $b['kind'] !== 'ul' && $item['value'] !== $next ? '<li value="' . (int) $item['value'] . '">' : '<li>';
            $next = $item['value'] + 1;
            foreach ($item['blocks'] as $i => $inner) {
                $items .= $i === 0 && $inner['t'] === 'para' ? self::lines($inner['lines']) : self::block($inner);
            }
            $items .= '</li>';
        }
        if ($b['kind'] === 'ul') {
            return "<ul>$items</ul>";
        }
        $type = $b['kind'] === '1' ? '' : ' type="' . $b['kind'] . '" class="note-ol-' . strtolower($b['kind']) . (ctype_upper($b['kind']) ? '-upper' : '') . '"';

        return "<ol$type" . ($b['start'] !== 1 ? ' start="' . (int) $b['start'] . '"' : '') . ">$items</ol>";
    }

    /** @param array<string, mixed> $b */
    private static function box(array $b): string
    {
        $label = $b['label'] === '' ? '' : '<span class="note-callout__label">' . self::inline($b['label']) . '</span> ';
        [$blocks, $answer] = $b['variant'] === 'think' ? NoteParser::answer($b['blocks']) : [$b['blocks'], []];
        $first = ($blocks[0]['t'] ?? '') === 'para' ? self::lines(array_shift($blocks)['lines']) : '';
        $body = $blocks === [] ? $label . $first
            : ($label . $first === '' ? '' : '<p>' . trim($label . $first) . '</p>') . implode('', array_map([self::class, 'block'], $blocks));

        if ($answer !== []) {
            $body = (str_starts_with($body, '<') && $blocks !== [] ? $body : '<p>' . trim($label . $first) . '</p>')
                . '<details class="note-answer"><summary>Show the answer</summary><div>' . self::blocks($answer) . '</div></details>';
        }

        return '<aside class="note-callout note-callout--' . $b['variant'] . '">' . $body . '</aside>';
    }

    /** On paper and on the lesson board nobody can tap, so the answers stand open. */
    public static function openAnswers(string $html): string
    {
        return str_replace(['<details class="note-answer"><summary>Show the answer</summary><div>', '</div></details></aside>'], ['<div class="note-answer"><p><strong>Answer</strong></p>', '</div></aside>'], $html);
    }

    /** @param array<string, mixed> $t */
    private static function table(array $t): string
    {
        $width = max(count($t['head']), ...array_map('count', $t['rows'] ?: [[]]));
        $line = static fn (array $r, string $tag): string => '<tr>' . implode('', array_map(
            static fn (string $v): string => "<$tag>" . self::inline($v) . "</$tag>",
            array_pad($r, $width, '')
        )) . '</tr>';

        return '<div class="note-table-wrap"><table class="note-table">'
            . ($t['title'] !== '' ? '<caption>' . self::inline($t['title']) . '</caption>' : '')
            . '<thead>' . $line($t['head'], 'th') . '</thead><tbody>' . implode('', array_map(static fn (array $r): string => $line($r, 'td'), $t['rows'])) . '</tbody></table>'
            . ($t['note'] !== '' ? '<p class="note-table__note">' . self::inline($t['note']) . '</p>' : '') . '</div>';
    }

    /** An equation line: inline patterns, plus a single * as a times sign; **bold** stays bold. */
    public static function math(string $text): string
    {
        return self::inline((string) preg_replace('/\*\*(?=\S)([^*]+?)(?<=\S)\*\*(*SKIP)(*F)|\*/', '×', $text));
    }

    /** Links, then the other inline patterns on ESCAPED text. */
    public static function inline(string $text): string
    {
        $links = [];
        $text = (string) preg_replace_callback(
            '/\[([^\[\]\n]{1,200})\]\(((?:[^()\s]|\([^()\s]*\)){1,600})\)/u',
            static function (array $m) use (&$links): string {
                $to = NoteLink::resolve($m[2]);
                if ($to === null) {
                    return $m[0]; // not a link: [Cu(NH_3)_4](aq), or an address that is not allowed
                }
                $links[] = '<a href="' . e($to['href']) . '"' . ($to['external'] ? ' target="_blank" rel="noopener noreferrer" class="note-link--out"' : '') . '>'
                    . self::patterns($m[1]) . ($to['external'] ? '<span class="sr-only"> (another website)</span>' : '') . '</a>';

                return "\x02" . (count($links) - 1) . "\x03";
            },
            str_replace(["\x02", "\x03"], '', $text)
        );

        return (string) preg_replace_callback('/\x02(\d+)\x03/', static fn (array $m): string => $links[(int) $m[1]], self::patterns($text));
    }

    private static function patterns(string $text): string
    {
        $s = htmlspecialchars(Symbols::replace($text), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $s = str_replace(['&lt;=&gt;', '-&gt;', '&lt;-', '&lt;=', '&gt;=', '!=', '+-', 'sqrt'], ['⇌', '→', '←', '≤', '≥', '≠', '±', '√'], $s);
        $s = (string) preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s);
        $s = (string) preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/u', '<em>$1</em>', $s);
        // A nuclide such as ^{238}_{92}U: the two numbers stand one above the other, before the symbol
        $s = (string) preg_replace('/\^\{(\d{1,3})\}_\{([-−]?\d{1,3})\}(?=[A-Za-z])/u', '<span class="nuclide"><sup>$1</sup><sub>$2</sub></span>', $s);
        $s = (string) preg_replace('/\^\{([^}]{1,20})\}/u', '<sup>$1</sup>', $s);
        $s = (string) preg_replace('/\^(-?[0-9a-zA-Z+]{1,6})/u', '<sup>$1</sup>', $s);
        $s = (string) preg_replace('/_\{([^}]{1,20})\}/u', '<sub>$1</sub>', $s);
        $s = (string) preg_replace('/(?<=[A-Za-z)\]])_([0-9]{1,3})/u', '<sub>$1</sub>', $s);
        $s = (string) preg_replace('/frac\{([^{}]{1,60})\}\{([^{}]{1,60})\}/u', '<span class="frac"><span class="frac__n">$1</span><span class="frac__d">$2</span></span>', $s);

        return $s;
    }
}
