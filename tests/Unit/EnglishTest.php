<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Data\EnglishCorpus;
use SmartCircle\Presentation\View\NoteMarkup;
use SmartCircle\Presentation\View\WordText;
use SmartCircle\Support\EnglishTopics;

final class EnglishTest extends TestCase
{
    private static function corpus(): EnglishCorpus
    {
        return new EnglishCorpus(dirname(__DIR__, 2) . '/database/english');
    }

    /** Every list is whole: numbered 1, 2, 3 ..., in its groups, with a meaning, and its sets and held entries exist. */
    public function testEveryListIsWhole(): void
    {
        $c = self::corpus();
        $total = 0;
        foreach (array_keys(EnglishTopics::ALL) as $topic) {
            $index = $c->index($topic);
            $at = 0;
            $wrong = [];
            for ($n = 1; $n <= $c->chunks($topic); $n++) {
                foreach ($c->chunk($topic, $n) as $e) {
                    $g = $index['groups'][$e['g']] ?? null;
                    if ($e['i'] !== ++$at || $e['t'] === '' || $e['m'] === '' || $g === null || $at < $g['from'] || $at >= $g['from'] + $g['count'] || substr_count((string) ($e['x'] ?? ''), '**') % 2 !== 0
                        || (isset($e['o']) && ($e['o'] === [] || count(array_unique($e['o'])) !== count($e['o'])))) {
                        $wrong[] = $e['i'] . ' ' . $e['t'];
                    }
                }
            }
            self::assertSame([], $wrong, $topic);
            self::assertSame($index['count'], $at, $topic);
            foreach ([...array_merge([], ...array_column($index['sets'], 'ids')), ...$index['held']] as $id) {
                self::assertTrue($id >= 1 && $id <= $at, "$topic: $id");
            }
            $total += $at;
        }
        self::assertGreaterThan(32000, $total);
    }

    public function testEveryGuideHasItsSixParts(): void
    {
        foreach (array_keys(EnglishTopics::ALL) as $topic) {
            $guide = self::corpus()->guide($topic);
            preg_match_all('/^## (\d)\. /m', $guide, $m);
            self::assertSame(['1', '2', '3', '4', '5', '6'], $m[1], $topic);
            self::assertStringNotContainsString('|--', NoteMarkup::render($guide), "$topic: every table is a table");
            self::assertSame(1, preg_match('/<table/', NoteMarkup::render($guide)));
        }
    }

    public function testEntriesComeInTheOrderAskedFor(): void
    {
        self::assertSame([205, 3, 101], array_keys(self::corpus()->entries('idioms', [205, 3, 101, 99999])));
        self::assertSame([], self::corpus()->chunk('../seeds', 1));
    }

    public function testShortTextsAreEscaped(): void
    {
        self::assertSame('&lt;b&gt; <strong>give up</strong> **', WordText::html('<b> **give up** **'));
    }
}
