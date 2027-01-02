<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Writing in red is always bold: on every page and in every picture of the notes. */
final class RedWritingTest extends TestCase
{
    public function testRedWritingIsBoldInEveryStylesheet(): void
    {
        $found = 0;
        foreach (glob(__DIR__ . '/../../public/assets/css/*.css') ?: [] as $file) {
            preg_match_all('/([^{}]+)\{([^{}]*)\}/', (string) file_get_contents($file), $rules, PREG_SET_ORDER);
            foreach ($rules as [, $selector, $body]) {
                if (preg_match('/(?<![-\w])color:\s*(var\(--(st-)?red(-dark)?\)|#B42318|#8F1C13)/i', $body) === 1) {
                    $found++;
                    self::assertMatchesRegularExpression('/font(-weight)?:\s*(700|800|900|bold)/', $body, basename($file) . ': ' . trim($selector));
                }
            }
        }
        self::assertGreaterThan(5, $found);
    }

    public function testTheDrawingKitMakesRedWordsBold(): void
    {
        self::assertStringContainsString('o.b || o.c === C.red', (string) file_get_contents(__DIR__ . '/../../tools/note-pictures/kit.mjs'));
    }
}
