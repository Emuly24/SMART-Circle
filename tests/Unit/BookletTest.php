<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Booklets\BookletService;
use SmartCircle\Presentation\View\BookletPdf;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Pdf\PdfFont;
use SmartCircle\Support\QrCode;
use SmartCircle\Support\Subjects;

final class BookletTest extends TestCase
{
    private const TEXT = "# Force\nA **push** or a *pull*, in newtons (N): F = frac{20}{4} x_2 m/s^2 \\alpha ⇌ 😀.\n\n## Newton's laws\n1. one\na) two\n\n> Remember: E = mc^2\n\n= F = m * a\n\n| A | B |\n|---|---|\n| 1 | 2 |\n\n"
        . "[site](https://example.org/a) [table](table:indicators)";

    private function html(string $text, string $summary = 'Why things move'): string
    {
        $view = new View(dirname(__DIR__, 2) . '/src/Presentation/View/templates');
        $view->share('asset', static fn (string $p): string => '/assets/' . $p);

        return $view->render('booklet/booklet', [
            'note' => ['id' => 5, 'title' => 'Forces <b>', 'subject' => 'physics', 'form' => 2, 'topic_title' => 'Motion', 'summary' => $summary, 'updated_at' => '2026-05-03 10:00:00'],
            'names' => Subjects::NAMES, 'blocks' => [['id' => 1, 'type' => 'text', 'body' => $text], ['id' => 2, 'type' => 'image', 'body' => 'A cart', 'alt' => 'A cart on a road']],
            'details' => ['objectives' => ['Say what a force is'], 'dedication' => 'For you', 'authors' => 'T. Phiri'], 'forStudents' => true, 'imageBase' => '/x/', 'siteUrl' => 'https://smartcircle.gt.tc',
            'site' => 'smartcircle.gt.tc', 'qr' => QrCode::path('https://smartcircle.gt.tc/'), 'qrSize' => 25, 'whatsapp' => 'https://chat.whatsapp.com/abc',
            'approval' => ['id' => 3, 'reviewer_name' => 'Mrs Banda', 'school_name' => 'Hill', 'created_at' => '2026-05-04', 'signature_path' => null],
        ], null);
    }

    /** @return array{data: string, pages: int, commands: list<string>} */
    private function pdf(string $text): array
    {
        $public = dirname(__DIR__, 2) . '/public';

        return BookletPdf::make($this->html($text), static fn (string $s): ?string => str_starts_with($s, '/assets/') ? $public . $s : null, 'https://smartcircle.gt.tc', 'Forces', 'T. Phiri', 'Physics');
    }

    public function testThePdfIsWholeAndEverythingStaysOnThePage(): void
    {
        $long = self::TEXT . "\n\n" . str_repeat("A wall pushes back with the same force, and so does the water of the lake when a canoe moves.\n\n", 90) . '# The end';
        $pdf = $this->pdf($long);
        self::assertStringStartsWith('%PDF-1.5', $pdf['data']);
        self::assertStringEndsWith("%%EOF\n", $pdf['data']);
        self::assertGreaterThan(6, $pdf['pages']);
        self::assertSame($pdf['pages'], preg_match_all('#/Type /Page /#', $pdf['data']));
        preg_match('/startxref\n(\d+)/', $pdf['data'], $m);
        self::assertSame('xref', substr($pdf['data'], (int) $m[1], 4));
        preg_match_all('/^(\d{10}) 00000 n/m', $pdf['data'], $at);
        foreach ($at[1] as $i => $where) {
            self::assertStringStartsWith(($i + 1) . ' 0 obj', substr($pdf['data'], (int) $where, 12));
        }
        foreach ($pdf['commands'] as $c) {
            if (preg_match('/ rg ([\d.-]+) ([\d.-]+) Td/', $c, $p) === 1) {
                self::assertTrue($p[1] >= 50 && $p[1] <= 540 && $p[2] >= 30 && $p[2] <= 790, $c);
            }
        }
        self::assertStringContainsString('/URI (https://example.org/a)', $pdf['data']);
        self::assertStringContainsString('/Outlines', $pdf['data']);
    }

