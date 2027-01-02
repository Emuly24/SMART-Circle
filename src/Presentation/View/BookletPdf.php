<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\View;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use SmartCircle\Support\Pdf\PdfDocument;
use SmartCircle\Support\Pdf\PdfFont;
use SmartCircle\Support\Pdf\PdfImage;
use SmartCircle\Support\Pdf\PdfSvg;

/**
 * Lays out the HTML of templates/booklet/booklet.php on A4 pages. The words come only from that template, so the PDF
 * and the page to print can never differ. What follows decides how each part looks on paper.
 *
 * Importance shows through size, weight, space and lines, never through colour alone: many people print in grey.
 */
final class BookletPdf
{
    /** Change it when the same HTML should give another PDF: it makes all kept files new. */
    public const VERSION = '3';
    /** The brand's colours (the light theme of app.css; a unit test compares them). */
    public const COLORS = [
        'blue' => '1D4E89', 'blue-tint' => 'E8EEF6', 'green' => '1F9D6B', 'green-text' => '157A52', 'green-tint' => 'E6F5EE',
        'amber' => 'F2A900', 'amber-tint' => 'FEF6E0', 'amber-text' => '7A5200', 'red' => 'B42318', 'red-tint' => 'FDECEA', 'violet' => '7B3FA0', 'violet-tint' => 'F3ECF8',
        'ink' => '14213D', 'slate' => '5B6577', 'mist' => 'F4F6FA', 'line' => 'E3E8EF', 'field-border' => 'C4CDD9', 'white' => 'FFFFFF',
        'subject-mathematics' => 'C2410C', 'subject-physics' => '1D4E89', 'subject-chemistry' => '7B3FA0', 'subject-biology' => '157A52',
        'subject-agriculture' => '6B5B0B', 'subject-english' => 'BE185D',
    ];
    /** Text styles: [font, size, colour, space before, space after, leading]. */
    private const TEXT = [
        'p' => ['regular', 10.8, 'ink', 0, 8, 1.52], 'h2' => ['title', 18, 'blue', 20, 12, 1.25], 'h3' => ['bold', 13, 'green-text', 14, 5, 1.3], 'h4' => ['bold', 11.3, 'ink', 11, 4, 1.35],
        'bk-lead' => ['regular', 12.2, 'ink', 0, 8, 1.55], 'bk-small' => ['regular', 9.2, 'slate', 2, 6, 1.45], 'bk-invite__title' => ['bold', 13, 'blue', 0, 3, 1.3],
        'bk-dedication' => ['italic', 12.5, 'ink', 26, 30, 1.5], 'bk-thanks' => ['title', 14, 'blue', 22, 0, 1.3], 'note-eq' => ['bold', 12, 'blue', 2, 2, 1.5],
        'figcaption' => ['italic', 9.4, 'slate', 5, 0, 1.4], 'caption' => ['bold', 11, 'blue', 4, 5, 1.35], 'note-table__note' => ['regular', 9, 'slate', 5, 4, 1.4], 'muted' => ['regular', 10, 'slate', 0, 6, 1.45],
    ];
    private const CENTERED = ['bk-dedication', 'note-eq', 'figcaption', 'bk-thanks'];
    private const BOXES = ['life' => ['amber-tint', 'amber', 'amber-text'], 'key' => ['blue-tint', 'blue', 'blue'], 'tip' => ['green-tint', 'green', 'green-text'], 'warn' => ['red-tint', 'red', 'red'],
        'imagine' => ['violet-tint', 'violet', 'violet'], 'think' => ['mist', 'amber', 'amber-text'], 'word' => ['mist', 'slate', 'ink']];
    private const PICTURES = ['bk-pale-blue' => 'D7E2EF', 'bk-pale-green' => 'D2ECDF', 'bk-pale-line' => 'C4CDD9', 'bk-amber-fill' => 'F2A900', 'bk-ink-fill' => '14213D'];

    private const TOP = 62.0;
    private const BOTTOM = 772.0;
    private const SIDE = 60.0;

    private PdfDocument $pdf;
    private int $page = -1;
    private float $y = self::TOP;
    private float $left = self::SIDE;
    private float $right = PdfDocument::WIDTH - self::SIDE;
    /** @var list<array{x: float, w: float, top: float, mark: int, fill: string, rule: string}> boxes that are open */
    private array $open = [];
    /** @var array{text: string, color: string, tick: bool}|null what stands before the next line of a list */
    private ?array $marker = null;
    /** @var list<array{int, float, string, float}> lines of the contents that wait for their page number */
    private array $numbers = [];
    private float $gap = 0;

    /**
     * @param \Closure(string): ?string $file the file on the server behind a picture's address
     * @param string $home the site's address, for links that start with "/"
     */
    private function __construct(private readonly \Closure $file, private readonly string $home, private readonly string $title, private readonly string $foot)
    {
        $this->pdf = new PdfDocument();
    }

    public static function available(): bool
    {
        return class_exists(DOMDocument::class) && function_exists('gzcompress');
    }

