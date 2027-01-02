<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

use SmartCircle\Application\Assessments\QuestionBatch;

/**
 * Reads one file of ready-made notes (docs/authoring.md):
 *
 *   Title: / Topic: / Summary: / Objectives: (one on each line)
 *   ===
 *   [objectives]           the objectives, as a list
 *   # A section            one text part; every line that starts with "# " begins a new one
 *   [picture: name | caption | what it shows]
 *   [exercise] ... [/exercise]      questions as in "Add many at once"
 *   [end exercise] ... [/exercise]  the exercise at the end
 */
final class ReadyNotesText
{
    /**
     * @return array{title: string, topic: string, summary: string, objectives: list<string>,
     *   parts: list<array{type: string, body: string, name?: string, alt?: string, final?: bool, questions?: list<array<string, mixed>>}>}
     */
    public static function parse(string $text): array
    {
        [$head, $body] = array_pad(explode("\n===\n", str_replace("\r\n", "\n", $text), 2), 2, '');
        $meta = ['title' => '', 'topic' => '', 'summary' => '', 'objectives' => ''];
        $key = '';
        foreach (explode("\n", $head) as $line) {
            if (preg_match('/^(Title|Topic|Summary|Objectives):\s*(.*)$/', $line, $m) === 1) {
                $key = strtolower($m[1]);
                $meta[$key] = $m[2];
            } elseif ($key !== '') {
                $meta[$key] = trim($meta[$key] . "\n" . $line);
            }
        }
        $objectives = array_values(array_filter(array_map(static fn (string $l): string => ltrim(trim($l), '- '), explode("\n", $meta['objectives']))));
        $body = (string) preg_replace_callback('/^\[objectives\]$/m', static fn (): string => implode("\n", array_map(static fn (string $o): string => '- ' . $o, $objectives)), $body);
        $parts = [];
        $buffer = [];
        $exercise = null;
        $flush = static function () use (&$parts, &$buffer): void {
            $t = trim(implode("\n", $buffer), "\n");
            if (trim($t) !== '') {
                $parts[] = ['type' => 'text', 'body' => $t];
            }
            $buffer = [];
        };
        foreach (explode("\n", $body) as $line) {
            if ($exercise !== null) {
                if (trim($line) === '[/exercise]') {
                    $exercise['questions'] = QuestionBatch::parse($exercise['body']);
                    $parts[] = $exercise;
                    $exercise = null;
                } else {
                    $exercise['body'] .= $line . "\n";
                }
            } elseif (preg_match('/^\[(end )?exercise\]$/', trim($line), $m) === 1) {
                $flush();
                $exercise = ['type' => 'exercise', 'body' => '', 'final' => isset($m[1])];
            } elseif (preg_match('/^\[picture:\s*([a-z0-9-]+)\s*\|\s*([^|]*?)\s*\|\s*([^|]*?)\s*\]$/', trim($line), $m) === 1) {
                $flush();
                $parts[] = ['type' => 'picture', 'name' => $m[1], 'body' => $m[2], 'alt' => $m[3]];
            } else {
                if (str_starts_with($line, '# ')) {
                    $flush();
                }
                $buffer[] = $line;
            }
        }
        $flush();

        return ['title' => trim($meta['title']), 'topic' => trim($meta['topic']), 'summary' => trim((string) preg_replace('/\s+/', ' ', $meta['summary'])),
            'objectives' => $objectives, 'parts' => $parts];
    }
}
