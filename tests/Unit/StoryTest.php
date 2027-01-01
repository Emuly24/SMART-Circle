<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Story\Cast;
use SmartCircle\Application\Story\Coverage;
use SmartCircle\Application\Story\Scenes;
use SmartCircle\Presentation\Story\Figures;
use SmartCircle\Presentation\Story\Stage;

final class StoryTest extends TestCase
{
    public function testNothingIsMissing(): void
    {
        self::assertSame([], Scenes::missing());
        foreach (Scenes::ALL as $key => $s) {
            self::assertSame([], array_diff($s['covers'], array_keys(Coverage::MUST_SHOW)), $key);
            self::assertArrayHasKey($s['chapter'], Scenes::CHAPTERS);
        }
        foreach (Scenes::byChapter() as $chapter => $scenes) {
            self::assertNotSame([], $scenes, $chapter);
        }
        self::assertSame([], array_diff(array_keys(Cast::PEOPLE), ...array_map(static fn (array $s): array => array_column($s['people'], 0), array_values(Scenes::ALL))), 'everyone appears');
    }

    public function testEveryCardIsHandedOnAndTheStoryIsACircle(): void
    {
        $out = array_column(Scenes::ALL, 'out');
        $in = [...array_column(Scenes::ALL, 'in'), ...array_column(Scenes::ALL, 'also')];
        self::assertSame([], array_diff($in, $out), 'taken, but handed on by nobody');
        self::assertSame([], array_diff($out, $in), 'handed on, but taken by nobody');
        self::assertSame([], array_diff(array_keys(Scenes::CARDS), $out), 'a card nobody uses');
        self::assertSame(end($out), array_values(Scenes::ALL)[0]['in'], 'the last scene leads to the first');
    }

    public function testAlumniAreHelpedBeforeTheyHelp(): void
    {
        $order = array_keys(Scenes::ALL);
        self::assertLessThan(array_search('guide', $order, true), array_search('helped', $order, true));
        self::assertLessThan(array_search('guide', $order, true), array_search('settled', $order, true));
    }

    public function testTextsInBothLanguages(): void
    {
        foreach (Scenes::ALL as $key => $s) {
            foreach (['en', 'ny'] as $lang) {
                self::assertCount(2, array_filter($s[$lang]), "$key $lang");
            }
        }
        foreach ([...Scenes::OPENING, ...Scenes::REEL] as $key) {
            self::assertCount(2, array_filter(Scenes::ALL[$key]['short'] ?? []), "$key needs a short line");
        }
    }

    public function testThePicturesAreWellFormedAndHoldNoColourValues(): void
    {
        foreach (Scenes::ALL as $key => $s) {
            $svg = Stage::draw($s, 'a "label" & more');
            self::assertNotFalse(simplexml_load_string($svg), $key);
            self::assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,6}\b|style=/i', $svg, $key);
            self::assertStringNotContainsString('class="fig fig--', Stage::draw($s, '', false), 'without characters');
        }
        $css = file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/app.css') . file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/story.css');
        $all = implode('', array_map(static fn (array $s): string => Stage::draw($s, ''), Scenes::ALL));
        foreach (array_keys(Cast::POSES) as $pose) {
            foreach (array_keys(Cast::MOODS) as $mood) {
                $all .= Figures::picture('alice', $pose, $mood);
            }
        }
        preg_match_all('/class="([^"]+)"/', $all, $m);
        $unknown = array_filter(array_unique(explode(' ', implode(' ', $m[1]))), static fn (string $c): bool => preg_match('/^(st|sub|fig)-(?!-)/', $c) === 1 && !str_contains($css, '.' . $c));
        self::assertSame([], array_values(array_diff($unknown, ['fig-arm', 'fig-head', 'fig-arm--rest', 'fig-arm--phone', 'fig-arm--book', 'fig-arm--point', 'fig-arm--think', 'fig-arm--cheer', 'st-pointer', 'st-pass'])));
    }

    public function testThePagesInBrandAreUpToDate(): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__, 2) . '/tools/build-characters.php') . ' --check 2>&1', $out, $code);
        self::assertSame(0, $code, implode("\n", $out));
    }
}
