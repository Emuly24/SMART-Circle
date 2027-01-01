<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Actions\TutorActionNotifier;
use SmartCircle\Application\Mail\MailService;

final class TutorActionTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function item(string $type, string $at, string $title = 'New application: Alice (SC-1)', bool $urgent = false): array
    {
        return ['id' => 1, 'type' => $type, 'raised_at' => $at, 'title' => $title, 'urgent' => $urgent];
    }

    public function testUrgentGoesAtOnceTheRestWaitsTenMinutes(): void
    {
        $now = (int) strtotime('2026-03-01 10:00:00');
        self::assertSame('', TutorActionNotifier::due([], ['report'], $now));
        self::assertSame('', TutorActionNotifier::due([self::item('application', '2026-03-01 09:51:00')], ['report'], $now));
        self::assertSame('batch', TutorActionNotifier::due([self::item('application', '2026-03-01 09:51:00'), self::item('recheck', '2026-03-01 09:50:00')], ['report'], $now));
        self::assertSame('urgent', TutorActionNotifier::due([self::item('application', '2026-03-01 09:59:00'), self::item('report', '2026-03-01 10:00:00')], ['report'], $now));
    }

    public function testTheEmailCountsLinksAndSaysWhy(): void
    {
        $one = TutorActionNotifier::compose([self::item('application', '2026-03-01 09:50:00')], 'https://x.example', static fn (): string => 'https://x.example/go/action?k=abc');
        self::assertSame('New application: Alice (SC-1)', $one['subject']);
        self::assertStringContainsString('One thing is waiting', $one['text']);
        self::assertStringContainsString('Why you got this', $one['text']);
        $items = array_fill(0, 15, self::item('report', '2026-03-01 09:50:00', 'Something was reported', true));
        $n = 0;
        $many = TutorActionNotifier::compose($items, 'https://x.example', static function () use (&$n): string {
            return 'https://x.example/go/action?k=' . ++$n;
        });
        self::assertStringStartsWith('15 waiting: ', $many['subject']);
        self::assertStringContainsString('and 3 more', $many['text']);
        self::assertCount(12, $many['buttons']);
        $html = MailService::html($many['subject'], $many['text'], $many['buttons']);
        self::assertStringContainsString('href="https://x.example/go/action?k=12"', $html);
        self::assertSame(12, substr_count($html, '>Open it</a>'));
    }

    public function testTheTimersSignature(): void
    {
        $key = str_repeat('k', 32);
        $sign = static fn (int $t): string => hash_hmac('sha256', 'actions|' . $t, $key);
        self::assertTrue(TutorActionNotifier::signedCall($key, '1000', $sign(1000), 1200));
        self::assertFalse(TutorActionNotifier::signedCall($key, '1000', $sign(1000), 1301), 'too old');
        self::assertFalse(TutorActionNotifier::signedCall($key, '1001', $sign(1000), 1200), 'another time');
        self::assertFalse(TutorActionNotifier::signedCall('', '1000', hash_hmac('sha256', 'actions|1000', ''), 1000), 'no key set');
    }
}
