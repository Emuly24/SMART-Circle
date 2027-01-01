<?php

declare(strict_types=1);

namespace SmartCircle\Support\Pdf;

use DOMElement;

/** Draws the simple SVG pictures of the brand (logo, pattern, icons, QR code) as lines and shapes in a PDF. */
final class PdfSvg
{
    /** @return array{float, float} width and height of its own drawing area */
    public static function size(DOMElement $svg): array
    {
        $box = array_map('floatval', preg_split('/[\s,]+/', trim($svg->getAttribute('viewBox') ?: $svg->getAttribute('viewbox'))) ?: []);

        return [max(1.0, $box[2] ?? 1), max(1.0, $box[3] ?? 1)];
    }

    /**
     * @param array<string, string> $colors class name => "r g b": a class colours the line, or the area when its name ends in "-fill"
     * @return string commands for PdfDocument::draw()
     */
    public static function commands(DOMElement $svg, float $x, float $y, float $w, array $colors = []): string
    {
        $scale = $w / self::size($svg)[0];
        $n = PdfDocument::n(...);

        return 'q ' . sprintf('%.5F 0 0 %.5F', $scale, -$scale) . ' ' . $n($x) . ' ' . $n(PdfDocument::HEIGHT - $y) . ' cm ' . self::children($svg, $colors, []) . ' Q';
    }

    /** @param array<string, string> $colors @param array<string, string> $inherited */
    private static function children(DOMElement $parent, array $colors, array $inherited): string
    {
        $out = [];
        foreach ($parent->childNodes as $e) {
            if (!$e instanceof DOMElement) {
                continue;
            }
            $a = $inherited;
            foreach (['fill', 'stroke', 'stroke-width', 'stroke-linecap', 'class'] as $k) {
                if ($e->hasAttribute($k)) {
                    $a[$k] = $e->getAttribute($k);
                }
            }
            if ($e->tagName === 'g') {
                $out[] = self::children($e, $colors, $a);
                continue;
            }
            $v = static fn (string $k): float => (float) $e->getAttribute($k);
            $path = match ($e->tagName) {
                'path' => self::path($e->getAttribute('d')),
                'rect' => self::path(sprintf('M%F %Fh%Fv%Fh%Fz', $v('x'), $v('y'), $v('width'), $v('height'), -$v('width'))),
                'line' => self::path(sprintf('M%F %FL%F %F', $v('x1'), $v('y1'), $v('x2'), $v('y2'))),
                'circle' => self::ellipse($v('cx'), $v('cy'), $v('r'), $v('r')),
                'ellipse' => self::ellipse($v('cx'), $v('cy'), $v('rx'), $v('ry')),
                default => '',
            };
            if ($path === '') {
                continue;
            }
            $fill = self::color($a['fill'] ?? '000');
            $line = self::color($a['stroke'] ?? 'none');
            foreach (preg_split('/\s+/', $a['class'] ?? '') ?: [] as $class) {
                if (isset($colors[$class])) {
                    [$fill, $line] = str_ends_with($class, '-fill') ? [$colors[$class], null] : [null, $colors[$class]];
                }
            }
            $turn = '';
            if (preg_match('/rotate\(\s*([-\d.]+)[\s,]+([-\d.]+)[\s,]+([-\d.]+)\s*\)/', $e->getAttribute('transform'), $m) === 1) {
                [$s, $c] = [sin(deg2rad((float) $m[1])), cos(deg2rad((float) $m[1]))];
                [$cx, $cy] = [(float) $m[2], (float) $m[3]];
                $turn = sprintf('%.5F %.5F %.5F %.5F %.3F %.3F cm ', $c, $s, -$s, $c, $cx - $c * $cx + $s * $cy, $cy - $s * $cx - $c * $cy);
            }
            $out[] = 'q ' . $turn . ($fill !== null ? "$fill rg " : '') . ($line !== null ? "$line RG " . PdfDocument::n((float) ($a['stroke-width'] ?? 1)) . ' w ' . (($a['stroke-linecap'] ?? '') === 'round' ? '1 J 1 j ' : '') : '')
                . $path . ' ' . ($fill !== null && $line !== null ? 'B' : ($fill !== null ? 'f' : ($line !== null ? 'S' : 'n'))) . ' Q';
        }

        return implode(' ', $out);
    }

    private static function color(string $c): ?string
    {
        $c = ltrim($c, '#');
        if (strlen($c) === 3 && ctype_xdigit($c)) {
            $c = $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
        }

        return strlen($c) === 6 && ctype_xdigit($c) ? self::rgb($c) : null;
    }

    /** "1D4E89" as a PDF writes it. */
    public static function rgb(string $hex): string
    {
        return implode(' ', array_map(static fn (string $p): string => PdfDocument::n(round(hexdec($p) / 255, 2)), str_split(ltrim($hex, '#'), 2)));
    }

    private static function ellipse(float $cx, float $cy, float $rx, float $ry): string
    {
        return self::path(sprintf('M%F %FA%F %F 0 1 1 %F %FA%F %F 0 1 1 %F %Fz', $cx - $rx, $cy, $rx, $ry, $cx + $rx, $cy, $rx, $ry, $cx - $rx, $cy));
    }

