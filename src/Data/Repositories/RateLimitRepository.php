<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

final class RateLimitRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Reads a bucket, lets the rule decide, and saves the result, with the row locked so that requests
     * sent at the same moment cannot share a token.
     * @param callable(float, float): array{0: bool, 1: float} $rule (tokens, last updated) => [allowed, tokens left]
     */
    public function update(string $bucket, float $full, float $now, callable $rule): bool
    {
        return $this->db->transaction(function (Database $db) use ($bucket, $full, $now, $rule): bool {
            $db->run('INSERT IGNORE INTO rate_limits (bucket, tokens, updated_at) VALUES (?, ?, ?)', [$bucket, $full, $now]);
            $row = $db->one('SELECT tokens, updated_at FROM rate_limits WHERE bucket = ? FOR UPDATE', [$bucket]);
            [$allowed, $left] = $rule((float) ($row['tokens'] ?? $full), (float) ($row['updated_at'] ?? $now));
            $db->run('UPDATE rate_limits SET tokens = ?, updated_at = ? WHERE bucket = ?', [$left, $now, $bucket]);

            return $allowed;
        });
    }

    public function clean(float $olderThan): void
    {
        $this->db->run('DELETE FROM rate_limits WHERE updated_at < ? LIMIT 500', [$olderThan]);
    }
}
