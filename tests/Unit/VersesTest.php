<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Support\Verses;

final class VersesTest extends TestCase
{
    private static function words(array $verses): string
    {
        return implode(' ', array_map(static fn (array $v): string => $v['refrain'] . implode('', array_column($v['parts'], 'text')), $verses));
    }

    public function testARepeatedOpeningBecomesTheRefrain(): void
    {
        $v = Verses::of("Teach me, not by rote. Teach me by *example*. Rest is fine.\n Teach me by asking. Teach me well!");
        self::assertSame(['Teach me', 'Teach me', '', 'Teach me', 'Teach me'], array_column($v, 'refrain'));
        self::assertSame([['text' => ' by ', 'strong' => false], ['text' => 'example', 'strong' => true], ['text' => '.', 'strong' => false]], $v[1]['parts']);
        self::assertSame('Teach me, not by rote. Teach me by example. Rest is fine. Teach me by asking. Teach me well!', self::words($v));
    }

    public function testOtherTextsStayAsTheyAre(): void
    {
        self::assertSame([], Verses::of("  \n"));
        self::assertSame('One short line', self::words(Verses::of('One short line')));
        self::assertSame('2 * 3 = 6.', self::words(Verses::of('2 * 3 = 6.')), 'a single star is a star');
    }

    public function testThePassageOnThePhilosophyPageKeepsEveryWord(): void
    {
        $sql = (string) file_get_contents(dirname(__DIR__, 2) . '/database/migrations/0036_philosophy_passage.sql');
        self::assertSame(1, preg_match("/SET value = '((?:[^']|'')+)'/", $sql, $m));
        $text = str_replace("''", "'", $m[1]);
        $v = Verses::of($text);
        self::assertSame(str_replace('*', '', $text), self::words($v));
        self::assertCount(21, $v);
        self::assertSame(17, count(array_filter(array_column($v, 'refrain'))));
        self::assertSame(['Educate me'], array_values(array_unique(array_filter(array_column($v, 'refrain')))));
    }
}