    /**
     * @param \Closure(string): ?string $file
     * @return array{data: string, pages: int, commands: list<string>}
     */
    public static function make(string $html, \Closure $file, string $home, string $title, string $author, string $about): array
    {
        $b = new self($file, rtrim($home, '/'), $title, 'SMART Circle — ' . preg_replace('#^https?://#', '', rtrim($home, '/')));
        $doc = new DOMDocument();
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        foreach ($doc->getElementsByTagName('section') as $section) {
            if ($section->hasAttribute('data-page')) {
                $b->section($section);
            }
        }
        $b->finish();

        return ['data' => $b->pdf->output(['Title' => $title, 'Author' => $author, 'Subject' => $about]), 'pages' => $b->pdf->pageCount(), 'commands' => $b->pdf->commands()];
    }

    /* ---------- Pages ---------- */

    private function section(DOMElement $s): void
    {
        $this->newPage();
        if ($s->getAttribute('data-page') === 'cover') {
            $this->cover($s);
        } else {
            $this->children($s);
        }
    }

    private function newPage(): void
    {
        $open = $this->open;
        while ($this->open !== []) {
            $this->closeBox(self::BOTTOM);
        }
        $this->page = $this->pdf->addPage();
        $this->y = self::TOP;
        $this->gap = 0;
        foreach ($open as $o) {
            $this->open[] = ['top' => $this->y, 'mark' => $this->pdf->mark($this->page)] + $o;
            $this->y += 9;
        }
    }

    private function room(float $height): bool
    {
        return $this->y + $height <= self::BOTTOM;
    }

    /** Space between two parts: the larger of the two, and none at the top of a page. */
    private function space(float $before): void
    {
        if ($this->y > self::TOP + 0.1 || $this->open !== []) {
            $this->y += max($this->gap, $before);
        }
        $this->gap = 0;
    }

    private function finish(): void
    {
        foreach ($this->numbers as [$page, $y, $place, $right]) {
            $at = $this->pdf->placeOf($place);
            if ($at !== null) {
                $n = (string) ($at[0] + 1);
                $this->pdf->text($page, $right - PdfFont::width('regular', $n) * 10.8, $y, $n, 'regular', 10.8, self::color('ink'));
            }
        }
        $end = PdfDocument::WIDTH - self::SIDE;
        $slate = self::color('slate');
        for ($p = 1; $p < $this->pdf->pageCount(); $p++) {
            $this->pdf->line($p, self::SIDE, 792, $end, 792, 0.7, self::color('field-border'));
            $this->pdf->text($p, self::SIDE, 806, $this->foot, 'regular', 8.6, $slate);
            $n = (string) ($p + 1);
            $this->pdf->text($p, $end - PdfFont::width('bold', $n) * 10, 806.4, $n, 'bold', 10, self::color('ink'));
            $title = mb_strlen($this->title) > 52 ? mb_substr($this->title, 0, 50) . '…' : $this->title;
            $this->pdf->text($p, $end - 26 - PdfFont::width('regular', $title) * 8.6, 806, $title, 'regular', 8.6, $slate);
        }
    }

    private function cover(DOMElement $s): void
    {
        $find = static function (string $class) use ($s): ?DOMElement {
            foreach ($s->getElementsByTagName('*') as $e) {
                if (self::is($e, $class)) {
                    return $e;
                }
            }

            return null;
        };
        $subject = self::color('subject-' . (preg_match('/booklet--(\w+)/', $s->parentNode instanceof DOMElement ? $s->parentNode->getAttribute('class') : '', $m) === 1 ? $m[1] : 'physics'));
        if (($svg = $find('bk-cover__pattern')) !== null) {
            $this->pdf->draw($this->page, PdfSvg::commands($svg, 250, 430, 500, array_map([PdfSvg::class, 'rgb'], self::PICTURES)));
        }
        $this->pdf->box($this->page, 0, 0, 14, PdfDocument::HEIGHT, $subject);
        if (($logo = $find('bk-cover__logo')) !== null) {
            $this->y = 62;
            $this->svgFile($logo->getAttribute('src'), self::SIDE, 62, 168);
        }
        $this->y = 228;
        if (($kind = $find('bk-cover__kind')) !== null) {
            $this->paragraph($kind, ['bold', 12.5, 'ink', 0, 12, 1.3], 'left');
            $this->pdf->line($this->page, self::SIDE, $this->y, self::SIDE + 64, $this->y, 3.5, $subject);
            $this->y += 16;
        }
        if (($title = $find('bk-cover__title')) !== null) {
            $n = mb_strlen($title->textContent);
            $this->paragraph($title, ['title', $n > 90 ? 23 : ($n > 45 ? 29 : 37), 'blue', 0, 14, 1.16], 'left');
        }
        $this->space(0);
        if (($lead = $find('bk-cover__lead')) !== null) {
            $this->right -= 60;
            $this->paragraph($lead, ['regular', 13.5, 'ink', 4, 0, 1.5], 'left');
            $this->right += 60;
        }
        if (($facts = $find('bk-cover__facts')) !== null) {
            $rows = self::nodes($facts->getElementsByTagName('p'));
            $this->y = max($this->y + 24, 690 - 20 * count($rows));
            foreach ($rows as $p) {
                $this->paragraph($p, ['regular', 11, 'ink', 0, 4, 1.4], 'left');
                $this->space(0);
            }
        }
        if (($foot = $find('bk-cover__foot')) !== null) {
            $this->pdf->line($this->page, self::SIDE, 752, PdfDocument::WIDTH - self::SIDE, 752, 1, self::color('ink'));
            $this->pdf->text($this->page, self::SIDE, 772, trim($foot->textContent), 'bold', 11, self::color('ink'));
            $w = PdfFont::width('regular', $this->foot) * 10;
            $this->pdf->text($this->page, PdfDocument::WIDTH - self::SIDE - $w, 772, $this->foot, 'regular', 10, self::color('ink'));
        }
    }

