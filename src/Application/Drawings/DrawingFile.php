<?php

declare(strict_types=1);

namespace SmartCircle\Application\Drawings;

/**
 * Checks and keeps the picture of a drawing or a photo of paper: at most 1600 px and about 600 KB, so that a whole
 * exam of drawings stays small on the host and on students' data. Drawings are PNG, photos JPEG. Photos are always made
 * again here, which also removes where and with which phone they were taken.
 */
final class DrawingFile
{
    public const LONGEST = 1600;
    public const MAX_BYTES = 600 * 1024;
    /** Drawings may be long pages; the browser already makes them small enough. */
    private const MAX_SIDE = 2400;

    public function __construct(private readonly string $storageRoot)
    {
    }

    /**
     * What the drawing page sends: a data address. Pure apart from GD.
     * @return array{bytes: string, mime: string, width: int, height: int}|null
     */
    public static function fromDataUrl(string $url): ?array
    {
        if (preg_match('#^data:image/(png|jpeg);base64,#', $url, $m) !== 1 || strlen($url) > self::MAX_BYTES * 1.4) {
            return null;
        }
        $bytes = base64_decode(substr($url, strlen($m[0])), true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if ($info === false || $info['mime'] !== 'image/' . $m[1] || $info[0] < 8 || $info[1] < 8 || max($info[0], $info[1]) > self::MAX_SIDE) {
            return null;
        }

        return $m[1] === 'jpeg' && function_exists('imagecreatefromstring') ? self::photo($bytes) : ['bytes' => $bytes, 'mime' => $info['mime'], 'width' => $info[0], 'height' => $info[1]];
    }

    /**
     * A photo from a phone, turned the right way up and made small.
     * @return array{bytes: string, mime: string, width: int, height: int}|null
     */
    public static function photo(string $bytes): ?array
    {
        $info = @getimagesizefromstring($bytes);
        if ($info === false || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true) || $info[0] < 8 || $info[1] < 8 || $info[0] * $info[1] > 30_000_000) {
            return null;
        }
        $src = function_exists('imagecreatefromstring') ? @imagecreatefromstring($bytes) : false;
        if ($src === false) {
            return null;
        }
        $turn = $info['mime'] === 'image/jpeg' ? match (self::orientation($bytes)) { 3 => 180, 6 => 270, 8 => 90, default => 0 } : 0;
        if ($turn !== 0) {
            $src = imagerotate($src, $turn, 0) ?: $src;
        }
        for ($longest = self::LONGEST; $longest >= 800; $longest -= 400) {
            $k = min(1, $longest / max(imagesx($src), imagesy($src)));
            [$w, $h] = [max(1, (int) round(imagesx($src) * $k)), max(1, (int) round(imagesy($src) * $k))];
            $out = imagecreatetruecolor($w, $h);
            imagefill($out, 0, 0, (int) imagecolorallocate($out, 255, 255, 255));
            imagecopyresampled($out, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
            ob_start();
            imagejpeg($out, null, 78);
            $made = (string) ob_get_clean();
            if (strlen($made) <= self::MAX_BYTES) {
                return ['bytes' => $made, 'mime' => 'image/jpeg', 'width' => $w, 'height' => $h];
            }
        }

        return null;
    }

    private static function orientation(string $bytes): int
    {
        if (!function_exists('exif_read_data')) {
            return 1;
        }
        $file = fopen('php://temp', 'r+b');
        if ($file === false) {
            return 1;
        }
        fwrite($file, $bytes);
        rewind($file);
        $exif = @exif_read_data($file);
        fclose($file);

        return (int) ($exif['Orientation'] ?? 1);
    }

    /** @param array{bytes: string, mime: string, width: int, height: int} $picture @return string|null path in storage/, null when it could not be written */
    public function keep(array $picture): ?string
    {
        $folder = 'drawings/' . date('Y-m');
        $dir = rtrim($this->storageRoot, '/') . '/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return null;
        }
        $path = $folder . '/' . bin2hex(random_bytes(16)) . ($picture['mime'] === 'image/png' ? '.png' : '.jpg');

        return @file_put_contents(rtrim($this->storageRoot, '/') . '/' . $path, $picture['bytes']) === strlen($picture['bytes']) ? $path : null;
    }

    public function path(string $relative): ?string
    {
        $path = rtrim($this->storageRoot, '/') . '/' . $relative;

        return !str_contains($relative, '..') && is_file($path) ? $path : null;
    }

    /**
     * Takes away the files of one month that nothing points to any more: their homework or question was deleted. Files of
     * the last day stay, because their row may be about to be written.
     * @param callable(list<string>): list<string> $used which of these paths are still in use
     */
    public function sweep(string $month, callable $used): int
    {
        if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            return 0;
        }
        $paths = [];
        foreach (glob(rtrim($this->storageRoot, '/') . '/drawings/' . $month . '/*.{png,jpg}', GLOB_BRACE) ?: [] as $file) {
            if ((int) @filemtime($file) < time() - 86400) {
                $paths[] = 'drawings/' . $month . '/' . basename($file);
            }
        }
        $gone = 0;
        foreach (array_chunk($paths, 200) as $some) {
            foreach (array_diff($some, $used($some)) as $path) {
                $this->drop($path);
                $gone++;
            }
        }

        return $gone;
    }

    /** @return list<string> months that have pictures, e.g. 2027-01 */
    public function months(): array
    {
        return array_map('basename', glob(rtrim($this->storageRoot, '/') . '/drawings/*', GLOB_ONLYDIR) ?: []);
    }

    public function drop(?string $relative): void
    {
        $path = $relative === null ? null : $this->path($relative);
        if ($path !== null) {
            @unlink($path);
        }
    }
}
