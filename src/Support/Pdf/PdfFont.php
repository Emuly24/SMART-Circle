<?php

declare(strict_types=1);

namespace SmartCircle\Support\Pdf;

/** One font of a booklet: how wide its letters are, and a copy of it that holds only the letters that were used. */
final class PdfFont
{
    /** What a booklet can show is fixed by tools/build-fonts.py; this stands in for symbols the brand's font does not have. */
    private const SYMBOLS = 'symbols';
    private const KEEP = ['head', 'hhea', 'hmtx', 'maxp'];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $metrics = null;

    /** @var array<int, int> glyph => code point */
    private array $used = [];

    private function __construct(public readonly string $name)
    {
    }

    /** @return array<string, self> */
    public static function all(): array
    {
        $names = array_keys(self::metrics());

        return array_combine($names, array_map(static fn (string $n): self => new self($n), $names));
    }

    /**
     * Cuts a text into pieces that one font can show. Letters that no font has (emoji) are left out.
     * @return list<array{string, list<int>, float}> [font, code points, width for size 1]
     */
    public static function pieces(string $font, string $text): array
    {
        $all = self::metrics();
        $out = [];
        $last = -1;
        foreach (mb_str_split($text) as $char) {
            $code = mb_ord($char);
            $code = $code === 0x200B || $code === 0xFEFF ? 0 : ($code === 0x202F || $code === 0x2009 ? 0xA0 : $code);
            $name = isset($all[$font]['letters'][$code]) ? $font : (isset($all[self::SYMBOLS]['letters'][$code]) ? self::SYMBOLS : null);
            if ($name === null) {
                continue;
            }
            if ($last < 0 || $out[$last][0] !== $name) {
                $out[++$last] = [$name, [], 0.0];
            }
            $out[$last][1][] = $code;
            $out[$last][2] += $all[$name]['letters'][$code][1] / 1000;
        }

        return $out;
    }

    public static function width(string $font, string $text): float
    {
        return array_sum(array_column(self::pieces($font, $text), 2));
    }

    /** The letters as the page writes them. @param list<int> $codes */
    public function encode(array $codes): string
    {
        $out = '';
        foreach ($codes as $code) {
            $glyph = self::metrics()[$this->name]['letters'][$code][0];
            $this->used[$glyph] ??= $code;
            $out .= sprintf('%04X', $glyph);
        }

        return $out;
    }

    public function isUsed(): bool
    {
        return $this->used !== [];
    }

    /** @return array<string, mixed> */
    public function info(): array
    {
        return array_diff_key(self::metrics()[$this->name], ['letters' => 1]);
    }

    /** Widths of the letters that were used, for the PDF. */
    public function widths(): string
    {
        $letters = self::metrics()[$this->name]['letters'];
        ksort($this->used);
        $out = '';
        foreach ($this->used as $glyph => $code) {
            $out .= "$glyph [" . $letters[$code][1] . '] ';
        }

        return trim($out);
    }

    /** What each letter says, so that the text can be copied, searched and read aloud. */
    public function unicode(): string
    {
        ksort($this->used);
        $lines = [];
        foreach ($this->used as $glyph => $code) {
            $lines[] = sprintf('<%04X> <%s>', $glyph, strtoupper(bin2hex(mb_convert_encoding(mb_chr($code), 'UTF-16BE', 'UTF-8'))));
        }
        $maps = implode("\n", array_map(static fn (array $part): string => count($part) . " beginbfchar\n" . implode("\n", $part) . "\nendbfchar", array_chunk($lines, 100)));

        return "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n"
            . "/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n"
            . "$maps\nendcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";
    }

    /** The font file, with empty shapes in place of the letters that were not used. */
    public function file(): string
    {
        $data = (string) file_get_contents(__DIR__ . '/fonts/' . $this->name . '.ttf');
        $tables = [];
        for ($i = 0, $n = unpack('n', $data, 4)[1]; $i < $n; $i++) {
            $t = unpack('a4tag/Nsum/Nat/Nlength', $data, 12 + 16 * $i);
            $tables[trim($t['tag'])] = substr($data, $t['at'], $t['length']);
        }
        $glyphs = unpack('n', $tables['maxp'], 4)[1];
        $long = unpack('n', $tables['head'], 50)[1] === 1;
        $places = array_values(unpack(($long ? 'N' : 'n') . ($glyphs + 1), $tables['loca']));
        $shapes = '';
        $loca = '';
        for ($g = 0; $g < $glyphs; $g++) {
            $loca .= pack('N', strlen($shapes));
            if ($g === 0 || isset($this->used[$g])) {
                $scale = $long ? 1 : 2;
                $shape = substr($tables['glyf'], $places[$g] * $scale, ($places[$g + 1] - $places[$g]) * $scale);
                $shapes .= $shape . str_repeat("\0", -strlen($shape) & 3);
            }
        }
        $loca .= pack('N', strlen($shapes));
        $head = substr_replace(substr_replace($tables['head'], pack('n', 1), 50, 2), "\0\0\0\0", 8, 4);

        return self::pack(['head' => $head, 'glyf' => $shapes, 'loca' => $loca] + array_intersect_key($tables, array_flip(self::KEEP)));
    }

    /** @param array<string, string> $tables */
    private static function pack(array $tables): string
    {
        ksort($tables);
        $n = count($tables);
        $power = (int) floor(log($n, 2));
        $index = "\0\1\0\0" . pack('n4', $n, 16 * 2 ** $power, $power, 16 * ($n - 2 ** $power));
        $at = 12 + 16 * $n;
        $body = '';
        foreach ($tables as $tag => $t) {
            $padded = $t . str_repeat("\0", -strlen($t) & 3);
            $index .= str_pad($tag, 4) . pack('N3', array_sum(unpack('N*', $padded) ?: [0]) & 0xFFFFFFFF, $at + strlen($body), strlen($t));
            $body .= $padded;
        }

        return $index . $body;
    }

    /** @return array<string, array<string, mixed>> */
    private static function metrics(): array
    {
        return self::$metrics ??= require __DIR__ . '/fonts/metrics.php';
    }
}
