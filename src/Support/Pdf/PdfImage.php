<?php

declare(strict_types=1);

namespace SmartCircle\Support\Pdf;

/** Reads a picture for a PDF: a photo stays a JPEG, a drawing becomes a clean PNG on white, and large ones are made smaller. */
final class PdfImage
{
    /** Wide enough for a full page at 200 dots per inch. */
    private const MAX_SIDE = 1400;
    /** More dots than this would need more memory than a shared host gives. */
    private const MAX_DOTS = 16_000_000;
    private const DRAWING_BYTES = 350_000;

    /** @return array{id: string, width: int, height: int, space: string, filter: string, data: string}|null */
    public static function read(string $path): ?array
    {
        $info = @getimagesize($path);
        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }
        [$w, $h] = $info;
        $jpeg = $info[2] === IMAGETYPE_JPEG;
        $turn = $jpeg && function_exists('exif_read_data') ? ([3 => 180, 6 => -90, 8 => 90][(int) (@exif_read_data($path)['Orientation'] ?? 1)] ?? 0) : 0;
        $plain = $jpeg && in_array($info['channels'] ?? 3, [1, 3], true);
        if (!extension_loaded('gd') || $w * $h > self::MAX_DOTS || ($plain && $turn === 0 && max($w, $h) <= self::MAX_SIDE)) {
            return $plain ? self::jpeg((string) file_get_contents($path), $w, $h, $info['channels'] ?? 3) : null;
        }

        $from = @imagecreatefromstring((string) file_get_contents($path));
        if ($from === false) {
            return null;
        }
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $to = imagecreatetruecolor($tw = max(1, (int) round($w * $scale)), $th = max(1, (int) round($h * $scale)));
        imagefill($to, 0, 0, (int) imagecolorallocate($to, 255, 255, 255));
        imagecopyresampled($to, $from, 0, 0, 0, 0, $tw, $th, $w, $h);
        unset($from);
        if ($turn !== 0) {
            $to = imagerotate($to, $turn, 0);
            [$tw, $th] = [imagesx($to), imagesy($to)];
        }
        if (!$jpeg) {
            $data = self::pngData(self::bytes(static fn () => imagepng($to, null, 9)));
            if (strlen($data) <= self::DRAWING_BYTES) {
                return ['id' => 'I' . substr(md5($data), 0, 12), 'width' => $tw, 'height' => $th, 'space' => 'DeviceRGB',
                    'filter' => "/Filter /FlateDecode /DecodeParms << /Predictor 15 /Colors 3 /BitsPerComponent 8 /Columns $tw >>", 'data' => $data];
            }
        }

        return self::jpeg(self::bytes(static fn () => imagejpeg($to, null, 84)), $tw, $th, 3);
    }

    /** @return array{id: string, width: int, height: int, space: string, filter: string, data: string} */
    private static function jpeg(string $data, int $w, int $h, int $channels): array
    {
        return ['id' => 'I' . substr(md5($data), 0, 12), 'width' => $w, 'height' => $h, 'space' => $channels === 1 ? 'DeviceGray' : 'DeviceRGB', 'filter' => '/Filter /DCTDecode', 'data' => $data];
    }

    private static function bytes(callable $write): string
    {
        ob_start();
        $write();

        return (string) ob_get_clean();
    }

    /** The compressed dots inside a PNG: a PDF reads the same format. */
    private static function pngData(string $png): string
    {
        $data = '';
        for ($at = 8; $at < strlen($png); $at += 12 + $length) {
            $length = unpack('N', $png, $at)[1];
            if (substr($png, $at + 4, 4) === 'IDAT') {
                $data .= substr($png, $at + 8, $length);
            }
        }

        return $data;
    }
}