    /** SVG path data as PDF commands. */
    private static function path(string $d): string
    {
        preg_match_all('/([MmLlHhVvCcSsQqAaZz])|([-+]?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?)/', $d, $m, PREG_SET_ORDER);
        $need = ['m' => 2, 'l' => 2, 'h' => 1, 'v' => 1, 'c' => 6, 's' => 4, 'q' => 4, 'a' => 7, 'z' => 0];
        $out = [];
        $x = $y = $sx = $sy = $px = $py = 0.0;
        $f = static fn (float ...$v): string => implode(' ', array_map(static fn (float $n): string => rtrim(rtrim(sprintf('%.3F', $n), '0'), '.'), $v));
        $cmd = '';
        for ($i = 0, $n = count($m); $i < $n;) {
            if ($m[$i][1] !== '') {
                $cmd = $m[$i++][1];
            }
            $low = strtolower($cmd);
            if (!isset($need[$low]) || ($low === 'z' && $i < $n && $m[$i][1] === '')) {
                break;
            }
            $v = [];
            for ($k = 0; $k < $need[$low] && $i < $n; $k++) {
                $v[] = (float) $m[$i++][0];
            }
            if (count($v) < $need[$low]) {
                break;
            }
            [$ox, $oy] = $cmd === $low ? [$x, $y] : [0.0, 0.0];
            $smooth = [$x, $y];
            switch ($low) {
                case 'm':
                    [$x, $y] = [$sx, $sy] = [$ox + $v[0], $oy + $v[1]];
                    $out[] = $f($x, $y) . ' m';
                    $cmd = $cmd === 'm' ? 'l' : 'L';
                    break;
                case 'l':
                case 'h':
                case 'v':
                    $x = $low === 'v' ? $x : $ox + $v[0];
                    $y = $low === 'h' ? $y : $oy + end($v);
                    $out[] = $f($x, $y) . ' l';
                    break;
                case 'c':
                case 's':
                    if ($low === 's') {
                        array_unshift($v, 2 * $x - $px - $ox, 2 * $y - $py - $oy);
                    }
                    $smooth = [$ox + $v[2], $oy + $v[3]];
                    $out[] = $f($ox + $v[0], $oy + $v[1], $ox + $v[2], $oy + $v[3], $ox + $v[4], $oy + $v[5]) . ' c';
                    [$x, $y] = [$ox + $v[4], $oy + $v[5]];
                    break;
                case 'q':
                    [$qx, $qy, $ex, $ey] = [$ox + $v[0], $oy + $v[1], $ox + $v[2], $oy + $v[3]];
                    $out[] = $f($x + 2 / 3 * ($qx - $x), $y + 2 / 3 * ($qy - $y), $ex + 2 / 3 * ($qx - $ex), $ey + 2 / 3 * ($qy - $ey), $ex, $ey) . ' c';
                    [$x, $y] = [$ex, $ey];
                    break;
                case 'a':
                    foreach (self::arc($x, $y, abs($v[0]), abs($v[1]), deg2rad($v[2]), $v[3] != 0, $v[4] != 0, $ox + $v[5], $oy + $v[6]) as $c) {
                        $out[] = $f(...$c) . ' c';
                    }
                    [$x, $y] = [$ox + $v[5], $oy + $v[6]];
                    break;
                default:
                    $out[] = 'h';
                    [$x, $y] = [$sx, $sy];
            }
            [$px, $py] = $smooth;
        }

        return implode(' ', $out);
    }

    /** An arc as curves (SVG 1.1, appendix F.6). @return list<list<float>> */
    private static function arc(float $x1, float $y1, float $rx, float $ry, float $turn, bool $large, bool $sweep, float $x2, float $y2): array
    {
        if ($rx == 0.0 || $ry == 0.0 || ($x1 === $x2 && $y1 === $y2)) {
            return [];
        }
        [$c, $s] = [cos($turn), sin($turn)];
        [$dx, $dy] = [($x1 - $x2) / 2, ($y1 - $y2) / 2];
        [$ux, $uy] = [$c * $dx + $s * $dy, -$s * $dx + $c * $dy];
        $grow = sqrt(max(1.0, ($ux / $rx) ** 2 + ($uy / $ry) ** 2));
        [$rx, $ry] = [$rx * $grow, $ry * $grow];
        $over = ($rx * $uy) ** 2 + ($ry * $ux) ** 2;
        $k = ($large === $sweep ? -1 : 1) * sqrt(max(0.0, (($rx * $ry) ** 2 - $over) / $over));
        [$mx, $my] = [$k * $rx * $uy / $ry, -$k * $ry * $ux / $rx];
        [$cx, $cy] = [$c * $mx - $s * $my + ($x1 + $x2) / 2, $s * $mx + $c * $my + ($y1 + $y2) / 2];
        $from = atan2(($uy - $my) / $ry, ($ux - $mx) / $rx);
        $span = atan2((-$uy - $my) / $ry, (-$ux - $mx) / $rx) - $from;
        $span += $sweep && $span < 0 ? 2 * M_PI : (!$sweep && $span > 0 ? -2 * M_PI : 0);
        $parts = max(1, (int) ceil(abs($span) / (M_PI / 2) - 1e-9));
        $step = $span / $parts;
        $t = 4 / 3 * tan($step / 4);
        $at = static fn (float $ex, float $ey): array => [$cx + $c * $rx * $ex - $s * $ry * $ey, $cy + $s * $rx * $ex + $c * $ry * $ey];
        $out = [];
        for ($i = 0; $i < $parts; $i++) {
            [$a, $b] = [$from + $i * $step, $from + ($i + 1) * $step];
            $out[] = [...$at(cos($a) - $t * sin($a), sin($a) + $t * cos($a)), ...$at(cos($b) + $t * sin($b), sin($b) - $t * cos($b)), ...$at(cos($b), sin($b))];
        }

        return $out;
    }
}
