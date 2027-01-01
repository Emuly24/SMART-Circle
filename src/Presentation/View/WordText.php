<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\View;

/** The short texts of the English word lists: escaped, with the words in ** ** in bold. */
final class WordText
{
    public static function html(string $text): string
    {
        return (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', e($text));
    }
}
