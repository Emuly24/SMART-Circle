<?php

declare(strict_types=1);

namespace SmartCircle\Support\Pdf;

/**
 * Writes a PDF without any program or library on the server. Sizes are in points (72 to the inch) and (0, 0) is the
 * TOP left corner of a page. What is drawn on a page can be read and changed until output(), so that a box can go
 * under text that is there already.
 */
final class PdfDocument
{
    public const WIDTH = 595.28;
    public const HEIGHT = 841.89;

    /** @var list<list<string>> page => drawing commands */
    private array $pages = [];
    /** @var list<list<array{float, float, float, float, string}>> page => links [x, y, w, h, target] */
    private array $links = [];
    /** @var array<string, array{int, float}> name => [page, y] */
    private array $places = [];
    /** @var list<array{string, int, string}> [title, level, place] */
    private array $outline = [];
    /** @var array<string, array<string, mixed>> */
    private array $images = [];
    /** @var array<string, PdfFont> */
    private array $fonts;

    public function __construct()
    {
        $this->fonts = PdfFont::all();
    }

    public function addPage(): int
    {
        $this->pages[] = [];
        $this->links[] = [];

        return count($this->pages) - 1;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    /** Commands drawn so far: where to put something that must lie under what comes next. */
    public function mark(int $page): int
    {
        return count($this->pages[$page]);
    }

    /** @param int|null $at under everything drawn after this mark */
    public function draw(int $page, string $command, ?int $at = null): void
    {
        if ($at === null) {
            $this->pages[$page][] = $command;
        } else {
            array_splice($this->pages[$page], $at, 0, [$command]);
        }
    }

    /**
     * Text of one font, size and colour on one line.
     * @param string $color "r g b" from 0 to 1
     * @param float $space added to every space (justified lines)
     */
    public function text(int $page, float $x, float $y, string $text, string $font, float $size, string $color, float $space = 0): void
    {
        foreach (PdfFont::pieces($font, $text) as [$name, $codes, $width]) {
            $f = $this->fonts[$name];
            $show = '<' . $f->encode($codes) . '>';
            if ($space != 0.0) {
                $show = '';
                $word = [];
                foreach ($codes as $i => $c) {
                    $word[] = $c;
                    if ($c === 32 || $i === count($codes) - 1) {
                        $show .= '<' . $f->encode($word) . '>' . ($c === 32 ? self::n(-1000 * $space / $size) : '');
                        $word = [];
                    }
                }
            }
            $this->pages[$page][] = "BT /$name " . self::n($size) . " Tf $color rg " . self::n($x) . ' ' . self::n(self::HEIGHT - $y) . " Td [$show] TJ ET";
            $x += $width * $size + $space * count(array_keys($codes, 32, true));
        }
    }

    /** A filled box. */
    public function box(int $page, float $x, float $y, float $w, float $h, string $color, ?int $at = null): void
    {
        $this->draw($page, "$color rg " . self::n($x) . ' ' . self::n(self::HEIGHT - $y - $h) . ' ' . self::n($w) . ' ' . self::n($h) . ' re f', $at);
    }

    public function line(int $page, float $x1, float $y1, float $x2, float $y2, float $width, string $color, string $dash = ''): void
    {
        $this->pages[$page][] = ($dash !== '' ? "q [$dash] 0 d " : 'q ') . "$color RG " . self::n($width) . ' w ' . self::n($x1) . ' ' . self::n(self::HEIGHT - $y1) . ' m '
            . self::n($x2) . ' ' . self::n(self::HEIGHT - $y2) . ' l S Q';
    }

    /** @param array<string, mixed> $image from PdfImage */
    public function image(int $page, array $image, float $x, float $y, float $w, float $h): void
    {
        $this->images[$image['id']] ??= $image;
        $this->pages[$page][] = 'q ' . self::n($w) . ' 0 0 ' . self::n($h) . ' ' . self::n($x) . ' ' . self::n(self::HEIGHT - $y - $h) . ' cm /' . $image['id'] . ' Do Q';
    }

    /** @param string $target a web address, or "#name" of a place() */
    public function link(int $page, float $x, float $y, float $w, float $h, string $target): void
    {
        $this->links[$page][] = [$x, $y, $w, $h, $target];
    }

    public function place(string $name, int $page, float $y): void
    {
        $this->places[$name] = [$page, $y];
    }

    /** @return array{int, float}|null */
    public function placeOf(string $name): ?array
    {
        return $this->places[$name] ?? null;
    }

    /** An entry in the list of parts that a reader app shows beside the pages. */
    public function outline(string $title, int $level, string $place): void
    {
        $this->outline[] = [$title, $level, $place];
    }

    /** All drawing commands (the tests read the colours from them). @return list<string> */
    public function commands(): array
    {
        return array_merge(...$this->pages);
    }

    /** @param array<string, string> $about Title, Author, Subject */
    public function output(array $about): string
    {
        $objects = [1 => '', 2 => '']; // the catalogue and the list of pages are written last
        $add = static function (string $body) use (&$objects): int {
            $objects[] = $body;

            return count($objects);
        };
        $stream = static fn (string $data, string $more = ''): string => '<< ' . $more . ' /Filter /FlateDecode /Length ' . strlen($z = (string) gzcompress($data, 9)) . " >>\nstream\n$z\nendstream";

        $resources = '/Font <<';
        foreach ($this->fonts as $name => $f) {
            if ($f->isUsed()) {
                $resources .= " /$name " . $this->font($f, $add, $stream) . ' 0 R';
            }
        }
        $resources .= ' >> /XObject <<';
        foreach ($this->images as $id => $i) {
            $resources .= " /$id " . $add("<< /Type /XObject /Subtype /Image /Width {$i['width']} /Height {$i['height']} /ColorSpace /{$i['space']} /BitsPerComponent 8 {$i['filter']} /Length " . strlen($i['data']) . " >>\nstream\n{$i['data']}\nendstream") . ' 0 R';
        }
        $resources .= ' >>';

        $first = count($objects) + 1;
        $pageId = static fn (int $page): int => $first + 2 * $page;
        $to = static fn (array $place): string => '[' . $pageId($place[0]) . ' 0 R /XYZ 0 ' . self::n(min(self::HEIGHT, self::HEIGHT - $place[1] + 12)) . ' null]';
        foreach ($this->pages as $i => $commands) {
            $notes = '';
            foreach ($this->links[$i] as [$x, $y, $w, $h, $target]) {
                $place = $target[0] === '#' ? $this->placeOf(substr($target, 1)) : null;
                if ($target[0] !== '#' || $place !== null) {
                    $notes .= '<< /Type /Annot /Subtype /Link /Border [0 0 0] /Rect [' . self::n($x) . ' ' . self::n(self::HEIGHT - $y - $h) . ' ' . self::n($x + $w) . ' ' . self::n(self::HEIGHT - $y) . '] '
                        . ($place !== null ? '/Dest ' . $to($place) : '/A << /S /URI /URI ' . self::string($target) . ' >>') . ' >> ';
                }
            }
            $add('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::WIDTH . ' ' . self::HEIGHT . "] /Resources << $resources >> /Contents " . ($pageId($i) + 1) . ' 0 R' . ($notes !== '' ? " /Annots [$notes]" : '') . ' >>');
            $add($stream(implode("\n", $commands)));
        }
        $objects[2] = '<< /Type /Pages /Count ' . count($this->pages) . ' /Kids [' . implode(' ', array_map(static fn (int $p): string => $pageId($p) . ' 0 R', array_keys($this->pages))) . '] >>';

        $outline = $this->outlines($add, $to, count($objects));
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R /Lang (en) /ViewerPreferences << /DisplayDocTitle true >>' . ($outline !== null ? " /Outlines $outline 0 R /PageMode /UseOutlines" : '') . ' >>';
        $info = $add('<< ' . implode(' ', array_map(static fn (string $k, string $v): string => "/$k " . self::string($v), array_keys($about), $about)) . ' /Producer (SMART Circle) >>');

        $out = "%PDF-1.5\n%\xE2\xE3\xCF\xD3\n";
        $table = "0000000000 65535 f \n";
        foreach ($objects as $id => $body) {
            $table .= sprintf("%010d 00000 n \n", strlen($out));
            $out .= "$id 0 obj\n$body\nendobj\n";
        }

        return $out . 'xref' . "\n0 " . (count($objects) + 1) . "\n$table" . 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R /Info $info 0 R >>\nstartxref\n" . strlen($out) . "\n%%EOF\n";
    }

    private function font(PdfFont $f, \Closure $add, \Closure $stream): int
    {
        $i = $f->info();
        $name = strtoupper(substr(strtr(md5($f->name . $f->widths()), '0123456789', 'GHIJKLMNOP'), 0, 6)) . '+SmartCircle-' . ucfirst($f->name);
        $data = $f->file();
        $file = $add($stream($data, '/Length1 ' . strlen($data)));
        $describe = $add("<< /Type /FontDescriptor /FontName /$name /Flags 4 /FontBBox [" . implode(' ', $i['box']) . "] /ItalicAngle {$i['italic']} /Ascent {$i['ascent']} /Descent {$i['descent']} /CapHeight {$i['cap']} /StemV 80 /FontFile2 $file 0 R >>");
        $letters = $add("<< /Type /Font /Subtype /CIDFontType2 /BaseFont /$name /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor $describe 0 R /DW {$i['missing']} /W [" . $f->widths() . '] /CIDToGIDMap /Identity >>');

        return $add("<< /Type /Font /Subtype /Type0 /BaseFont /$name /Encoding /Identity-H /DescendantFonts [$letters 0 R] /ToUnicode " . $add($stream($f->unicode())) . ' 0 R >>');
    }

    /** @return int|null the object of the whole outline */
    private function outlines(\Closure $add, \Closure $to, int $last): ?int
    {
        $items = array_values(array_filter($this->outline, fn (array $o): bool => isset($this->places[$o[2]])));
        if ($items === []) {
            return null;
        }
        $root = $last + 1;
        $id = static fn (int $i): int => $root + 1 + $i;
        $parents = [];
        $children = [-1 => []];
        $path = [];
        foreach ($items as $i => [, $level]) {
            while ($path !== [] && $items[end($path)][1] >= $level) {
                array_pop($path);
            }
            $parents[$i] = $path === [] ? -1 : end($path);
            $children[$parents[$i]][] = $i;
            $path[] = $i;
        }
        $add('<< /Type /Outlines /First ' . $id($children[-1][0]) . ' 0 R /Last ' . $id(end($children[-1])) . ' 0 R /Count ' . count($children[-1]) . ' >>');
        foreach ($items as $i => [$title, , $place]) {
            $siblings = $children[$parents[$i]];
            $at = (int) array_search($i, $siblings, true);
            $mine = $children[$i] ?? [];
            $add('<< /Title ' . self::string($title) . ' /Parent ' . ($parents[$i] === -1 ? $root : $id($parents[$i])) . ' 0 R /Dest ' . $to($this->places[$place])
                . ($at > 0 ? ' /Prev ' . $id($siblings[$at - 1]) . ' 0 R' : '') . (isset($siblings[$at + 1]) ? ' /Next ' . $id($siblings[$at + 1]) . ' 0 R' : '')
                . ($mine !== [] ? ' /First ' . $id($mine[0]) . ' 0 R /Last ' . $id(end($mine)) . ' 0 R /Count -' . count($mine) : '') . ' >>');
        }

        return $root;
    }

    private static function string(string $text): string
    {
        return preg_match('/^[\x20-\x7E]*$/', $text) === 1
            ? '(' . strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ')'
            : '<FEFF' . strtoupper(bin2hex((string) mb_convert_encoding($text, 'UTF-16BE', 'UTF-8'))) . '>';
    }

    /** A number as PDF wants it, whatever the language of the server. */
    public static function n(float $v): string
    {
        $s = number_format($v, 2, '.', '');

        return rtrim(rtrim($s, '0'), '.') ?: '0';
    }
}
