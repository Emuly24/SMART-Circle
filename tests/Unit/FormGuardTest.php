<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Security\RateLimiter;
use SmartCircle\Application\Security\Turnstile;

final class FormGuardTest extends TestCase
{
    public function testBucketAllowsABurstThenRefills(): void
    {
        [$tokens, $now] = [3.0, 1000.0];
        for ($i = 0; $i < 3; $i++) {
            [$ok, $tokens] = RateLimiter::take($tokens, $now, $now, 3, 60, 1);
            self::assertTrue($ok);
        }
        self::assertFalse(RateLimiter::take($tokens, $now, $now, 3, 60, 1)[0], 'empty');
        self::assertFalse(RateLimiter::take($tokens, $now, $now + 19, 3, 60, 1)[0], 'not yet');
        self::assertTrue(RateLimiter::take($tokens, $now, $now + 20, 3, 60, 1)[0], 'one is back after a third of the time');
        self::assertSame(2.0, RateLimiter::take(0.0, $now, $now + 9999, 3, 60, 1)[1], 'never more than full');
        self::assertFalse(RateLimiter::take(1.0, $now, $now - 500, 3, 60, 2)[0], 'a clock that jumps back gives nothing');
    }

    /** @param list<string> $log */
    private function turnstile(?string $answer, array &$log = [], bool $on = true, string $secret = 's'): Turnstile
    {
        return new Turnstile($on, 'site', $secret, static function (string $m) use (&$log): void {
            $log[] = $m;
        }, static fn (string $url, array $f): ?string => $answer);
    }

    public function testTurnstileDecides(): void
    {
        self::assertTrue($this->turnstile('{"success":true}')->passes('t'));
        self::assertFalse($this->turnstile('{"success":false,"error-codes":["invalid-input-response"]}')->passes('t'));
        self::assertFalse($this->turnstile('{"success":true}')->passes(''), 'the check was not completed');
    }

    public function testAnOutageOrWrongKeyNeverLocksStudentsOut(): void
    {
        foreach ([null, '<html>', '{"success":false,"error-codes":["invalid-input-secret"]}'] as $answer) {
            $log = [];
            self::assertTrue($this->turnstile($answer, $log)->passes('t'));
            self::assertCount(1, $log, 'and the admin can see it in the log');
        }
    }

    public function testOffWithoutFlagOrKeys(): void
    {
        $log = [];
        self::assertFalse($this->turnstile(null, $log, false)->active());
        self::assertFalse($this->turnstile(null, $log, true, '')->active());
        self::assertTrue($this->turnstile(null, $log, false)->passes(''));
    }
}
