<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

use SmartCircle\Presentation\Http\Request;

/** Lists in pages. The cursor is the last id of a page, so nothing is skipped or shown twice when something is added meanwhile. */
final class Page
{
    public static function limit(Request $request): int
    {
        $n = $request->query('limit');

        return ctype_digit($n) ? max(1, min(200, (int) $n)) : 50;
    }

    public static function after(Request $request): ?int
    {
        $c = $request->query('cursor');
        if ($c === '') {
            return null;
        }
        $id = base64_decode(strtr($c, '-_', '+/'), true);
        if ($id === false || preg_match('/^id:\d{1,18}$/', $id) !== 1) {
            throw new ApiException(400, 'bad_cursor', 'Use the next_cursor of the page before.', 'cursor');
        }

        return (int) substr($id, 3);
    }

    public static function cursor(int $id): string
    {
        return rtrim(strtr(base64_encode('id:' . $id), '+/', '-_'), '=');
    }

    /** One page of a list that is complete in memory, by id. @param list<array<string, mixed>> $items @return array{data: list<array<string, mixed>>, next_cursor: ?string} */
    public static function of(array $items, Request $request): array
    {
        $after = self::after($request);
        usort($items, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);
        $rest = $after === null ? $items : array_values(array_filter($items, static fn (array $i): bool => $i['id'] > $after));

        return self::cut($rest, self::limit($request));
    }

    /** @param list<array<string, mixed>> $rows one more than the page, when there is more @return array{data: list<array<string, mixed>>, next_cursor: ?string} */
    public static function cut(array $rows, int $limit): array
    {
        $data = array_slice($rows, 0, $limit);

        return ['data' => $data, 'next_cursor' => count($rows) > $limit ? self::cursor((int) $data[$limit - 1]['id']) : null];
    }
}
