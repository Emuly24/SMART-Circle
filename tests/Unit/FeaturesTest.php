<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Support\Config;
use SmartCircle\Support\Features;

final class FeaturesTest extends TestCase
{
    private const FLAG = ['default' => false, 'what' => 'w', 'needs' => 'n', 'fallback' => 'f'];

    public function testDefaultsAndOverrides(): void
    {
        $f = new Features(['a' => self::FLAG, 'b' => ['default' => true] + self::FLAG], ['a' => 'true', 'b' => false, 'typo' => true]);
        self::assertTrue($f->on('a'));
        self::assertFalse($f->on('b'));
        self::assertSame(['typo'], $f->unknown());
        self::assertFalse((new Features(['a' => self::FLAG]))->on('a'));
    }

    public function testUnknownFlagFails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Features([]))->on('nope');
    }

    public function testEveryFlagIsDocumented(): void
    {
        $root = dirname(__DIR__, 2);
        $docs = (string) file_get_contents($root . '/docs/upgrades.md');
        foreach (Features::load($root . '/config/features.php', new Config([]))->all() as $name => $f) {
            self::assertStringContainsString('## `' . $name . '`', $docs, "docs/upgrades.md must explain $name");
            foreach (['what', 'needs', 'fallback'] as $k) {
                self::assertNotSame('', $f[$k]);
            }
        }
    }
}
