<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/** One short name for the state of all scripts, styles and pictures: it changes when any of them changes. */
final class AssetBuild
{
    private const LOOK_AGAIN = 60;

    /** The files are looked at once a minute at most; the name is kept in $memo meanwhile. */
    public static function id(string $assets, string $memo): string
    {
        if (is_file($memo) && time() - (int) filemtime($memo) < self::LOOK_AGAIN && ($kept = (string) @file_get_contents($memo)) !== '') {
            return $kept;
        }
        $seen = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($assets, \FilesystemIterator::SKIP_DOTS)) as $f) {
            $seen[] = $f->getPathname() . ':' . $f->getMTime() . ':' . $f->getSize();
        }
        sort($seen);
        $id = substr(hash('sha256', implode("\n", $seen)), 0, 12);
        if (is_dir(dirname($memo)) || @mkdir(dirname($memo), 0700, true)) {
            @file_put_contents($memo, $id, LOCK_EX);
        }

        return $id;
    }
}
