<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Story\Cast;
use SmartCircle\Application\Story\Play;

final class PlayTest extends TestCase
{
    public function testEveryLineIsSaidBySomebodyWeKnow(): void
    {
        $said = [];
        foreach (Play::SCENES as $key => $scene) {
            self::assertNotSame([], $scene['lines'], $key);
            foreach ($scene['lines'] as $line) {
                self::assertTrue($line[0] === null || isset(Play::PEOPLE[$line[0]]), $key);
                self::assertNotSame('', trim($line[1]), $key);
                $said[$line[0] ?? ''] = true;
            }
        }
        self::assertCount(14, Play::SCENES);
        self::assertArrayHasKey('', $said, 'The storyteller speaks too.');
    }

    public function testEveryoneHasALook(): void
    {
        foreach (array_keys(Play::PEOPLE) as $key) {
            self::assertTrue($key === 'limbani' || isset(Cast::PEOPLE[$key]), $key);
        }
    }

    public function testApplicantsAreNotToldAboutSeats(): void
    {
        $words = strtolower((string) json_encode(Play::SCENES));
        self::assertDoesNotMatchRegularExpression('/\b(24|six|three girls|three boys) (seats|places|students)\b|\bseats\b/', $words);
        self::assertStringNotContainsString('live lesson', $words);
    }
}
