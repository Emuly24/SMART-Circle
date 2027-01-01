<?php

declare(strict_types=1);

namespace SmartCircle\Application\Playground;

use SmartCircle\Application\Assessments\QuestionBatch;
use SmartCircle\Application\Assessments\QuestionForm;
use SmartCircle\Support\PracticeDrills;

/**
 * Reads the practice page of a topic. Questions are typed as in the question bank (Q: and A:), with more lines below:
 *   ## Part            Note: 12 / Lesson: 3 (the part joins the playground when that is finished)
 *   Q: ... [2]  A: ... Simple: / Hint: (up to 3) / Steps: / Sample: (remarks after //) / Mistake: / Level: 1-3 / Drill: key / Paper: grid / Within: 2%
 *   Words: a theme     then "word = meaning" lines
 *   Order: a title     then the steps in the right order
 *   Practical: a title then Aim: Safety: Apparatus: Method: Observations: (a | b) Conclusion:
 */
final class PracticeText
{
    public const MAX = 120000;
    private const ITEM = ['A', 'Simple', 'Hint', 'Steps', 'Sample', 'Mistake', 'Level', 'Drill', 'Paper', 'Within'];
    private const PRACTICAL = ['Aim', 'Safety', 'Apparatus', 'Method', 'Observations', 'Conclusion'];

    /** @return array{parts: list<array<string, mixed>>, errors: list<string>} */
    public static function parse(string $text): array
    {
        $errors = [];
        $parts = [];
        $new = static fn (string $title): array => ['title' => $title, 'note' => null, 'lesson' => null, 'items' => [], 'words' => [], 'orders' => [], 'practicals' => []];
        $part = $new('');
        $ids = [];
        foreach (self::pieces($text) as [$label, $head, $body, $line, $inner]) {
            $all = trim($head . "\n" . $body);
            switch ($label) {
                case 'part':
                    $parts[] = $part;
                    $part = $new(self::line($head, 120));
                    break;
                case 'Note':
                case 'Lesson':
                    ctype_digit(trim($head)) ? $part[strtolower($label)] = (int) $head : $errors[] = "Line $line: $label: needs a number, as in its address.";
                    break;
                case 'Words':
                    [$rows, $wrong] = self::words($body);
                    foreach ($wrong as $w) {
                        $errors[] = "Line $line, Words: “{$w}” needs a = between the word and its meaning.";
                    }
                    count($rows) >= 2 ? $part['words'][] = ['title' => self::line($head, 120), 'rows' => $rows] : $errors[] = "Line $line: Words: needs at least two lines like: word = meaning.";
                    break;
                case 'Order':
                    $rows = array_map(static fn (string $s): string => (string) preg_replace('/^(?:\d{1,2}[.)]|[-*•])\s+/u', '', $s), self::list($body));
                    count($rows) >= 3 ? $part['orders'][] = ['title' => self::line($head, 200), 'rows' => array_slice($rows, 0, 12)] : $errors[] = "Line $line: Order: needs at least three steps, one on each line.";
                    break;
                case 'Practical':
                    $p = ['title' => self::line($head, 150)];
                    foreach ($inner as [$k, $v]) {
                        $p[strtolower($k)] = trim($v);
                    }
                    foreach (['aim', 'apparatus', 'method'] as $k) {
                        if (($p[$k] ?? '') === '') {
                            $errors[] = "Line $line: the practical “{$p['title']}” needs " . ucfirst($k) . ':';
                        }
                    }
                    $p['observations'] = array_slice(array_values(array_filter(array_map('trim', explode('|', $p['observations'] ?? '')), static fn (string $s): bool => $s !== '')), 0, 6);
                    $part['practicals'][] = $p;
                    break;
                case 'Q':
                    [$item, $wrong] = self::item($head, $body, $inner, $line);
                    $n = $ids[$item['id']] = ($ids[$item['id']] ?? 0) + 1;
                    $item['id'] .= $n > 1 ? (string) $n : '';
                    $part['items'][] = $item;
                    array_push($errors, ...$wrong);
                    break;
                default:
                    if ($all !== '') {
                        $errors[] = "Line $line: “" . mb_strimwidth($all, 0, 60, '…') . '” belongs to nothing. Start with Q:, Words:, Order:, Practical: or ## for a part.';
                    }
            }
        }
        $parts[] = $part;
        $parts = array_values(array_filter($parts, static fn (array $p): bool => $p['items'] !== [] || $p['words'] !== [] || $p['orders'] !== [] || $p['practicals'] !== []));

        return ['parts' => $parts, 'errors' => $errors];
    }

    /** @param list<array<string, mixed>> $parts @return array{questions: int, words: int, orders: int, drills: int, parts: list<string>, practicals: list<string>} */
    public static function counts(array $parts): array
    {
        $c = ['questions' => 0, 'words' => 0, 'orders' => 0, 'drills' => 0, 'parts' => [], 'practicals' => []];
        foreach ($parts as $p) {
            $c['questions'] += count($p['items']);
            $c['orders'] += count($p['orders']);
            $c['drills'] += count(array_filter(array_column($p['items'], 'drill')));
            $c['words'] += array_sum(array_map(static fn (array $w): int => count($w['rows']), $p['words']));
            $c['parts'][] = mb_strimwidth($p['title'], 0, 50, '…');
            array_push($c['practicals'], ...array_map(static fn (array $x): string => mb_strimwidth($x['title'], 0, 60, '…'), $p['practicals']));
        }
        $c['parts'] = array_slice(array_values(array_filter($c['parts'])), 0, 3);
        $c['practicals'] = array_slice($c['practicals'], 0, 3);

        return $c;
    }