    /* ---------- Blocks ---------- */

    private function children(DOMElement $e): void
    {
        $text = [];
        $drawn = [];
        foreach ($e->childNodes as $c) {
            if (in_array($c, $drawn, true)) {
                continue;
            }
            if ($c instanceof DOMText || ($c instanceof DOMElement && self::isInline($c))) {
                $text[] = $c;
                continue;
            }
            $this->loose($text);
            $text = [];
            if ($c instanceof DOMElement) {
                $drawn = self::withHeading($c);
                count($drawn) > 1 ? $this->together(fn () => array_map($this->block(...), $drawn)) : $this->block($c);
            }
        }
        $this->loose($text);
    }

    /**
     * A heading, the smaller headings right under it, and the box, picture or table they announce: these move to the next page as one.
     * Anything else stands alone.
     * @return list<DOMElement>
     */
    private static function withHeading(DOMElement $e): array
    {
        $all = [];
        for ($n = $e; $n !== null && in_array($n->tagName, ['h2', 'h3', 'h4'], true); $n = $n->nextElementSibling) {
            $all[] = $n;
        }
        $whole = $n !== null && (in_array($n->tagName, ['aside', 'figure', 'table'], true) || self::is($n, 'note-calc') || self::is($n, 'note-table-wrap'));

        return $all !== [] && $whole ? [...$all, $n] : [$e];
    }

    /** Words that stand directly in a box or a list, without a paragraph of their own. @param list<DOMNode> $nodes */
    private function loose(array $nodes): void
    {
        if (trim(implode('', array_map(static fn (DOMNode $n): string => $n->textContent, $nodes))) !== '') {
            [$font, $size, $color, $before, , $leading] = self::TEXT['p'];
            $this->paragraph($nodes, [$font, $size, $color, $before, 4, $leading], 'left');
        }
    }

    private function block(DOMElement $e): void
    {
        if ($e->getAttribute('id') !== '') {
            $this->space($e->tagName === 'h2' ? 16 : 8);
            $this->gap = 0;
        }
        $tag = $e->tagName;
        foreach (array_keys(self::TEXT) as $class) {
            if ($tag === $class || self::is($e, $class)) {
                $style = $class;
            }
        }
        match (true) {
            in_array($tag, ['h2', 'h3', 'h4'], true) => $this->heading($e),
            $tag === 'ul' || $tag === 'ol' => self::is($e, 'bk-toc') ? $this->contents($e) : $this->items($e),
            $tag === 'table' => $e->getElementsByTagName('tr')->length <= 12 ? $this->together(fn () => $this->table($e)) : $this->table($e),
            $tag === 'hr' => $this->rule(),
            $tag === 'svg' => null, // placed by the box it stands in
            $tag === 'img' => $this->picture($e, 60, false),
            $tag === 'figure' => $this->together(fn () => $this->figure($e)),
            $tag === 'aside' => $this->box($e, self::BOXES[preg_match('/note-callout--(\w+)/', $e->getAttribute('class'), $m) === 1 ? $m[1] : 'life'] ?? self::BOXES['life'], $e->getAttribute('class')),
            self::is($e, 'note-calc') => $this->box($e, ['blue-tint', 'blue', 'blue']),
            self::is($e, 'bk-invite') => $this->invite($e),
            self::is($e, 'bk-approval') => $this->box($e, ['green-tint', 'green', 'green-text']),
            isset($style) => $this->paragraph($e, self::TEXT[$style], in_array($style, self::CENTERED, true) ? 'center' : (($style === 'p' || $style === 'bk-lead') && $this->open === [] ? 'justify' : 'left')),
            default => $this->plain($e),
        };
    }

    private function plain(DOMElement $e): void
    {
        if ($e->getAttribute('id') !== '') {
            $this->pdf->place($e->getAttribute('id'), $this->page, $this->y);
        }
        $this->children($e);
    }

    private function heading(DOMElement $e): void
    {
        $style = self::TEXT[$e->tagName];
        $lines = count($this->lines([$e], $style, $this->right - $this->left));
        $under = in_array($e->nextElementSibling?->tagName, ['h3', 'h4'], true); // a smaller heading comes along
        $ahead = max($under ? 110 : 64, $this->pictureAhead($e));
        if (!$this->room(max($this->gap, $style[3]) + $lines * $style[1] * $style[5] + $ahead) && $this->y > self::TOP + 0.1) {
            $this->newPage(); // never alone at the foot of a page
        }
        $this->space($style[3]);
        $id = $e->getAttribute('id');
        if ($id !== '') {
            $this->pdf->place($id, $this->page, $this->y);
            $this->pdf->outline(trim((string) preg_replace('/\s+/u', ' ', $e->textContent)), (int) $e->tagName[1], $id);
        }
        $this->paragraph($e, [$style[0], $style[1], $style[2], 0, $style[4], $style[5]], 'left');
        if ($e->tagName === 'h2') {
            $this->pdf->line($this->page, $this->left, $this->y + 2, $this->left + 42, $this->y + 2, 3, self::color('green'));
            $this->y += 4;
        }
    }

