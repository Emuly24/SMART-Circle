<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Assessments\Marker;
use SmartCircle\Application\Assessments\QuestionForm;
use SmartCircle\Application\Drawings\DrawingFile;
use SmartCircle\Application\Drawings\DrawingRules;

final class DrawingsTest extends TestCase
{
    public function testWhichQuestionsTakeADrawing(): void
    {
        self::assertNull(DrawingRules::forQuestion(['type' => 'short_text', 'data' => []]));
        self::assertSame(array_keys(DrawingRules::TOOLS), DrawingRules::forQuestion(['type' => 'drawing', 'data' => []])['tools'] ?? null);
        self::assertSame(['tools' => ['lines'], 'paper' => 'grid'], DrawingRules::forQuestion(['type' => 'numeric', 'data' => ['draw' => true, 'tools' => ['lines', 'rocket'], 'paper' => 'grid']]));
        self::assertSame([], DrawingRules::forQuestion(['type' => 'drawing', 'data' => ['tools' => []]])['tools'] ?? null, 'only the pen');
    }

    /** @return iterable<string, array{string, ?int, bool, bool, bool, string}> */
    public static function stages(): iterable
    {
        yield 'being written' => ['in_progress', 30, false, false, false, 'answer'];
        yield 'the clock ran out' => ['in_progress', 30, true, false, false, 'late'];
        yield 'timed exam handed in' => ['submitted', 30, false, false, false, 'late'];
        yield 'homework handed in, not marked' => ['submitted', null, false, false, false, 'answer'];
        yield 'homework after the closing date' => ['submitted', null, false, false, true, 'late'];
        yield 'marked, results out' => ['marked', null, false, true, false, 'revision'];
        yield 'marked, results held back' => ['marked', null, false, false, false, 'late'];
        yield 'not started' => ['', null, false, false, false, ''];
    }

    #[DataProvider('stages')]
    public function testWhatADrawingCountsAs(string $status, ?int $minutes, bool $past, bool $visible, bool $closed, string $expected): void
    {
        self::assertSame($expected, DrawingRules::stage(['duration_min' => $minutes], $status === '' ? null : ['status' => $status], $past, $visible, $closed));
    }

    public function testStrokesMustBeADrawing(): void
    {
        self::assertSame('[{"type":"stroke","id":"a"}]', DrawingRules::strokes([['type' => 'stroke', 'id' => 'a']]));
        self::assertNull(DrawingRules::strokes('[]'));
        self::assertNull(DrawingRules::strokes([['id' => 'no type']]));
        self::assertNull(DrawingRules::strokes(['a' => ['type' => 'stroke']]));
        self::assertNull(DrawingRules::strokes([['type' => 'text', 'text' => str_repeat('x', 500_001)]]), 'too large');
    }

    public function testTheAnswerAndWhatCameLater(): void
    {
        $v = DrawingRules::versions([['id' => 1, 'stage' => 'answer'], ['id' => 2, 'stage' => 'late'], ['id' => 3, 'stage' => 'revision']]);
        self::assertSame(1, $v['now']['id'] ?? null);
        self::assertSame([2, 3], array_column($v['later'], 'id'));
    }

    public function testWordsForMarkingNeverDiscourage(): void
    {
        foreach (DrawingRules::WORDS as $word) {
            self::assertDoesNotMatchRegularExpression('/wrong|bad|fail|✗|✘|❌/iu', $word);
        }
    }

    public function testPicturesAreCheckedByWhatTheyAre(): void
    {
        $png = $this->picture(400, 300, 'imagepng');
        $read = DrawingFile::fromDataUrl('data:image/png;base64,' . base64_encode($png));
        self::assertSame([400, 300, 'image/png'], [$read['width'] ?? 0, $read['height'] ?? 0, $read['mime'] ?? '']);
        self::assertNull(DrawingFile::fromDataUrl('data:image/jpeg;base64,' . base64_encode($png)), 'says it is something else');
        self::assertNull(DrawingFile::fromDataUrl('data:image/svg+xml;base64,' . base64_encode('<svg/>')));
        self::assertNull(DrawingFile::fromDataUrl('data:image/png;base64,' . base64_encode('<?php echo 1;')));
        self::assertNull(DrawingFile::fromDataUrl(''));
        self::assertNull(DrawingFile::fromDataUrl('data:image/png;base64,' . str_repeat('A', 1_200_000)));
    }

    public function testPhotosAreMadeSmall(): void
    {
        $photo = DrawingFile::photo($this->picture(3000, 2000, 'imagejpeg'));
        self::assertSame([1600, 1067, 'image/jpeg'], [$photo['width'] ?? 0, $photo['height'] ?? 0, $photo['mime'] ?? '']);
        self::assertNull(DrawingFile::photo('not a picture'));
    }

    public function testOnlyOldFilesNobodyUsesAreTidiedAway(): void
    {
        $root = sys_get_temp_dir() . '/sc-drawings-' . bin2hex(random_bytes(6));
        $files = new DrawingFile($root);
        $png = ['bytes' => $this->picture(10, 10, 'imagepng'), 'mime' => 'image/png', 'width' => 10, 'height' => 10];
        [$used, $left, $new] = [(string) $files->keep($png), (string) $files->keep($png), (string) $files->keep($png)];
        touch($root . '/' . $used, time() - 90000);
        touch($root . '/' . $left, time() - 90000);
        $month = $files->months()[0];
        self::assertSame(0, $files->sweep('../..', static fn (array $p): array => []));
        self::assertSame(1, $files->sweep($month, static fn (array $p): array => [$used]));
        self::assertNotNull($files->path($used));
        self::assertNull($files->path($left));
        self::assertNotNull($files->path($new), 'its row may be on its way');
        $files->drop($used);
        $files->drop($new);
        rmdir($root . '/drawings/' . $month);
        rmdir($root . '/drawings');
        rmdir($root);
    }

    public function testQuestionFormKeepsTheDrawingChoices(): void
    {
        $base = ['form' => '1', 'subject' => 'biology', 'prompt' => 'Draw and label a plant cell.', 'marks' => '4'];
        $q = QuestionForm::validate($base + ['type' => 'drawing', 'paper' => 'grid', 'tools' => ['text', 'nonsense']]);
        self::assertSame([], $q['errors']);
        self::assertSame(['paper' => 'grid', 'tools' => ['text']], array_intersect_key($q['clean']['data'], ['paper' => 1, 'tools' => 1]));
        $q = QuestionForm::validate($base + ['type' => 'numeric', 'answer' => '5', 'draw' => '1']);
        self::assertTrue($q['clean']['data']['draw'] ?? false);
        self::assertArrayNotHasKey('draw', QuestionForm::validate($base + ['type' => 'numeric', 'answer' => '5'])['clean']['data']);
        self::assertNull(Marker::score('drawing', [], '', 4.0), 'the tutor marks it');
    }

    /** @param callable-string $write */
    private function picture(int $w, int $h, string $write): string
    {
        $i = imagecreatetruecolor($w, $h);
        imagefill($i, 0, 0, (int) imagecolorallocate($i, 29, 78, 137));
        ob_start();
        $write($i);

        return (string) ob_get_clean();
    }
}