    /**
     * The text in labelled pieces. A label inside a question or a practical goes with it.
     * @return list<array{0: string, 1: string, 2: string, 3: int, 4: list<array{0: string, 1: string}>}> label, rest of its line, lines below, line number, inner labels
     */
    private static function pieces(string $text): array
    {
        $out = [];
        $open = null;
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", mb_substr($text, 0, self::MAX))) as $i => $line) {
            if (preg_match('/^##\s+(.+)$/u', $line, $m) === 1) {
                $out[] = ['part', $m[1], '', $i + 1, []];
                $open = null;
            } elseif (preg_match('/^\s*(?:(Q)\s*\d*|(Note|Lesson|Words|Order|Practical))\s*:\s*(.*)$/u', $line, $m) === 1) {
                $out[] = [$m[1] !== '' ? 'Q' : $m[2], $m[3], '', $i + 1, []];
                $open = ['Q' => self::ITEM, 'Practical' => self::PRACTICAL][$m[1] !== '' ? 'Q' : $m[2]] ?? null;
            } elseif ($open !== null && preg_match('/^\s*(' . implode('|', $open) . ')\s*:\s*(.*)$/u', $line, $m) === 1) {
                $out[array_key_last($out)][4][] = [$m[1], $m[2]];
            } elseif ($out === [] || $out[array_key_last($out)][0] === 'part' || in_array($out[array_key_last($out)][0], ['Note', 'Lesson'], true)) {
                if (trim($line) !== '') {
                    $out[] = ['', $line, '', $i + 1, []];
                }
            } else {
                $last = array_key_last($out);
                if ($out[$last][4] !== []) {
                    $out[$last][4][array_key_last($out[$last][4])][1] .= "\n" . $line;
                } else {
                    $out[$last][2] .= "\n" . $line;
                }
            }
        }

        return $out;
    }

    /** @param list<array{0: string, 1: string}> $inner @return array{0: array<string, mixed>, 1: list<string>} */
    private static function item(string $head, string $body, array $inner, int $line): array
    {
        $x = ['simple' => '', 'hints' => [], 'steps' => '', 'sample' => [], 'mistakes' => [], 'level' => 1, 'drill' => ''];
        $errors = [];
        $answer = $paper = '';
        $within = 1.0; // percent: rounding while working must not make an answer wrong
        foreach ($inner as [$k, $v]) {
            $v = trim($v);
            if ($v === '') {
                continue;
            }
            match ($k) {
                'A' => $answer = $v,
                'Hint' => $x['hints'][] = $v,
                'Mistake' => $x['mistakes'][] = $v,
                'Sample' => $x['sample'] = self::sample($v),
                'Level' => $x['level'] = max(1, min(3, (int) $v)),
                'Paper' => $paper = $v,
                'Within' => $within = (float) $v,
                default => $x[strtolower($k)] = $v,
            };
        }
        $x['hints'] = array_slice($x['hints'], 0, 3);
        $q = QuestionBatch::parse('Q: ' . $head . $body . "\nA: " . $answer)[0];
        if ($paper !== '') {
            $q = ['type' => 'drawing', 'paper' => $paper] + $q;
        } elseif ($q['type'] === 'numeric') {
            $q['tolerance_pct'] = max(0.0, min(20.0, $within));
        }
        $v = QuestionForm::validate(['form' => 1, 'subject' => 'physics'] + $q);
        foreach ($v['errors'] as $k => $e) {
            $errors[] = "Line $line: " . ($k === 'correct' ? 'Say which choice is right: A: b' : $e);
        }
        if ($answer === '' && $q['type'] !== 'mcq') {
            $errors[] = "Line $line: type the answer on its own line, after A:";
        }
        if ($x['drill'] !== '' && !isset(PracticeDrills::ALL[$x['drill']])) {
            $errors[] = "Line $line: there is no drill called “{$x['drill']}”. The list is under “How to type it”.";
            $x['drill'] = '';
        }

        return [['id' => substr(sha1($v['clean']['prompt']), 0, 8), 'type' => $v['clean']['type'], 'prompt' => $v['clean']['prompt'], 'data' => $v['clean']['data'], 'marks' => $v['clean']['marks'], 'answer' => $answer] + $x, $errors];
    }

    /** "F = ma // start with the formula" @return list<array{0: string, 1: string}> */
    private static function sample(string $text): array
    {
        return array_map(static function (string $l): array {
            $p = preg_split('#\s+//\s*#u', $l, 2) ?: [$l];

            return [trim($p[0]), trim($p[1] ?? '')];
        }, self::list($text));
    }

    /** @return array{0: list<array{0: string, 1: string}>, 1: list<string>} */
    private static function words(string $text): array
    {
        $rows = $wrong = [];
        foreach (self::list($text) as $l) {
            $p = preg_split('/\s+=\s+/u', $l, 2) ?: [];
            count($p) === 2 && $p[0] !== '' && $p[1] !== '' ? $rows[] = [mb_substr($p[0], 0, 120), mb_substr($p[1], 0, 400)] : $wrong[] = mb_strimwidth($l, 0, 50, '…');
        }

        return [$rows, $wrong];
    }

    /** @return list<string> */
    private static function list(string $text): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", $text)), static fn (string $s): bool => $s !== ''));
    }

    private static function line(string $s, int $max): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $s)), 0, $max);
    }
}
