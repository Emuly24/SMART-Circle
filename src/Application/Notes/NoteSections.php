<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

/**
 * The sections of written notes: each text with the pictures that follow it. One section is one board page and
 * one slide, so a picture stays with the words that explain it. Checkpoint exercises are not part of a section.
 */
final class NoteSections
{
    private const TITLE = 80;

    /**
     * @param list<array<string, mixed>> $blocks blocks of one note, in order
     * @return list<array{title: string, search: string, blocks: list<array<string, mixed>>}>
     */
    public static function of(array $blocks): array
    {
        $groups = [];
        foreach ($blocks as $b) {
            if ($b['type'] === 'text' && trim((string) $b['body']) !== '') {
                // Pictures that come before any text open the first section.
                $only = count($groups) === 1 && !self::hasText($groups[0]);
                $only ? $groups[0][] = $b : $groups[] = [$b];
            } elseif ($b['type'] === 'image') {
                $groups === [] ? $groups[] = [$b] : $groups[count($groups) - 1][] = $b;
            }
        }

        return array_map(static fn (array $g, int $i): array => [
            'title' => self::title($g, $i + 1),
            'search' => self::plain(implode("\n", array_map(static fn (array $b): string => (string) ($b['body'] ?? ''), $g))),
            'blocks' => $g,
        ], $groups, array_keys($groups));
    }

    /** @param list<array<string, mixed>> $group */
    private static function hasText(array $group): bool
    {
        return in_array('text', array_column($group, 'type'), true);
    }

    /** The first heading, else the first words. @param list<array<string, mixed>> $group */
    private static function title(array $group, int $number): string
    {
        foreach ($group as $b) {
            if ($b['type'] !== 'text') {
                continue;
            }
            $heading = NoteParser::headings((string) $b['body'], 'x')[0]['text'] ?? '';
            $title = self::plain($heading !== '' ? $heading : (string) $b['body']);
            if ($title !== '') {
                return mb_strlen($title) > self::TITLE ? rtrim(mb_substr($title, 0, self::TITLE - 1)) . '…' : $title;
            }
        }
        $caption = self::plain((string) ($group[0]['body'] ?? ''));

        return $caption !== '' ? mb_substr($caption, 0, self::TITLE) : 'Part ' . $number;
    }

    /** Words only, for lists and for searching. */
    public static function plain(string $text): string
    {
        $text = (string) preg_replace(['/\[table:[^\]]*\]/i', '/\[([^\]]+)\]\([^)]*\)/', '/^\s*[|:\-\s]{3,}$/m', '/^\s*(?:#{1,6}|>|=|[-*]|\d+[.)])\s+/m', '/\*\*|[\^_]\{?(?=[\w+-])/', '/\*(?=\S)|[{}|]/'], [' ', '$1', ' ', '', '', ' '], $text);

        return trim((string) preg_replace('/\s+/u', ' ', \SmartCircle\Support\Symbols::replace($text)));
    }
}
