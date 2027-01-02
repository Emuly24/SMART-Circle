<?php

declare(strict_types=1);

namespace SmartCircle\Application\Assessments;

/**
 * Many questions typed in one editor. Each starts with "Q:" and ends with its answer, "A:". The kind of question
 * follows from what is typed:
 *   - choices "a) b) c)" with the letter as answer (or * before the right one): multiple choice
 *   - a number, with a unit if there is one: number
 *   - a gap "___" in the question: fill in the gap; several right answers are separated by " / "
 *   - anything else: written answer, with the text after A: as the model answer
 * "[3]" or "(3 marks)" at the end of the question gives the marks. "Why:" after the answer is an explanation that
 * students see when their work is marked. "Paper: blank", "grid" or "lines" on its own line: the answer is drawn.
 */
final class QuestionBatch
{
    public const MAX = 60;

    /** @return list<array<string, mixed>> fields for QuestionForm::validate, plus 'answer_text' */
    public static function parse(string $text): array
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        $hasQ = preg_match('/^\s*Q\s*\d*\s*[:.)]/mi', $text) === 1;
        $start = $hasQ ? '/^\s*Q\s*\d*\s*[:.)]\s*(.*)$/iu' : '/^\s*\d{1,3}[.)]\s+(.*)$/u';
        $raw = [];
        $part = 'q';
        foreach ($lines as $line) {
            if (preg_match($start, $line, $m) === 1) {
                $raw[] = ['q' => [$m[1]], 'a' => [], 'w' => []];
                $part = 'q';
            } elseif ($raw !== [] && preg_match('/^\s*(?:A|Ans|Answer)\s*:\s*(.*)$/iu', $line, $m) === 1) {
                $part = 'a';
                $raw[array_key_last($raw)]['a'][] = $m[1];
            } elseif ($raw !== [] && preg_match('/^\s*Paper\s*:\s*(blank|grid|lines)\s*$/i', $line, $m) === 1) {
                $raw[array_key_last($raw)]['paper'] = strtolower($m[1]);
            } elseif ($raw !== [] && $part !== 'q' && preg_match('/^\s*Why\s*:\s*(.*)$/iu', $line, $m) === 1) {
                $part = 'w';
                $raw[array_key_last($raw)]['w'][] = $m[1];
            } elseif ($raw !== []) {
                $raw[array_key_last($raw)][$part][] = $line;
            } elseif (trim($line) !== '') {
                $raw[] = ['q' => [$line], 'a' => [], 'w' => []]; // words before the first Q: are not lost
            }
        }

        return array_map(static fn (array $r): array => (isset($r['paper']) ? ['type' => 'drawing', 'paper' => $r['paper']] : []) + self::question($r['q'], trim(implode("\n", $r['a']))) + ['explain' => trim(implode("\n", $r['w']))], array_slice($raw, 0, self::MAX + 1));
    }

    /** @param list<string> $lines @return array<string, mixed> */
    private static function question(array $lines, string $answer): array
    {
        $prompt = $options = [];
        $starred = null;
        foreach ($lines as $line) {
            if (preg_match('/^\s*(\*?)\s*([A-Ha-h])[.)]\s+(.+)$/u', $line, $m) === 1 && ord(strtolower($m[2])) - 97 === count($options)) {
                $starred = $m[1] === '*' ? count($options) : $starred;
                $options[] = trim($m[3]);
            } elseif ($options !== [] && trim($line) !== '') {
                $options[count($options) - 1] .= ' ' . trim($line);
            } else {
                $prompt[] = $line;
            }
        }
        $correct = $starred ?? self::choice($options, $answer);
        if (count($options) < 2 || ($correct === null && preg_match('/^\(?[a-h]\)?\.?$/i', $answer) !== 1 && $answer !== '')) {
            [$prompt, $options, $correct] = [$lines, [], null]; // "a) … b) …" are parts of one question, not choices
        }
        $text = trim(implode("\n", $prompt));
        $marks = 1;
        if (preg_match('/^(.*?)\s*[\[(]\s*(\d{1,2})\s*(?:marks?|mks?)?\s*[\])]\s*$/isu', $text, $m) === 1 && (str_ends_with(trim($text), ']') || stripos($text, 'm', strlen($m[1])) !== false)) {
            [$text, $marks] = [trim($m[1]), (int) $m[2]];
        }
        $q = ['prompt' => $text, 'marks' => $marks, 'answer_text' => $answer, 'model_answer' => $answer];
        if ($options !== []) {
            return $q + ['type' => 'mcq', 'options' => $options, 'correct' => $correct ?? -1];
        }
        if (preg_match('/_{3,}|…{2,}|\.{5,}/u', $text) === 1 && $answer !== '') {
            return $q + ['type' => 'grammar_fill', 'accepted' => implode("\n", preg_split('#\s+/\s+|\s*\|\s*|\n#u', $answer) ?: [])];
        }
        $number = self::number($answer);

        return $q + ($number !== null ? ['type' => 'numeric', 'tolerance_pct' => 1] + $number : ['type' => 'short_text']);
    }

    /** @param list<string> $options */
    private static function choice(array $options, string $answer): ?int
    {
        if (preg_match('/^\(?([a-h])(?:[).]|$)/i', $answer, $m) === 1 && isset($options[ord(strtolower($m[1])) - 97])) {
            return ord(strtolower($m[1])) - 97;
        }
        foreach ($options as $i => $o) {
            if (Marker::normaliseText($o) === Marker::normaliseText($answer)) {
                return $i;
            }
        }

        return null;
    }

    /** "1,200 kg/m^3" => 1200 and kg/m^3; "3.2 x 10^4 J" => 32000 and J. @return array{answer: string, unit: string}|null */
    private static function number(string $s): ?array
    {
        $s = str_replace(["\u{2212}", "\u{00D7}"], ['-', 'x'], $s);
        if (preg_match('/^([+-]?\d[\d,]*(?:\.\d+)?)(?:\s*[x*]\s*10\s*\^\s*\{?([+-]?\d{1,3})\}?|e([+-]?\d{1,3}))?(?:\s*(%|°?[A-Za-zµΩ][^\s\d]*(?:\^\{?-?\d\}?)?(?:\s?[A-Za-z][^\s]*)?))?$/u', $s, $m) !== 1) {
            return null;
        }
        $power = ($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? '');
        $unit = $m[4] ?? '';

        return mb_strlen($unit) > 20 ? null : ['answer' => str_replace(',', '', ltrim($m[1], '+')) . ($power !== '' ? 'e' . $power : ''), 'unit' => $unit];
    }
}
