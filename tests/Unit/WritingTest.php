<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Writing\WritingService;
use SmartCircle\Data\WritingGuides;
use SmartCircle\Presentation\View\PieceText;

final class WritingTest extends TestCase
{
    public function testEveryKindIsWhole(): void
    {
        $all = (new WritingGuides(dirname(__DIR__, 2) . '/database/writing'))->all();
        self::assertSame(WritingGuides::KINDS, array_keys($all));
        foreach ($all as $kind => $g) {
            self::assertSame(array_keys($g['parts']), array_keys($g['model']['parts']), "$kind: the example has every part");
            self::assertGreaterThanOrEqual(3, count($g['prompts']), $kind);
            self::assertGreaterThanOrEqual(3, count($g['tone']), $kind);
            self::assertGreaterThanOrEqual(3, count($g['mistakes']), $kind);
            self::assertTrue($g['min'] > 0 && $g['max'] > $g['min'], $kind);
            foreach ($g['parts'] as $k => $p) {
                self::assertTrue($p['help'] !== '' && $p['starts'] !== [] && $g['model']['parts'][$k]['text'] !== '' && $g['model']['parts'][$k]['why'] !== '', "$kind: $k");
            }
        }
        self::assertNull((new WritingGuides('/nowhere'))->find('../secrets'));
    }

    public function testMarksNeedAnAnswerToEachQuestionAndANextStep(): void
    {
        $all = array_fill_keys(array_keys(WritingService::CRITERIA), 'got_it');
        $ok = WritingService::checkMarks(['marks' => $all, 'did_well' => ' Good. ', 'part_notes' => ['opening' => 'Yes', 'strange' => 'x', 'middle' => ' ']], ['opening', 'middle']);
        self::assertSame([], $ok['errors']);
        self::assertSame('Good.', $ok['clean']['did_well']);
        self::assertSame(['opening' => 'Yes'], $ok['clean']['part_notes']);
        self::assertSame(['order', 'did_well', 'next_step'], array_keys(WritingService::checkMarks(['marks' => ['order' => 'bad', 'ideas' => 'partly'] + $all], [])['errors']));
    }

    public function testAskingForAnotherLook(): void
    {
        $p = ['marks' => ['ideas' => 'partly'], 'marked_at' => '2026-05-01 10:00:00', 'rechecks' => []];
        $at = (int) strtotime('2026-05-01 10:00:00');
        self::assertTrue(WritingService::mayAskRecheck($p, $at + 6 * 86400));
        self::assertFalse(WritingService::mayAskRecheck($p, $at + 8 * 86400));
        self::assertFalse(WritingService::mayAskRecheck(['rechecks' => [['status' => 'open']]] + $p, $at));
        self::assertFalse(WritingService::mayAskRecheck(['marks' => ['ideas' => 'got_it']] + $p, $at));
        self::assertFalse(WritingService::mayAskRecheck(['marks' => [], 'marked_at' => null] + $p, $at));
    }

    public function testWordsAndPaper(): void
    {
        self::assertSame(6, WritingService::words(['a' => "It's 2.5 km,", 'b' => 'well-made – and new']));
        self::assertSame('<div class="sheet__part sheet__part--close"><p>Yours,<br>' . "\n" . '&lt;b&gt;</p></div>', PieceText::html("Yours,\n<b>", 'close'));
    }
}