    /** Many people print in grey: all text keeps at least 4.5 to 1 against the page and against every box. */
    public function testItCanBeReadInGrey(): void
    {
        $grey = static function (string $rgb): float {
            $y = array_sum(array_map(static fn (string $v, float $w): float => (float) $v * $w, explode(' ', $rgb), [0.299, 0.587, 0.114])); // as printers do it

            return $y <= 0.04045 ? $y / 12.92 : (($y + 0.055) / 1.055) ** 2.4;
        };
        $commands = implode("\n", $this->pdf(self::TEXT . "\n\n> Careful: a\n\n> Tip: b\n\n> Real life: c")['commands']);
        preg_match_all('/Tf ([\d.]+ [\d.]+ [\d.]+) rg/', $commands, $text);
        preg_match_all('/^([\d.]+ [\d.]+ [\d.]+) rg [\d. -]+ re f$/m', $commands, $areas);
        $light = array_filter(array_unique([...$areas[1], '1 1 1']), static fn (string $c): bool => $grey($c) > 0.5);
        self::assertGreaterThanOrEqual(5, count($light));
        foreach (array_unique($text[1]) as $ink) {
            foreach ($light as $paper) {
                self::assertGreaterThan(4.5, ($grey($paper) + 0.05) / ($grey($ink) + 0.05), "$ink on $paper");
            }
        }
    }

    public function testColoursAndClassesAreThoseOfTheSite(): void
    {
        $root = dirname(__DIR__, 2);
        $css = (string) file_get_contents($root . '/public/assets/css/app.css');
        foreach (BookletPdf::COLORS as $name => $hex) {
            self::assertMatchesRegularExpression('/--' . $name . ': #' . $hex . ';/i', $css);
        }
        $known = (string) file_get_contents($root . '/src/Presentation/View/BookletPdf.php');
        $style = (string) file_get_contents($root . '/public/assets/css/booklet.css');
        preg_match_all('/class="(bk-[\w -]+)"/', (string) file_get_contents($root . '/src/Presentation/View/templates/booklet/booklet.php'), $m);
        foreach (array_unique(explode(' ', implode(' ', $m[1]))) as $class) {
            if (!in_array($class, ['bk-page', 'bk-cover', 'bk-cover__main', 'bk-fact', 'bk-qr', 'bk-signature'], true)) { // drawn by what stands around them
                self::assertStringContainsString($class, $known, 'BookletPdf must know ' . $class);
            }
            self::assertStringContainsString('.' . $class, $style);
        }
    }

    public function testThePageToPrint(): void
    {
        $html = $this->html(self::TEXT);
        self::assertStringContainsString('Forces &lt;b&gt;', $html);
        self::assertStringContainsString('<a href="#s1-h1">Force</a>', $html);
        self::assertStringContainsString('For</strong> SMART Circle students', $html);
        self::assertStringNotContainsString('data-page="start"', $this->view(['objectives' => [], 'dedication' => '', 'authors' => 'T']));
    }

    /** @param array<string, mixed> $details */
    private function view(array $details): string
    {
        $view = new View(dirname(__DIR__, 2) . '/src/Presentation/View/templates');
        $view->share('asset', static fn (string $p): string => '/assets/' . $p);

        return $view->render('booklet/booklet', ['note' => ['id' => 5, 'title' => 'T', 'subject' => 'biology', 'form' => 1, 'topic_title' => 'Cells', 'summary' => '', 'updated_at' => '2026-05-03'], 'names' => Subjects::NAMES,
            'blocks' => [['id' => 1, 'type' => 'text', 'body' => 'Short.']], 'details' => $details, 'forStudents' => false, 'imageBase' => '', 'siteUrl' => '', 'site' => '', 'qr' => null, 'qrSize' => 0, 'whatsapp' => null, 'approval' => null], null);
    }

