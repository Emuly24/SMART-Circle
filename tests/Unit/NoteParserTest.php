<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Notes\NoteParser;
use SmartCircle\Application\Notes\NoteWriter;
use SmartCircle\Presentation\View\NoteMarkup;

final class NoteParserTest extends TestCase
{
    private static function html(string $text): string
    {
        return str_replace("\n", '', NoteMarkup::render($text));
    }

    public function testOnlyABlankLineEndsABox(): void
    {
        self::assertSame(
            '<aside class="note-callout note-callout--life"><span class="note-callout__label">Reality:</span> one<br>two<br>three</aside><p>four</p>',
            self::html("> Reality: one\ntwo\n> three\n\nfour")
        );
        $rich = self::html("> Example: steps\n1. first\n2. second\n= a = b\n>\n> last words\n\nafter");
        self::assertStringContainsString('<ol><li>first</li><li>second</li></ol><div class="note-calc"><p class="note-eq">a = b</p></div><p>last words</p></aside><p>after</p>', $rich);
        self::assertStringContainsString('</aside><h3>Next</h3>', self::html("> Tip: x\n## Next"), 'a heading starts a new part');
    }

    public function testNumberingGoesOnAfterAParagraph(): void
    {
        self::assertSame('<ol><li>a</li><li>b</li></ol><p>words</p><ol start="3"><li>c</li></ol>', self::html("1. a\n2. b\n\nwords\n\n3. c"));
        self::assertSame('<ol><li>a</li></ol><p>words</p><ol start="2"><li>b</li></ol>', self::html("1. a\n\nwords\n\n1. b"), 'even when 1 is typed again');
        self::assertSame('<ol><li>a</li><li>b</li><li>c</li></ol>', self::html("1. a\n\n2. b\n\n3. c"), 'blank lines between items');
        self::assertSame('<ol><li>a</li><li>b</li><li>c</li></ol>', self::html("1. a\n1. b\n1. c"));
        self::assertSame('<ol start="5"><li>a</li><li value="9">b</li></ol>', self::html("5. a\n9. b"), 'typed numbers are kept');
        self::assertStringEndsWith('<ol><li>b</li></ol>', self::html("1. a\n\n## New part\n1. b"), 'a heading starts again');
        self::assertStringEndsWith('<hr class="note-rule"><ol><li>b</li></ol>', self::html("1. a\n---\n1. b"), 'and so does a line');
    }

public function testAListTypedOneTwoThreeStartsAgain(): void
    {
        $blocks = NoteParser::parse("1. a\n2. b\n\nThe other way:\n1. c\n2. d\n\nMore:\n1. e\n1. f");

        self::assertSame([1, 1, 3], array_column(array_values(array_filter($blocks, static fn (array $b): bool => $b['t'] === 'list')), 'start'));
    }

    public function testBoxesThatMakeTheLearnerThink(): void
    {
        $blocks = NoteParser::parse("> Imagine: a full bag.\n\n> Stop and think: what is 2 + 2?\nCount.\nAnswer: It is **4**.\nTwo and two.\n\n> New word: **Urea** is waste.");

        self::assertSame(['imagine', 'think', 'word'], array_column($blocks, 'variant'));
        [$question, $answer] = NoteParser::answer($blocks[1]['blocks']);
        self::assertStringContainsString('Count.', (string) json_encode($question));
        self::assertStringNotContainsString('It is', (string) json_encode($question));
        self::assertStringContainsString('It is **4**.', (string) json_encode($answer));
        self::assertSame([[['t' => 'para', 'lines' => ['x']]], []], NoteParser::answer([['t' => 'para', 'lines' => ['x']]]));

        $html = NoteMarkup::render("> Stop and think: what is 2 + 2?\nAnswer: It is **4**.");
        self::assertStringContainsString('<details class="note-answer"><summary>Show the answer</summary>', $html);
        self::assertStringNotContainsString('<details', NoteMarkup::openAnswers($html));
        self::assertStringContainsString('<strong>4</strong>', NoteMarkup::openAnswers($html));
    }