    /** The height of the picture that comes straight after this heading, also when it stands in the next part of the page; 0 if none does. */
    private function pictureAhead(DOMElement $e): float
    {
        for ($at = $e; $at instanceof DOMElement && $at->nextElementSibling === null; $at = $at->parentNode) {
        }
        $n = $at instanceof DOMElement ? $at->nextElementSibling : null;
        while ($n !== null && in_array($n->tagName, ['div', 'section'], true)) {
            $n = $n->firstElementChild;
        }
        $img = $n?->tagName === 'figure' ? $n->getElementsByTagName('img')->item(0) : null;
        $path = $img !== null ? ($this->file)($img->getAttribute('src')) : null;
        $image = $path !== null && is_file($path) ? PdfImage::read($path) : null;

        return $image === null ? 0.0 : $image['height'] * $this->scale($image, 300) + 40;
    }

    /** 96 dots to the inch at most, so that no picture is blown up. @param array<string, mixed> $image */
    private function scale(array $image, float $most): float
    {
        return min(($this->right - $this->left) / $image['width'], $most / $image['height'], 0.75);
    }

    private function rule(): void
    {
        $this->space(12);
        $this->pdf->line($this->page, $this->left, $this->y, $this->right, $this->y, 1, self::color('field-border'));
        $this->gap = 14;
    }

    private function items(DOMElement $list): void
    {
        $this->space(2);
        $goals = self::is($list, 'bk-goals');
        $n = (int) ($list->getAttribute('start') ?: 1);
        $type = $list->getAttribute('type') ?: '1';
        foreach ($list->childNodes as $li) {
            if (!$li instanceof DOMElement) {
                continue;
            }
            $n = $li->hasAttribute('value') ? (int) $li->getAttribute('value') : $n;
            $this->space(0);
            $indent = $goals ? 24 : 20;
            $this->left += $indent;
            $this->marker = ['text' => $list->tagName === 'ul' ? '•' : self::number($n, $type), 'color' => 'green-text', 'tick' => $goals];
            $this->children($li);
            $this->marker = null;
            $this->left -= $indent;
            $this->gap = min(max($this->gap, 3), $goals ? 7 : 4);
            $n++;
        }
        $this->gap = 9;
    }

    /** The marker of a numbered list, as the page shows it: 1. a) i) A) I) */
    public static function number(int $n, string $type): string
    {
        if ($type === 'a' || $type === 'A') {
            $s = '';
            for ($v = max(1, $n); $v > 0; $v = intdiv($v - 1, 26)) {
                $s = chr(97 + ($v - 1) % 26) . $s;
            }

            return ($type === 'a' ? $s : strtoupper($s)) . ')';
        }
        if ($type === 'i' || $type === 'I') {
            $s = '';
            foreach (['m' => 1000, 'cm' => 900, 'd' => 500, 'cd' => 400, 'c' => 100, 'xc' => 90, 'l' => 50, 'xl' => 40, 'x' => 10, 'ix' => 9, 'v' => 5, 'iv' => 4, 'i' => 1] as $r => $v) {
                for (; $n >= $v; $n -= $v) {
                    $s .= $r;
                }
            }

            return ($type === 'i' ? $s : strtoupper($s)) . ')';
        }

        return $n . '.';
    }

    /** The list of contents, with dots that lead to page numbers known only at the end. */
    private function contents(DOMElement $list): void
    {
        $tall = 0.0;
        foreach ($list->getElementsByTagName('li') as $li) {
            $tall += self::is($li, 'bk-toc__2') ? 17.0 : 22.0;
        }
        // A list that is only a little too long for its page is set closer instead of leaving a line or two alone on the next one.
        $fit = (self::BOTTOM - $this->y) / max($tall, 1);
        $fit = $fit < 0.72 ? 1.0 : min(1.0, $fit);
        foreach ($list->getElementsByTagName('li') as $li) {
            $a = $li->getElementsByTagName('a')->item(0);
            if ($a === null) {
                continue;
            }
            $second = self::is($li, 'bk-toc__2');
            $indent = $second ? 18 : 0;
            $style = [$second ? 'regular' : 'bold', ($second ? 10.4 : 11) * max(0.86, $fit), 'ink', ($second ? 2 : 6) * $fit ** 2, 2 * $fit ** 2, max(1.18, 1.4 * $fit)];
            $lines = $this->lines(self::nodes($a->childNodes), $style, $this->right - $this->left - $indent - 50);
            $this->space($style[3]);
            if (!$this->room(count($lines) * $style[1] * $style[5])) {
                $this->newPage();
            }
            $top = $this->y;
            foreach ($lines as $line) {
                $this->put($line, $this->left + $indent, 0);
            }
            $base = $this->y - $style[1] * ($style[5] - 1) / 2 - $style[1] * 0.22;
            $from = $this->left + $indent + end($lines)['width'] + 6;
            $this->pdf->line($this->page, $from, $base, $this->right - 26, $base, 0.8, self::color('slate'), '0.8 3');
            $this->numbers[] = [$this->page, $base, substr($a->getAttribute('href'), 1), $this->right];
            $this->pdf->link($this->page, $this->left, $top, $this->right - $this->left, $this->y - $top, $a->getAttribute('href'));
            $this->gap = $style[4];
        }
        $this->gap = 10;
    }

