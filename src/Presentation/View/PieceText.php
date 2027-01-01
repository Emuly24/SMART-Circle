<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\View;

/** A piece of writing as HTML: paragraphs, and the lines of an address. */
final class PieceText
{
    public static function html(string $text, string $part = ''): string
    {
        $out = '';
        foreach (preg_split('/\n\s*\n/', trim($text)) ?: [] as $p) {
            $out .= $p === '' ? '' : '<p>' . nl2br(e($p), false) . '</p>';
        }

        return $part === '' ? $out : '<div class="sheet__part sheet__part--' . e($part) . '">' . $out . '</div>';
    }
}
