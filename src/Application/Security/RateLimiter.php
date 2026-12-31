<?php

declare(strict_types=1);

namespace SmartCircle\Application\Security;

use PDOException;
use SmartCircle\Data\Repositories\RateLimitRepository;

/** Limits how often one address may do something: a full bucket allows a burst, then it refills steadily. */
final class RateLimiter
{
    public function __construct(private readonly RateLimitRepository $repo)
    {
    }

    /** @return bool may it go on? Always yes when the table is missing (new code before "Update database"). */
    public function allow(string $what, string $who, int $capacity, int $perSeconds, int $cost = 1, ?float $now = null): bool
    {
        $now ??= microtime(true);
        try {
            if (random_int(1, 200) === 1) {
                $this->repo->clean($now - 2 * 86400);
            }

            return $this->repo->update(
                hash('sha256', $what . '|' . $who),
                (float) $capacity,
                $now,
                static fn (float $tokens, float $last): array => self::take($tokens, $last, $now, $capacity, $perSeconds, $cost)
            );
        } catch (PDOException) {
            return true;
        }
    }

    /** Pure. @return array{0: bool, 1: float} allowed, and the tokens left */
    public static function take(float $tokens, float $last, float $now, int $capacity, int $perSeconds, int $cost): array
    {
        $available = min((float) $capacity, $tokens + max(0.0, $now - $last) * $capacity / $perSeconds);

        return $available >= $cost ? [true, $available - $cost] : [false, $available];
    }
}
