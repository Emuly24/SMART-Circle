<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Community\DiscussionService;
use SmartCircle\Application\Lessons\LessonTimeline as T;

final class LessonTimelineTest extends TestCase
{
    public function testChaptersFromAFileAreChecked(): void
    {
        self::assertSame([], T::chapters('x', 1000));
        self::assertSame(
            [['t' => 0, 'title' => 'Speed', 'note' => 3, 'block' => 7], ['t' => 900, 'title' => 'B c', 'note' => null, 'block' => null]],
            T::chapters([['t' => 900.4, 'title' => " B\n\tc ", 'note' => '3', 'block' => -1], ['t' => -5, 'title' => 'Speed', 'note' => 3, 'block' => 7], ['t' => 2000, 'title' => 'Late'], ['t' => 5], 'x'], 1000)
        );
    }

    public function testTypedChaptersKeepTheirNotes(): void
    {
        $before = [['t' => 0, 'title' => 'Speed', 'note' => 3, 'block' => 7], ['t' => 200450, 'title' => 'Velocity', 'note' => 3, 'block' => 8]];
        self::assertSame("0:00 Speed\n3:20 Velocity", T::chaptersText($before));
        $r = T::parseChapters("0:00 What speed is\n\n[3:20] Velocity\n1:00:05 – The end", 4000000, $before);
        self::assertSame('', $r['error']);
        self::assertSame([[0, 'What speed is', 7], [200450, 'Velocity', 8], [3605000, 'The end', null]], array_map(static fn (array $c): array => [$c['t'], $c['title'], $c['block']], $r['chapters']));
        self::assertStringContainsString('Line 2', T::parseChapters("0:00 A\nno time", 0)['error']);
        self::assertStringContainsString('after the lesson has ended (1:00)', T::parseChapters('2:00 A', 60000)['error']);
    }

    public function testCaptions(): void
    {
        $srt = "\xEF\xBB\xBF1\r\n00:00:01,000 --> 00:00:03,500\r\n<i>Muli bwanji</i>\r\nHello\r\n\r\n2\r\n01:00:00,000 --> 01:00:02,000\r\nEnd\r\n";
        $r = T::parseCaptions($srt);
        self::assertSame(['t' => 1000, 'end' => 3500, 'text' => "Muli bwanji\nHello"], $r['cues'][0]);
        self::assertSame(3600000, $r['cues'][1]['t']);
        self::assertSame($r, T::parseCaptions(T::captionsText($r['cues'])), 'they can be edited and saved again unchanged');
        self::assertSame([[0, 4000], [4000, 9000]], array_map(static fn (array $c): array => [$c['t'], $c['end']], T::parseCaptions("0:00 One\n0:04 Two")['cues']));
        self::assertSame(['cues' => [], 'error' => ''], T::parseCaptions(' '));
        self::assertNotSame('', T::parseCaptions('Just words')['error']);
        self::assertNotSame('', T::parseCaptions("\xff\xfe1\x00")['error']);
    }

    public function testWhatAQuestionIsAbout(): void
    {
        self::assertSame(['time_ms' => 5000, 'quote' => 'a b', 'section' => 'Speed'], DiscussionService::about('lesson', ['time_ms' => 5000, 'quote' => " a\n b ", 'section' => 'Speed', 'block' => 4]));
        self::assertSame(['time_ms' => 270000], DiscussionService::about('lesson', ['time' => '4:30']));
        self::assertSame(['block' => 4], DiscussionService::about('note', ['time_ms' => 5, 'block' => '4', 'quote' => ['x']]));
        self::assertSame(500, mb_strlen(DiscussionService::about('note', ['quote' => str_repeat('é', 900)])['quote']));
        self::assertSame('/lessons/3#t=61', DiscussionService::momentUrl(['target_type' => 'lesson', 'target_id' => 3, 'lesson_time_ms' => 61900]));
        self::assertSame('/studio/notes/3#block-8', DiscussionService::momentUrl(['target_type' => 'note', 'target_id' => 3, 'note_block_id' => 8, 'lesson_time_ms' => null]));
    }
}
