<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Alumni\AlumniBridgeService;

final class AlumniBridgeTest extends TestCase
{
    public function testOnlySettledAndUnmutedAlumniAdvise(): void
    {
        $settled = ['stage' => 'settled', 'settled_in_at' => '2026-03-01', 'muted_at' => null];
        self::assertTrue(AlumniBridgeService::mayAdvise($settled));
        self::assertFalse(AlumniBridgeService::mayAdvise(null));
        self::assertFalse(AlumniBridgeService::mayAdvise(['muted_at' => '2026-04-01 10:00:00'] + $settled));
        self::assertFalse(AlumniBridgeService::mayAdvise(['settled_in_at' => null] + $settled));
        foreach (array_diff(array_keys(AlumniBridgeService::STAGES), ['settled']) as $stage) {
            self::assertFalse(AlumniBridgeService::mayAdvise(['stage' => $stage] + $settled), $stage);
        }
    }

    public function testGuidesTakeOnlyHttpsLinks(): void
    {
        $in = ['topic' => 'loans', 'title' => 'A clear title', 'body' => str_repeat('Read the notice first. ', 4)];
        self::assertSame([], AlumniBridgeService::checkGuide($in)['errors']);
        self::assertNull(AlumniBridgeService::checkGuide($in)['clean']['link']);
        self::assertSame([], AlumniBridgeService::checkGuide($in + ['link' => 'https://www.example.org/apply?year=1'])['errors']);
        foreach (['javascript:alert(1)', 'http://example.org', 'https://example.org/"onclick', 'https://', '//example.org'] as $bad) {
            self::assertArrayHasKey('link', AlumniBridgeService::checkGuide($in + ['link' => $bad])['errors'], $bad);
        }
        self::assertSame(['topic', 'title', 'body'], array_keys(AlumniBridgeService::checkGuide(['topic' => 'x', 'title' => 'a', 'body' => 'b'])['errors']));
    }

    /** The guides that come with the site are drafts without years, fees or unchecked links. */
    public function testSeededGuidesAreDraftsWithoutFigures(): void
    {
        $sql = (string) file_get_contents(dirname(__DIR__, 2) . '/database/migrations/0044_alumni_bridge.sql');
        $seed = substr($sql, (int) strpos($sql, 'INSERT INTO alumni_guidance_posts'));
        self::assertSame(5, substr_count($seed, "'draft')"));
        self::assertDoesNotMatchRegularExpression('/20\d\d|MK ?\d|https?:|published/i', $seed);
    }
}