        public function testListsInsideLists(): void
    {
        $exam = self::html("1. Define:\na) mass\nb) weight\ni) on Earth\nii) on the Moon\n2. Explain.\n   Give two reasons.");
        self::assertSame('<ol><li>Define:<ol type="a" class="note-ol-a"><li>mass</li><li>weight<ol type="i" class="note-ol-i"><li>on Earth</li><li>on the Moon</li></ol></li></ol></li>'
            . '<li>Explain.<br>Give two reasons.</li></ol>', $exam);
        self::assertSame('<ul><li>a<ul><li>b</li></ul></li><li>c</li></ul>', self::html("- a\n  - b\n- c"));
        self::assertSame('<ol type="a" class="note-ol-a" start="3"><li>x</li><li>y</li></ol>', self::html("c) x\nd) y"));
        self::assertStringContainsString('<li>nine</li><li>ten</li></ol>', self::html("h) nine\ni) ten"), 'i after h is a letter');
        self::assertStringContainsString('class="note-ol-a-upper"', self::html("A) x\nB) y"));
        self::assertSame('<ul><li>a</li></ul><ol><li>b</li></ol>', self::html("- a\n1. b"));
        self::assertStringContainsString('<li>a<p>more</p></li>', self::html("1. a\n\n   more\n2. b"), 'an indented paragraph belongs to its item');
        self::assertSame('<ol><li><ol type="a" class="note-ol-a"><li>x</li><li>y</li></ol></li></ol>', self::html("1. a) x\nb) y"));
        self::assertSame('<p>mix) of words<br>1.5 kg</p>', self::html("mix) of words\n1.5 kg"));
    }

    /** @return array<string, array{0: string}> */
    public static function samples(): array
    {
        return array_map(static fn (string $s): array => [$s], [
            'everything' => "# One\nText **bold**\nline two\n\n> Real life: a\nb\n- c\n- d\n>\n> e\n\n1. x\n   1. y\n   2. z\n\nwords\n\n1. w\n= a = b\n= c = d\n---\n| a | b |\n| 1 | |\n\n[table: indicators]\n\n### Small",
            'exam' => "1. Define:\na) mass\nb) weight\ni) one\nii) two\n2. Explain\n\n   A long one.\n\n   = x = 1\n4. Last",
            'boxes' => "> plain box\n\n> Did you know? Bees\n\n> Tip:\n> - a\n> - b",
            'letters' => "c) x\nd) y\n\nA) p\nB) q\n\niv) r\nv) s",
            'inline parts' => "1. a) x\n   b) y\n2. a) z",
            'odd' => "[table: nothing]\n|x|\n\n- - a\n***\n=no equation\n>quote",
        ]);
    }

    #[DataProvider('samples')]
    public function testWritingAndReadingAgainChangesNothing(string $text): void
    {
        $once = NoteParser::parse($text);
        $written = NoteWriter::write($once);
        self::assertSame(NoteMarkup::render($text), NoteMarkup::render($written), $written);
        self::assertSame($written, NoteWriter::write(NoteParser::parse($written)), 'stable');
    }

    public function testContentsMatchTheAnchors(): void
    {
        $text = "# Density\n### Small\nx\n## H_2O and [ice](https://example.org)\n> # not this\n";
        $toc = NoteMarkup::contents(['s7' => $text, 's9' => '# Density']);
        self::assertSame(['s7-h1', 's7-h3', 's9-h1'], array_column($toc, 'id'));
        self::assertSame('H<sub>2</sub>O and ice', $toc[1]['html']);
        $page = NoteMarkup::render($text, 's7');
        foreach (['<h2 id="s7-h1"', '<h4 id="s7-h2"', '<h3 id="s7-h3"'] as $tag) {
            self::assertStringContainsString($tag, $page);
        }
        self::assertStringNotContainsString('id=', NoteMarkup::render($text));
    }

    public function testLinks(): void
    {
        self::assertSame('<a href="/go/note/12">the <strong>mole</strong></a>', NoteMarkup::inline('[the **mole**](note:12)'));
        self::assertSame('<a href="#table-indicators">colours</a>', NoteMarkup::inline('[colours](table:indicators)'));
        $out = NoteMarkup::inline('see [this_1](https://en.wikipedia.org/wiki/Mole_(unit)?a=1&b=x^2) now');
        self::assertStringContainsString('href="https://en.wikipedia.org/wiki/Mole_(unit)?a=1&amp;b=x^2" target="_blank" rel="noopener noreferrer"', $out);
        self::assertStringEndsWith('</a> now', $out);
        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,x', '//evil.example', 'note:x', 'table:none', 'https://"onmouseover=x', 'vbscript:x', 'https:///x'] as $bad) {
            self::assertStringNotContainsString('<a ', NoteMarkup::inline("[x]($bad)"), $bad);
        }
        self::assertStringContainsString('[Cu(NH<sub>3</sub>)<sub>4</sub>](aq)', NoteMarkup::inline('[Cu(NH_3)_4](aq)'), 'chemistry is not a link');
        self::assertStringNotContainsString('<b>', NoteMarkup::inline('[<b>x</b>](note:1)'));
    }
}
