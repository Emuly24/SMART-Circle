<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * Sets a passage as verses, one sentence each, for the philosophy page. When several sentences open with the same words
 * ("Educate me"), those words are kept apart so the page can show them as a refrain. The words never change.
 */
final class Verses
{
    /** The longest opening looked for, in words. */
    private const OPENING = 4;

    /** @return list<array{refrain: string, parts: list<array{text: string, strong: bool}>}> */
    public static function of(string $text): array
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            return [];
        }
        $sentences = preg_split('/(?<=[.!?…]|[.!?…][”"*])\s+/u', $text) ?: [$text];
        $refrain = self::refrain($sentences);
        $out = [];
        foreach ($sentences as $s) {
            $has = $refrain !== '' && preg_match('/^' . preg_quote($refrain, '/') . '(?!\w)/u', $s) === 1;
            $out[] = ['refrain' => $has ? $refrain : '', 'parts' => self::parts($has ? mb_substr($s, mb_strlen($refrain)) : $s)];
        }

        return $out;
    }

    /** The longest opening of at least two words that three or more sentences, and most of them, share. @param list<string> $sentences */
    private static function refrain(array $sentences): string
    {
        for ($n = self::OPENING; $n >= 2; $n--) {
            $seen = [];
            foreach ($sentences as $s) {
                if (preg_match('/^((?:[\p{L}’\']+ ){' . ($n - 1) . '}[\p{L}’\']+)/u', $s, $m) === 1) {
                    $seen[$m[1]] = ($seen[$m[1]] ?? 0) + 1;
                }
            }
            arsort($seen);
            $best = (string) array_key_first($seen);
            // "Educate me by" covers fewer sentences than "Educate me": the shorter one is the refrain then.
            if ($seen !== [] && $seen[$best] >= 3 && $seen[$best] * 2 > count($sentences)) {
                $shorter = $n > 2 ? preg_replace('/ [^ ]+$/u', '', $best) : $best;
                $wider = count(array_filter($sentences, static fn (string $s): bool => str_starts_with($s, (string) $shorter)));
                if ($n === 2 || $wider === $seen[$best]) {
                    return $best;
                }
            }
        }

        return '';
    }

    /** @return list<array{text: string, strong: bool}> words between * are the strong ones */
    private static function parts(string $s): array
    {
        $bits = explode('*', $s);
        if (count($bits) % 2 === 0) {
            return [['text' => $s, 'strong' => false]];
        }
        $out = [];
        foreach ($bits as $i => $bit) {
            if ($bit !== '') {
                $out[] = ['text' => $bit, 'strong' => $i % 2 === 1];
            }
        }

        return $out;
    }
}
