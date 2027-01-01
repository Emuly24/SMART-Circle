<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * Makes QR codes for web addresses, with no outside service: bytes, error correction M (15% of the code may be dirty or
 * badly printed), versions 1 to 10 (up to 213 bytes). Follows ISO/IEC 18004.
 */
final class QrCode
{
    /** version => [error words per block, blocks in group 1, data words in each, blocks in group 2 (one word more each)] */
    private const BLOCKS = [
        1 => [10, 1, 16, 0], 2 => [16, 1, 28, 0], 3 => [26, 1, 44, 0], 4 => [18, 2, 32, 0], 5 => [24, 2, 43, 0],
        6 => [16, 4, 27, 0], 7 => [18, 4, 31, 0], 8 => [22, 2, 38, 2], 9 => [22, 3, 36, 2], 10 => [26, 4, 43, 1],
    ];
    private const ALIGN = [1 => [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];

    /** @return list<list<bool>> rows of dark squares, without the empty edge (4 squares) a printed code needs */
    public static function matrix(string $text): array
    {
        $version = 0;
        foreach (self::BLOCKS as $v => [, $a, $words, $b]) {
            $room = $a * $words + $b * ($words + 1);
            if ($version === 0 && strlen($text) + ($v < 10 ? 2 : 3) <= $room) {
                $version = $v;
                break;
            }
        }
        if ($version === 0) {
            throw new \InvalidArgumentException('Too long for a QR code.');
        }

        return self::draw($version, self::words($text, $version, $room));
    }

    /** The code as one SVG path, each square 1 x 1. */
    public static function path(string $text): string
    {
        $d = '';
        foreach (self::matrix($text) as $y => $row) {
            for ($x = 0, $n = count($row); $x < $n; $x++) {
                if ($row[$x]) {
                    $from = $x;
                    while ($x + 1 < $n && $row[$x + 1]) {
                        $x++;
                    }
                    $w = $x - $from + 1;
                    $d .= "M$from {$y}h{$w}v1h-{$w}z";
                }
            }
        }

        return $d;
    }

    /** Data and error correction, in the order the squares need them. @return list<int> */
    private static function words(string $text, int $version, int $room): array
    {
        $bits = '0100' . sprintf('%0' . ($version < 10 ? 8 : 16) . 'b', strlen($text));
        foreach (str_split($text) as $char) {
            $bits .= sprintf('%08b', ord($char));
        }
        $bits = substr($bits . '0000', 0, $room * 8);
        $data = array_map(static fn (string $b): int => (int) bindec(str_pad($b, 8, '0')), str_split($bits, 8));
        for ($i = 0; count($data) < $room; $i++) {
            $data[] = $i % 2 === 0 ? 0xEC : 0x11;
        }

        [$errors, $a, $words, $b] = self::BLOCKS[$version];
        $blocks = [];
        for ($i = 0, $at = 0; $i < $a + $b; $i++, $at += $length) {
            $length = $words + ($i < $a ? 0 : 1);
            $blocks[] = array_slice($data, $at, $length);
        }
        $fixes = array_map(static fn (array $block): array => self::correction($block, $errors), $blocks);
        $out = [];
        foreach ([[$blocks, $words + 1], [$fixes, $errors]] as [$from, $n]) {
            for ($i = 0; $i < $n; $i++) {
                foreach ($from as $block) {
                    if (isset($block[$i])) {
                        $out[] = $block[$i];
                    }
                }
            }
        }

        return $out;
    }

    /** Reed-Solomon. @param list<int> $data @return list<int> */
    private static function correction(array $data, int $n): array
    {
        [$exp, $log] = [[], []];
        for ($i = 0, $v = 1; $i < 255; $i++) {
            $exp[$i] = $exp[$i + 255] = $v;
            $log[$v] = $i;
            $v = $v * 2 ^ ($v > 127 ? 0x11D : 0);
        }
        $times = static fn (int $a, int $b): int => $a === 0 || $b === 0 ? 0 : $exp[$log[$a] + $log[$b]];
        $generator = [1];
        for ($i = 0; $i < $n; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $k => $g) {
                $next[$k] ^= $g;
                $next[$k + 1] ^= $times($g, $exp[$i]);
            }
            $generator = $next;
        }
        $rest = [...$data, ...array_fill(0, $n, 0)];
        foreach (array_keys($data) as $i) {
            $lead = $rest[$i];
            foreach ($generator as $k => $g) {
                $rest[$i + $k] ^= $times($g, $lead);
            }
        }

        return array_slice($rest, count($data));
    }