    private function figure(DOMElement $e): void
    {
        $this->space(8);
        $img = $e->getElementsByTagName('img')->item(0);
        if ($img !== null) {
            $this->picture($img, 300, true);
        }
        $this->gap = 0;
        foreach ($e->getElementsByTagName('figcaption') as $c) {
            $this->block($c);
        }
        $this->gap = 14;
    }

    private function picture(DOMElement $img, float $most, bool $middle): void
    {
        $src = $img->getAttribute('src');
        $path = ($this->file)($src);
        $image = $path !== null && is_file($path) ? PdfImage::read($path) : null;
        if ($image === null) {
            $this->paragraph([new DOMText('[Picture: ' . $img->getAttribute('alt') . ']')], self::TEXT['bk-small'], $middle ? 'center' : 'left');

            return;
        }
        $wide = $this->right - $this->left;
        $scale = $this->scale($image, $most);
        [$w, $h] = [$image['width'] * $scale, $image['height'] * $scale];
        if (!$this->room($h)) {
            $this->newPage();
        }
        $this->pdf->image($this->page, $image, $middle ? $this->left + ($wide - $w) / 2 : $this->left, $this->y, $w, $h);
        $this->y += $h;
        $this->gap = 6;
    }

    private function svgFile(string $src, float $x, float $y, float $w): void
    {
        $path = ($this->file)($src);
        $doc = new DOMDocument();
        if ($path !== null && is_file($path) && $doc->loadXML((string) file_get_contents($path), LIBXML_NONET) && $doc->documentElement !== null) {
            $this->pdf->draw($this->page, PdfSvg::commands($doc->documentElement, $x, $y, $w));
        }
    }

    /* ---------- Boxes ---------- */

    /** @param array{string, string, string} $look area, rule, label */
    private function box(DOMElement $e, array $look, string $icon = ''): void
    {
        $this->together(function () use ($e, $look, $icon): void {
            $this->space(8);
            $this->openBox($look[0], $look[1]);
            if (preg_match('/note-callout--(\w+)/', $icon, $m) === 1) {
                $this->svgFile('/assets/img/box-' . $m[1] . '.svg', $this->left - 1, $this->y + 0.5, 15);
                $this->left += 21;
            }
            $this->children($e);
            $this->left -= $icon !== '' && isset($m[1]) ? 21 : 0;
            $this->endBox();
        });
    }

    private function openBox(string $fill, string $rule): void
    {
        $this->open[] = ['x' => $this->left, 'w' => $this->right - $this->left, 'top' => $this->y, 'mark' => $this->pdf->mark($this->page), 'fill' => $fill, 'rule' => $rule];
        $this->left += 16;
        $this->right -= 12;
        $this->y += 9;
        $this->gap = 0;
    }

    private function endBox(): void
    {
        $this->closeBox($this->y + 9);
        $this->y += 9;
        $this->left -= 16;
        $this->right += 12;
        $this->gap = 12;
    }

    private function closeBox(float $bottom): void
    {
        $o = array_pop($this->open);
        $this->pdf->box($this->page, $o['x'], $o['top'], 4, $bottom - $o['top'], self::color($o['rule']), $o['mark']);
        $this->pdf->box($this->page, $o['x'], $o['top'], $o['w'], $bottom - $o['top'], self::color($o['fill']), $o['mark']);
    }

    /** The invitation: the code on the left, the words beside it. */
    private function invite(DOMElement $e): void
    {
        $this->together(function () use ($e): void {
            $this->space(16);
            $this->openBox('blue-tint', 'blue');
            $svg = $e->getElementsByTagName('svg')->item(0);
            $top = $this->y;
            if ($svg !== null) {
                $this->pdf->box($this->page, $this->left, $top, 96, 96, self::color('white'));
                [$size] = PdfSvg::size($svg);
                $edge = 96 * 4 / $size;
                $this->pdf->draw($this->page, PdfSvg::commands($svg, $this->left + $edge, $top + $edge, 96, ['bk-ink-fill' => PdfSvg::rgb(self::COLORS['ink'])]));
                $this->left += 112;
            }
            $this->y += $svg !== null ? 4 : 0;
            $this->children($e);
            if ($svg !== null) {
                $this->left -= 112;
                $this->y = max($this->y, $top + 96);
            }
            $this->endBox();
        });
    }