    public function testObjectivesFromHeadings(): void
    {
        $of = static fn (string $t): array => BookletService::propose([['type' => 'text', 'body' => $t], ['type' => 'checkpoint', 'body' => null]]);
        self::assertSame(
            ['Explain density in your own words', 'Balance equations', 'Practise calculating mass', 'Answer the question “Why do boats float?”', 'Explain Newton’s laws in your own words'],
            $of("# Introduction\n# Density\nThe density of water.\n# How to balance equations\n# 3. Calculating mass\n# Why do boats float?\n# Newton’s laws\n# Summary")
        );
        self::assertSame([], $of('No headings at all.'));
        self::assertCount(6, $of(implode("\n", array_map(static fn (int $i): string => "# Part number $i", range(1, 9)))));
        self::assertSame(['One', 'Two 2.5', 'Three'], BookletService::lines("1. One\r\n\n- Two 2.5\n ✓ Three "));
    }

    public function testTheChecklist(): void
    {
        $state = static fn (array $note, array $details): array => array_column(BookletService::checklist($note + ['title' => 'T', 'topic_id' => 1, 'summary' => null, 'in_library' => 0], $details + ['proposed' => true, 'dedication' => '', 'skipped' => []]), 'state', 'key');
        self::assertSame(['title' => 'done', 'summary' => 'suggested', 'objectives' => 'suggested', 'dedication' => 'suggested'], $state([], []));
        self::assertSame(['title' => 'done', 'summary' => 'needed', 'objectives' => 'needed', 'dedication' => 'skipped'], $state(['in_library' => 1], ['skipped' => ['summary', 'dedication']]));
        self::assertSame(['title' => 'done', 'summary' => 'done', 'objectives' => 'done', 'dedication' => 'done'], $state(['summary' => 'S', 'in_library' => 1], ['proposed' => false, 'dedication' => 'D']));
        self::assertSame('Chisomo', BookletService::writerName(['full_name' => 'Chisomo Banda', 'role' => 'team']));
        self::assertSame('Blessings E', BookletService::writerName(['full_name' => 'Blessings E', 'role' => 'tutor']));
    }

    public function testFontsAndColumns(): void
    {
        self::assertEqualsWithDelta(PdfFont::width('bold', 'ab'), PdfFont::width('bold', 'a') + PdfFont::width('bold', 'b'), 0.001);
        self::assertSame([['regular', 'symbols', 'regular'], 0.0], [array_column(PdfFont::pieces('regular', 'a ⇌ b😀'), 0), PdfFont::width('regular', '😀')]);
        foreach (\SmartCircle\Support\Symbols::WORDS as $word => $sign) {
            self::assertSame(mb_strlen($sign), array_sum(array_map(static fn (array $p): int => count($p[1]), PdfFont::pieces('regular', $sign))), "\\$word can be printed");
        }
        self::assertSame([50.0, 50.0], BookletPdf::columns([10, 10], [20, 20], 100));
        self::assertSame([20.0, 80.0], BookletPdf::columns([20, 20], [20, 300], 100));
        self::assertSame(['28.', 'ab)', 'XIV)'], [BookletPdf::number(28, '1'), BookletPdf::number(28, 'a'), BookletPdf::number(14, 'I')]);
    }

    /** These codes were read back with ZXing when this was written (all eight masks and versions 1 to 10). */
    public function testQrCodes(): void
    {
        $sum = static fn (string $t): string => substr(sha1(json_encode(QrCode::matrix($t)) ?: ''), 0, 12);
        self::assertSame('b0a8041962fd', $sum('https://smartcircle.gt.tc/'));
        self::assertSame('f2df393422ee', $sum(str_repeat('https://smartcircle.gt.tc/', 7)));
        self::assertSame(25, count(QrCode::matrix('https://smartcircle.gt.tc/')));
        $this->expectException(\InvalidArgumentException::class);
        QrCode::matrix(str_repeat('a', 214));
    }
}
