<?php

declare(strict_types=1);

namespace SmartCircle\Application\Assessments;

/**
 * Did the student try? The next part of the notes opens only when every question has an answer. A wrong answer
 * counts as a try; an empty one, "?" or "I don't know" does not. Pure.
 */
final class Attempt
{
    private const NO_TRY = '/^(?:i (?:really )?(?:do not|don\'?t|dont) know|idk|no idea|not sure|nothing|none|no answer|skip|pass|n\/?a)$/u';

    /** @param array<string, mixed> $q a question with its type and data */
    public static function tried(array $q, string $answer, bool $drawn = false): bool
    {
        $a = Marker::normaliseText($answer);
        if ($drawn) {
            return true;
        }

        return match ($q['type']) {
            'mcq' => ctype_digit($a) && isset($q['data']['options'][(int) $a]),
            'numeric' => preg_match('/\d/', $a) === 1,
            'drawing' => false, // words alone are not a drawing
            'short_text' => preg_match(self::NO_TRY, $a) !== 1 && preg_match_all('/[\p{L}\p{N}]/u', $a) >= 3,
            default => preg_match(self::NO_TRY, $a) !== 1 && preg_match('/[\p{L}\p{N}]/u', $a) === 1,
        };
    }

    /**
     * @param list<array<string, mixed>> $questions
     * @param array<int, string> $answers by question id
     * @param list<int> $drawn questions with a drawing
     * @return array<int, int> question id => its number on the page, for those still without a try
     */
    public static function missing(array $questions, array $answers, array $drawn = []): array
    {
        $out = [];
        foreach ($questions as $i => $q) {
            if (!self::tried($q, (string) ($answers[(int) $q['id']] ?? ''), in_array((int) $q['id'], $drawn, true))) {
                $out[(int) $q['id']] = $i + 1;
            }
        }

        return $out;
    }

    /** @param array<int, int> $missing */
    public static function message(array $missing): string
    {
        $n = array_values($missing);
        $last = array_pop($n);

        return ($n === [] ? "Question $last still needs" : 'Questions ' . implode(', ', $n) . " and $last still need") . ' an answer. Your other answers are saved. '
            . 'Look at the part above again and write what you think: a try that is not right also helps you learn.';
    }
}