    /** Keeps a part on one page when it is not too long for that. */
    private function together(\Closure $draw): void
    {
        $before = [clone $this->pdf, $this->page, $this->y, $this->gap, $this->open, $this->marker];
        $draw();
        if ($this->page === $before[1] || $before[2] < self::TOP + 1) {
            return;
        }
        $after = [$this->pdf, $this->page, $this->y, $this->gap, $this->open, $this->marker];
        $set = function (array $s): void {
            [$this->pdf, $this->page, $this->y, $this->gap, $this->open, $this->marker] = $s;
        };
        $set($before);
        $this->newPage();
        $start = $this->page;
        $draw();
        if ($this->page !== $start) {
            $set($after); // longer than a page anyway: no reason to leave the first one half empty
        }
    }

    /* ---------- Tables ---------- */

    private function table(DOMElement $t): void
    {
        foreach ($t->getElementsByTagName('caption') as $c) {
            if (!$this->room(90)) {
                $this->newPage();
            }
            $this->block($c);
        }
        $rows = [];
        foreach ($t->getElementsByTagName('tr') as $tr) {
            $rows[] = array_values(array_filter(self::nodes($tr->childNodes), static fn (DOMNode $c): bool => $c instanceof DOMElement));
        }
        if ($rows === []) {
            return;
        }
        $n = max(array_map('count', $rows));
        $body = ['regular', $n > 5 ? 8.4 : 9.6, 'ink', 0, 0, 1.4];
        $style = static fn (DOMElement $c): array => $c->tagName === 'th' ? ['bold'] + $body : $body;
        $pad = 6.0;
        $least = $want = array_fill(0, $n, 12.0);
        foreach ($rows as $r) {
            foreach ($r as $i => $c) {
                $words = $this->lines(self::nodes($c->childNodes), $style($c), 1);
                $least[$i] = max($least[$i], ...array_map(static fn (array $l): float => $l['width'], $words) ?: [0]);
                $want[$i] = max($want[$i], ...array_map(static fn (array $l): float => $l['width'], $this->lines(self::nodes($c->childNodes), $style($c), 9999)) ?: [0]);
            }
        }
        $total = $this->right - $this->left - 2 * $pad * $n;
        $widths = self::columns($least, $want, $total);

        $this->space(4);
        $draw = function (array $r, bool $head) use ($widths, $style, $pad): void {
            $cells = [];
            $height = 0;
            foreach ($widths as $i => $w) {
                $cells[$i] = isset($r[$i]) ? $this->lines(self::nodes($r[$i]->childNodes), $style($r[$i]), $w) : [];
                $height = max($height, array_sum(array_column($cells[$i], 'height')));
            }
            $height += 2 * $pad - 2;
            $top = $this->y;
            $wide = array_sum($widths) + 2 * $pad * count($widths);
            if ($head) {
                $this->pdf->box($this->page, $this->left, $top, $wide, $height, self::color('blue-tint'));
            }
            $x = $this->left;
            foreach ($cells as $i => $lines) {
                $this->y = $top + $pad - 1;
                foreach ($lines as $l) {
                    $this->put($l, $x + $pad, 0);
                }
                $x += $widths[$i] + 2 * $pad;
                if ($i < count($widths) - 1) {
                    $this->pdf->line($this->page, $x, $top, $x, $top + $height, 0.5, self::color('field-border'));
                }
            }
            $this->y = $top + $height;
            $this->pdf->line($this->page, $this->left, $this->y, $this->left + $wide, $this->y, $head ? 1.6 : 0.5, self::color($head ? 'blue' : 'field-border'));
        };
        $head = $rows[0][0]->tagName === 'th' ? array_shift($rows) : null;
        $tall = function (array $r) use ($widths, $style): float {
            $height = 0.0;
            foreach ($r as $i => $c) {
                $height = max($height, array_sum(array_column($this->lines(self::nodes($c->childNodes), $style($c), $widths[$i]), 'height')));
            }

            return $height;
        };
        if ($head !== null) {
            if ($rows !== [] && !$this->room($tall($head) + $tall($rows[0]) + 4 * $pad)) {
                $this->newPage(); // the headings never stand alone at the foot of a page
            }
            $draw($head, true);
        }
        foreach ($rows as $r) {
            $height = $tall($r);
            if (!$this->room($height + 2 * $pad)) {
                $this->newPage();
                if ($head !== null) {
                    $draw($head, true);
                }
            }
            $draw($r, false);
        }
        $this->gap = 14;
    }

    /**
     * Shares the width among columns: each gets at least its longest word, and the rest goes where there is most text. Pure.
     * @param list<float> $least @param list<float> $want @return list<float>
     */
    public static function columns(array $least, array $want, float $total): array
    {
        $short = array_sum($least);
        if (array_sum($want) <= $total) {
            return array_map(static fn (float $w): float => $w * $total / array_sum($want), $want);
        }
        if ($short >= $total) {
            return array_map(static fn (float $l): float => $l * $total / $short, $least);
        }
        $more = array_map(static fn (float $l, float $w): float => $w - $l, $least, $want);

        return array_map(static fn (float $l, float $m): float => $l + $m * ($total - $short) / array_sum($more), $least, $more);
    }

    /* ---------- Text ---------- */

