<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * Where a link in notes may go: [words](target). The target is stored as its type and id ("note:12", "lesson:3",
 * "topic:7", "table:indicators") or as a full web address. Anything else, such as javascript:, is not a link.
 */
final class NoteLink
{
    private const TYPES = ['note', 'lesson', 'topic'];

    /** @return array{href: string, external: bool}|null */
    public static function resolve(string $target): ?array
    {
        if (preg_match('/^(note|lesson|topic):([1-9]\d{0,9})$/', $target, $m) === 1) {
            return ['href' => '/go/' . $m[1] . '/' . $m[2], 'external' => false];
        }
        if (preg_match('/^table:([A-Za-z0-9]+)$/', $target, $m) === 1) {
            return ReferenceTables::get($m[1]) !== null ? ['href' => '#table-' . $m[1], 'external' => false] : null;
        }
        if (preg_match('#^https?://[^\s<>"\'\\\\\x00-\x1f]+$#i', $target) !== 1 || parse_url($target, PHP_URL_HOST) === null || parse_url($target, PHP_URL_HOST) === false) {
            return null;
        }

        return ['href' => $target, 'external' => true];
    }

    /** Is this a type that /go/{type}/{id} can open? */
    public static function isType(string $type): bool
    {
        return in_array($type, self::TYPES, true);
    }

    /** The standard tables that texts link to (shown at the end of the page). @param list<string> $texts @return list<string> */
    public static function tables(array $texts): array
    {
        preg_match_all('/\]\(table:([A-Za-z0-9]+)\)/', implode("\n", $texts), $m);

        return array_values(array_filter(array_unique($m[1]), static fn (string $k): bool => ReferenceTables::get($k) !== null));
    }
}
