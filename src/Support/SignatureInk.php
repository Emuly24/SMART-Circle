<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * Every signature on the site in one style: brand-blue ink on a transparent background, smoothed and cropped
 * to the ink. Works for a photo of a signature on paper and for one drawn with a finger or pencil.
 * Pure apart from GD.
 */
final class SignatureInk
{
    /** Brand blue (#1D4E89). */
    public const INK = [29, 78, 137];

    public static function brand(string $bytes, int $maxWidth = 900): ?string
    {
        $info = @getimagesizefromstring($bytes);
        if ($info === false || $info[0] < 20 || $info[1] < 10 || $info[0] * $info[1] > 40_000_000) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return null;
        }
        // Flatten onto white (drawn signatures are transparent), at most $maxWidth wide.
        $scale = min(1, $maxWidth / imagesx($src));
        [$w, $h] = [max(1, (int) round(imagesx($src) * $scale)), max(1, (int) round(imagesy($src) * $scale))];
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 255, 255, 255));
        imagealphablending($img, true);
        imagecopyresampled($img, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
        imagefilter($img, IMG_FILTER_GRAYSCALE);
        // Smooth shaky or jagged edges a little (finger signatures, phone photos).
        imagefilter($img, IMG_FILTER_GAUSSIAN_BLUR);

        $lum = static fn (int $c): int => $c & 255;
        // Paper is rarely pure white: treat the brightest tones as background.
        [$minX, $minY, $maxX, $maxY] = [$w, $h, -1, -1];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if ($lum(imagecolorat($img, $x, $y)) < 160) {
                    [$minX, $minY, $maxX, $maxY] = [min($minX, $x), min($minY, $y), max($maxX, $x), max($maxY, $y)];
                }
            }
        }
        if ($maxX < 0) {
            return null;
        }
        $pad = 10;
        [$minX, $minY] = [max(0, $minX - $pad), max(0, $minY - $pad)];
        [$maxX, $maxY] = [min($w - 1, $maxX + $pad), min($h - 1, $maxY + $pad)];
        [$cw, $ch] = [$maxX - $minX + 1, $maxY - $minY + 1];
        $out = imagecreatetruecolor($cw, $ch);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        [$r, $g, $b] = self::INK;
        for ($y = 0; $y < $ch; $y++) {
            for ($x = 0; $x < $cw; $x++) {
                $l = $lum(imagecolorat($img, $minX + $x, $minY + $y));
                // Dark = solid ink, light = transparent, a soft ramp between (smooth, anti-aliased edges).
                $alpha = $l >= 205 ? 127 : ($l <= 95 ? 0 : (int) round(127 * ($l - 95) / 110));
                imagesetpixel($out, $x, $y, (int) imagecolorallocatealpha($out, $r, $g, $b, $alpha));
            }
        }
        ob_start();
        imagepng($out, null, 9);

        return (string) ob_get_clean();
    }
}