    /**
     * @param DOMElement|list<DOMNode> $of
     * @param array{string, float, string, float, float, float} $style
     */
    private function paragraph(DOMElement|array $of, array $style, string $align = 'justify'): void
    {
        $wide = $this->right - $this->left;
        $lines = $this->lines($of instanceof DOMElement ? self::nodes($of->childNodes) : $of, $style, $wide);
        $this->space($style[3]);
        $n = count($lines);
        foreach ($lines as $i => $line) {
            $next = $lines[$i + 1]['height'] ?? 0;
            $pair = ($i === 0 && $n > 1) || $i === $n - 2; // no line of a paragraph stands alone on a page
            if (!$this->room($line['height'] + ($pair ? $next : 0))) {
                $this->newPage();
            }
            if ($this->marker !== null) {
                $this->mark($this->marker, $line, $style[1]);
                $this->marker = null;
            }
            $slack = $wide - $line['width'];
            $this->put($line, $this->left + ($align === 'center' ? $slack / 2 : 0), $align === 'justify' && !$line['last'] && $line['spaces'] > 3 ? min($slack / $line['spaces'], 5.0) : 0);
        }
        $this->gap = $style[4];
    }

    /** @param array{text: string, color: string, tick: bool} $m @param array<string, mixed> $line */
    private function mark(array $m, array $line, float $size): void
    {
        $base = $this->y + $line['up'];
        $color = self::color($m['color']);
        if ($m['tick']) {
            $x = $this->left - 22;
            $this->pdf->draw($this->page, 'q ' . self::color('ink') . ' RG 1 w ' . implode(' ', array_map(PdfDocument::n(...), [$x, PdfDocument::HEIGHT - $base - 0.5, 9, 9])) . ' re S Q'); // a box to tick with a pencil

            return;
        }
        $w = PdfFont::width('bold', $m['text']) * $size;
        $this->pdf->text($this->page, $this->left - 6 - $w, $base, $m['text'], 'bold', $size, $color);
    }

    /** @param array<string, mixed> $line from lines() @param float $more added to each space */
    private function put(array $line, float $x, float $more): void
    {
        $base = $this->y + $line['up'];
        $run = null;
        $flush = function () use (&$run, $more): void {
            if ($run !== null) {
                [$at, $y, $text, $s, $width] = $run;
                $this->pdf->text($this->page, $at, $y, $text, $s['font'], $s['size'], self::color($s['color']), $more);
                if ($s['link'] !== '') {
                    $this->pdf->line($this->page, $at, $y + 1.8, $at + $width, $y + 1.8, 0.5, self::color($s['color']));
                    $this->pdf->link($this->page, $at, $y - $s['size'], $width, $s['size'] * 1.35, $s['link']);
                }
                $run = null;
            }
        };
        foreach ($line['parts'] as [$text, $s, $width]) {
            if (is_array($text)) { // a fraction
                $flush();
                [$top, $bottom] = $text;
                $this->piece($top, $x + ($width - $top['width']) / 2, $base - $s['size'] * 0.3 - $top['down']);
                $this->piece($bottom, $x + ($width - $bottom['width']) / 2, $base - $s['size'] * 0.3 + $bottom['up'] + 1);
                $this->pdf->line($this->page, $x, $base - $s['size'] * 0.3, $x + $width, $base - $s['size'] * 0.3, 0.8, self::color($s['color']));
                $x += $width;
                continue;
            }
            $w = $width + substr_count($text, ' ') * $more;
            if ($run !== null && $run[3] === $s) {
                $run[2] .= $text;
                $run[4] += $w;
            } else {
                $flush();
                $run = [$x, $base - $s['rise'], $text, $s, $w];
            }
            $x += $w;
        }
        $flush();
        $this->y += $line['height'];
    }

    /** One side of a fraction. @param array<string, mixed> $line */
    private function piece(array $line, float $x, float $base): void
    {
        $y = $this->y;
        $this->y = $base - $line['up'];
        $this->put($line, $x, 0);
        $this->y = $y;
    }

    /**
     * Breaks text into lines.
     * @param list<DOMNode> $nodes
     * @param array{string, float, string, float, float, float} $style
     * @return list<array{parts: list<array{string|array<mixed>, array<string, mixed>, float}>, width: float, spaces: int, up: float, down: float, height: float, last: bool}>
     */
    private function lines(array $nodes, array $style, float $wide): array
    {
        $base = ['font' => $style[0], 'size' => $style[1], 'color' => $style[2], 'rise' => 0.0, 'link' => ''];
        $lines = [];
        $line = [];
        $width = 0.0;
        $end = static function (bool $last) use (&$lines, &$line, &$width, $base, $style): void {
            while ($line !== [] && end($line)[0] === ' ') {
                $width -= array_pop($line)[2];
            }
            if ($line === [] && $lines === []) {
                return;
            }
            $half = $base['size'] * ($style[5] - 1) / 2;
            [$up, $down] = [$base['size'] * 0.78 + $half, $base['size'] * 0.22 + $half];
            foreach ($line as [$text, $s]) {
                if (is_array($text)) {
                    $up = max($up, $s['size'] * 0.3 + $text[0]['up'] + $text[0]['down'] + 2);
                    $down = max($down, $text[1]['up'] + $text[1]['down'] - $s['size'] * 0.3 + 3);
                }
            }
            $lines[] = ['parts' => $line, 'width' => $width, 'spaces' => count(array_filter($line, static fn (array $p): bool => $p[0] === ' ')), 'up' => $up, 'down' => $down, 'height' => $up + $down, 'last' => $last];
            $line = [];
            $width = 0.0;
        };
        foreach ($this->words($nodes, $base) as $word) {
            if ($word === "\n") {
                $end(true);
                continue;
            }
            $w = array_sum(array_column($word, 2));
            if ($word[0][0] === ' ') {
                if ($line !== [] && end($line)[0] !== ' ') {
                    $line[] = $word[0];
                    $width += $w;
                }
                continue;
            }
            if ($width + $w > $wide + 0.01 && $line !== []) {
                $end(false);
            }
            foreach ($w > $wide && $wide > 20 ? self::cut($word) : $word as $part) { // a long web address breaks anywhere
                if ($width + $part[2] > $wide && $line !== [] && $w > $wide) {
                    $end(false);
                }
                $line[] = $part;
                $width += $part[2];
            }
        }
        $end(true);

        return $lines;
    }

