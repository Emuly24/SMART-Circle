<?php

declare(strict_types=1);

namespace SmartCircle\Data;

/** Reads database/writing: what each kind of writing is made of, with a model, mistakes and things to write about. */
final class WritingGuides
{
    /** In the order of the pages. */
    public const KINDS = ['casual-letter', 'business-letter', 'speech', 'composition', 'short-story', 'article', 'report', 'debate', 'dialogue', 'letter-to-a-teacher'];

    /** @var array<string, array<string, mixed>> */
    private array $read = [];

    public function __construct(private readonly string $directory)
    {
    }

    /** @return array<string, array<string, mixed>> every kind by its name in the address */
    public function all(): array
    {
        $all = [];
        foreach (self::KINDS as $k) {
            $all[$k] = $this->find($k);
        }

        return array_filter($all);
    }

    /** @return array<string, mixed>|null */
    public function find(string $kind): ?array
    {
        if (!in_array($kind, self::KINDS, true)) {
            return null;
        }
        $file = $this->directory . '/' . $kind . '.txt';

        return $this->read[$kind] ??= is_file($file) ? ['kind' => $kind] + self::parse((string) file_get_contents($file)) : [];
    }

    /**
     * Lines "name: value", then sections "## part: key | Label | body, long", "## tone", "## mistakes", "## model: task"
     * (with "@part", its words, and ">> why it works") and "## prompts". Pure.
     *
     * @return array<string, mixed>
     */
    public static function parse(string $text): array
    {
        $g = ['name' => '', 'intro' => '', 'min' => 0, 'max' => 0, 'register' => 'neutral', 'checks' => [], 'fill' => '', 'ready' => false,
            'parts' => [], 'tone' => [], 'mistakes' => [], 'model' => ['task' => '', 'parts' => []], 'prompts' => []];
        $at = '';
        $part = '';
        foreach (explode("\n", str_replace("\r\n", "\n", $text)) as $line) {
            if (preg_match('/^## (\w+)(?:: (.+))?$/', $line, $m)) {
                $at = $m[1];
                if ($at === 'part') {
                    [$key, $label, $flags] = array_map('trim', explode('|', $m[2])) + [2 => ''];
                    $part = $key;
                    $g['parts'][$key] = ['key' => $key, 'label' => $label, 'help' => '', 'starts' => [], 'body' => str_contains($flags, 'body'), 'long' => str_contains($flags, 'long')];
                } elseif ($at === 'model') {
                    $g['model']['task'] = $m[2];
                }
            } elseif ($at === 'model') {
                if (preg_match('/^@(\w+)$/', $line, $m)) {
                    $part = $m[1];
                    $g['model']['parts'][$part] = ['text' => '', 'why' => ''];
                } elseif (str_starts_with($line, '>> ')) {
                    $g['model']['parts'][$part]['why'] = substr($line, 3);
                } elseif (isset($g['model']['parts'][$part])) {
                    $g['model']['parts'][$part]['text'] .= $line . "\n";
                }
            } elseif (str_starts_with($line, '- ') && isset($g[$at])) {
                $g[$at][] = substr($line, 2);
            } elseif (preg_match('/^(\w+): (.+)$/', $line, $m)) {
                [, $k, $v] = $m;
                if ($at === 'part') {
                    $g['parts'][$part][$k] = $k === 'starts' ? explode(' / ', $v) : $v;
                } elseif ($k === 'words') {
                    [$g['min'], $g['max']] = array_map('intval', explode('-', $v));
                } elseif ($k === 'checks') {
                    $g['checks'] = explode(', ', $v);
                } else {
                    $g[$k] = $k === 'ready' ? $v === 'yes' : $v;
                }
            }
        }
        foreach ($g['model']['parts'] as &$p) {
            $p['text'] = trim($p['text']);
        }

        return $g;
    }
}