    /** @param list<int> $words @return list<list<bool>> */
    private static function draw(int $version, array $words): array
    {
        $size = 17 + 4 * $version;
        $fixed = array_fill(0, $size, array_fill(0, $size, null));
        foreach ([[0, 0], [0, $size - 7], [$size - 7, 0]] as [$top, $left]) {
            for ($y = -1; $y <= 7; $y++) {
                for ($x = -1; $x <= 7; $x++) {
                    if (isset($fixed[$top + $y]) && array_key_exists($left + $x, $fixed[$top + $y])) {
                        $ring = max(abs($y - 3), abs($x - 3));
                        $fixed[$top + $y][$left + $x] = $ring !== 2 && $ring !== 4;
                    }
                }
            }
        }
        for ($i = 8; $i < $size - 8; $i++) {
            $fixed[6][$i] = $fixed[$i][6] = $i % 2 === 0;
        }
        $align = self::ALIGN[$version];
        $last = end($align);
        foreach ($align as $cy) {
            foreach ($align as $cx) {
                if (($cy === 6 && $cx === 6) || ($cy === 6 && $cx === $last) || ($cy === $last && $cx === 6)) {
                    continue;
                }
                for ($y = -2; $y <= 2; $y++) {
                    for ($x = -2; $x <= 2; $x++) {
                        $fixed[$cy + $y][$cx + $x] = max(abs($y), abs($x)) !== 1;
                    }
                }
            }
        }
        if ($version >= 7) {
            $code = self::check($version, 12, 0x1F25);
            for ($i = 0; $i < 18; $i++) {
                $fixed[intdiv($i, 3)][$size - 11 + $i % 3] = $fixed[$size - 11 + $i % 3][intdiv($i, 3)] = (bool) ($code >> $i & 1);
            }
        }
        $fixed = self::format($fixed, $size, 0);

        $bits = implode('', array_map(static fn (int $w): string => sprintf('%08b', $w), $words));
        $free = [];
        for ($right = $size - 1, $up = true; $right > 0; $right -= 2, $up = !$up) {
            $right = $right === 6 ? 5 : $right;
            for ($i = 0; $i < $size; $i++) {
                $y = $up ? $size - 1 - $i : $i;
                foreach ([$right, $right - 1] as $x) {
                    if ($fixed[$y][$x] === null) {
                        $free[] = [$y, $x, ($bits[count($free)] ?? '0') === '1'];
                    }
                }
            }
        }

        $best = null;
        $least = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $try = self::format($fixed, $size, $mask);
            foreach ($free as [$y, $x, $dark]) {
                $flip = match ($mask) {
                    0 => ($y + $x) % 2, 1 => $y % 2, 2 => $x % 3, 3 => ($y + $x) % 3,
                    4 => (intdiv($y, 2) + intdiv($x, 3)) % 2, 5 => $y * $x % 2 + $y * $x % 3,
                    6 => ($y * $x % 2 + $y * $x % 3) % 2, default => (($y + $x) % 2 + $y * $x % 3) % 2,
                } === 0;
                $try[$y][$x] = $dark !== $flip;
            }
            if (($score = self::penalty($try, $size)) < $least) {
                [$best, $least] = [$try, $score];
            }
        }

        return $best ?? [];
    }

    /** The two places that say how the code was made. @param list<list<?bool>> $m @return list<list<?bool>> */
    private static function format(array $m, int $size, int $mask): array
    {
        $code = self::check($mask, 10, 0x537) ^ 0x5412; // level M is 00
        for ($i = 0; $i < 15; $i++) {
            $on = (bool) ($code >> $i & 1);
            $m[$i < 6 ? $i : ($i < 8 ? $i + 1 : $size - 15 + $i)][8] = $on;
            $m[8][$i < 8 ? $size - 1 - $i : ($i === 8 ? 7 : 14 - $i)] = $on;
        }
        $m[$size - 8][8] = true;

        return $m;
    }

    /** A number followed by its check bits (BCH). */
    private static function check(int $value, int $bits, int $divisor): int
    {
        $rest = $value << $bits;
        for ($top = strlen(decbin($divisor)) - 1, $i = strlen(decbin($rest)) - 1; $i >= $top; $i--) {
            $rest ^= $rest >> $i & 1 ? $divisor << ($i - $top) : 0;
        }

        return $value << $bits | $rest;
    }

    /** How hard a code is to read. @param list<list<bool>> $m */
    private static function penalty(array $m, int $size): int
    {
        $score = 0;
        $dark = 0;
        $rows = array_map(static fn (array $r): string => implode('', array_map(static fn (?bool $b): string => $b ? '1' : '0', $r)), $m);
        $columns = array_map(static fn (int $x): string => implode('', array_column(array_map('str_split', $rows), $x)), range(0, $size - 1));
        foreach ([...$rows, ...$columns] as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $run) {
                $score += strlen($run) - 2;
            }
            $score += 40 * (preg_match_all('/(?=10111010000)/', $line) + preg_match_all('/(?=00001011101)/', $line));
        }
        for ($y = 0; $y < $size; $y++) {
            $dark += substr_count($rows[$y], '1');
            for ($x = 0; $y < $size - 1 && $x < $size - 1; $x++) {
                $score += in_array(substr($rows[$y], $x, 2) . substr($rows[$y + 1], $x, 2), ['0000', '1111'], true) ? 3 : 0;
            }
        }

        return $score + 10 * (int) floor(abs($dark * 20 - $size * $size * 10) / ($size * $size));
    }
}