    /** @param list<array<mixed>> $word @return list<array<mixed>> letter by letter */
    private static function cut(array $word): array
    {
        $out = [];
        foreach ($word as [$text, $s, $w]) {
            foreach (is_array($text) ? [[$text, $s, $w]] : array_map(static fn (string $c): array => [$c, $s, PdfFont::width($s['font'], $c) * $s['size']], mb_str_split($text)) as $p) {
                $out[] = $p;
            }
        }

        return $out;
    }

    /**
     * The words of some HTML: each is a list of [text, style, width], a space is a word of its own, "\n" ends a line.
     * @param list<DOMNode> $nodes
     * @param array<string, mixed> $style
     * @return list<string|list<array<mixed>>>
     */
    private function words(array $nodes, array $style): array
    {
        $out = [];
        $word = [];
        $walk = function (DOMNode $n, array $s) use (&$walk, &$out, &$word): void {
            if ($n instanceof DOMText) {
                foreach (preg_split('/([ \t\r\n]+)/', $n->data, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $piece) {
                    $blank = trim($piece, " \t\r\n") === '';
                    $part = [$blank ? ' ' : $piece, $s, PdfFont::width($s['font'], $blank ? ' ' : $piece) * $s['size']];
                    if ($blank) {
                        if ($word !== []) {
                            $out[] = $word;
                            $word = [];
                        }
                        $out[] = [$part];
                    } else {
                        $word[] = $part;
                    }
                }

                return;
            }
            if (!$n instanceof DOMElement || self::is($n, 'sr-only')) {
                return;
            }
            if ($n->tagName === 'br') {
                if ($word !== []) {
                    $out[] = $word;
                    $word = [];
                }
                $out[] = "\n";

                return;
            }
            if (self::is($n, 'frac')) {
                $sides = [];
                foreach ($n->childNodes as $side) {
                    $small = [$s['font'], $s['size'] * 0.86, $s['color'], 0, 0, 1.12];
                    $sides[] = $this->lines(self::nodes($side->childNodes), $small, 9999)[0] ?? ['parts' => [], 'width' => 0.0, 'spaces' => 0, 'up' => 0.0, 'down' => 0.0, 'height' => 0.0, 'last' => true];
                }
                $word[] = [[$sides[0], $sides[1]], $s, max($sides[0]['width'], $sides[1]['width']) + 4];

                return;
            }
            $s = match (true) {
                $n->tagName === 'strong' => ['font' => $s['font'] === 'title' ? 'title' : 'bold'] + $s,
                $n->tagName === 'em' => ['font' => $s['font'] === 'regular' ? 'italic' : $s['font']] + $s,
                $n->tagName === 'sup' => ['size' => $s['size'] * 0.72, 'rise' => $s['rise'] + $s['size'] * 0.34] + $s,
                $n->tagName === 'sub' => ['size' => $s['size'] * 0.72, 'rise' => $s['rise'] - $s['size'] * 0.16] + $s,
                $n->tagName === 'a' => ['link' => $this->target($n->getAttribute('href')), 'color' => 'blue'] + $s,
                self::is($n, 'note-callout__label') => ['font' => 'bold'] + $s,
                default => $s,
            };
            foreach ($n->childNodes as $c) {
                $walk($c, $s);
            }
        };
        foreach ($nodes as $n) {
            $walk($n, $style);
        }

        return $word === [] ? $out : [...$out, $word];
    }

    private function target(string $href): string
    {
        return str_starts_with($href, '/') ? $this->home . $href : $href;
    }

    /** PHP loses nodes when a list that nothing else holds is unpacked with "...". @return list<DOMNode> */
    private static function nodes(\DOMNodeList $list): array
    {
        $out = [];
        foreach ($list as $n) {
            $out[] = $n;
        }

        return $out;
    }

    private static function isInline(DOMElement $e): bool
    {
        return in_array($e->tagName, ['a', 'strong', 'em', 'sub', 'sup', 'span', 'br'], true);
    }

    private static function is(DOMElement $e, string $class): bool
    {
        return str_contains(' ' . $e->getAttribute('class') . ' ', " $class ");
    }

    private static function color(string $name): string
    {
        static $made = [];

        return $made[$name] ??= PdfSvg::rgb(self::COLORS[$name]);
    }
}
