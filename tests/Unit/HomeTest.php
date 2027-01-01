<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Home\ExploreService;
use SmartCircle\Application\Home\Greetings;

final class HomeTest extends TestCase
{
    public function testEveryPoolCanAvoidTheLastFive(): void
    {
        foreach ([Greetings::HELLO, Greetings::LINES, ['school' => Greetings::SCHOOL_MORNING]] as $pools) {
            foreach ($pools as $key => $pool) {
                foreach (['en', 'ny'] as $lang) {
                    self::assertGreaterThanOrEqual(6, count($pool[$lang]), "$key $lang");
                    self::assertSame($pool[$lang], array_values(array_unique($pool[$lang])), "$key $lang repeats itself");
                }
            }
        }
        foreach (Greetings::HELLO as $part => $langs) {
            foreach ([...$langs['en'], ...$langs['ny']] as $h) {
                self::assertStringContainsString('{name}', $h, $part);
            }
        }
    }

    public function testNoneOfTheLastFiveComesBack(): void
    {
        foreach (['en', 'ny', 'mixed'] as $language) {
            $recent = [];
            for ($i = 0; $i < 60; $i++) {
                $id = Greetings::pick(Greetings::LINES['tutor'], 'tutor', $language, $recent, static fn (int $n): int => $i % $n);
                self::assertNotContains($id, $recent);
                self::assertNotSame('', Greetings::words($id)['text']);
                if ($language !== 'mixed') {
                    self::assertSame($language, Greetings::words($id)['lang']);
                }
                $recent = array_slice([$id, ...$recent], 0, 5);
            }
        }
        self::assertSame('', Greetings::words('gone.en.99')['text']);
    }

    public function testPartsOfTheDay(): void
    {
        self::assertSame(['night', 'morning', 'morning', 'afternoon', 'afternoon', 'evening', 'night'], array_map(Greetings::part(...), [4, 5, 11, 12, 16, 17, 21]));
    }

    public function testExploreStaysAwayFromQuietPages(): void
    {
        foreach (['/login', '/apply', '/apply/quiz', '/welcome/password', '/assessments/12', '/studio/lab', '/support', '/studio/notes/4/edit', '/g/abc', '/messages/4'] as $p) {
            self::assertTrue(ExploreService::quiet($p), $p);
        }
        foreach (['/', '/library', '/library/biology', '/lessons/4', '/assessments', '/assessments/12/result', '/dashboard', '/english', '/studio/notes'] as $p) {
            self::assertFalse(ExploreService::quiet($p), $p);
        }
    }

    public function testTheTutorsOwnLinks(): void
    {
        $ok = ExploreService::parse("/library | /english/writing | Write about it | One short speech.\n\n/library | /quick5 | Quick 5 | Five questions.");
        self::assertNull($ok['error']);
        self::assertSame(['/english/writing', '/quick5'], array_keys($ok['map']['/library']));
        foreach (['/library | //evil.example | x | y', '/library | javascript:alert(1) | x | y', '/library | https://x.example | x | y', '/library | /a', 'x'] as $bad) {
            self::assertNotNull(ExploreService::parse($bad)['error'], $bad);
        }
    }
}
