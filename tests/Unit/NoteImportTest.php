<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Notes\DocxReader;
use SmartCircle\Application\Notes\NoteImport;
use ZipArchive;

final class NoteImportTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        array_map('unlink', $this->files);
    }

    /** @param array<string, string> $more other files in the document */
    private function docx(string $body, array $more = []): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'scdoc');
        $this->files[] = $path;
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" '
            . 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"';
        $zip->addFromString('word/document.xml', str_starts_with($body, '<!') ? $body : "<w:document $ns><w:body>$body</w:body></w:document>");
        $zip->addFromString('word/styles.xml', "<w:styles $ns><w:style w:styleId=\"H1\"><w:name w:val=\"heading 1\"/></w:style></w:styles>");
        $zip->addFromString('word/numbering.xml', "<w:numbering $ns><w:abstractNum w:abstractNumId=\"4\"><w:lvl w:ilvl=\"0\"><w:numFmt w:val=\"decimal\"/></w:lvl>"
            . '<w:lvl w:ilvl="1"><w:numFmt w:val="lowerLetter"/></w:lvl></w:abstractNum><w:num w:numId="1"><w:abstractNumId w:val="4"/></w:num></w:numbering>');
        $zip->addFromString('word/_rels/document.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="p1" Target="media/image1.png"/><Relationship Id="bad" Target="../../secrets.png"/>'
            . '<Relationship Id="web" Target="https://example.org/moon"/><Relationship Id="js" Target="javascript:alert(1)"/></Relationships>');
        foreach ($more as $name => $data) {
            $zip->addFromString($name, $data);
        }
        $zip->close();

        return $path;
    }

    private static function p(string $inside, string $props = ''): string
    {
        return '<w:p>' . ($props !== '' ? "<w:pPr>$props</w:pPr>" : '') . $inside . '</w:p>';
    }

    private static function r(string $text, string $props = ''): string
    {
        return '<w:r>' . ($props !== '' ? "<w:rPr>$props</w:rPr>" : '') . '<w:t xml:space="preserve">' . $text . '</w:t></w:r>';
    }

    private static function num(int $level): string
    {
        return "<w:numPr><w:ilvl w:val=\"$level\"/><w:numId w:val=\"1\"/></w:numPr>";
    }

    public function testWordsListsTablesLinksAndEquations(): void
    {
        $r = (new DocxReader())->read($this->docx(
            self::p(self::r('Density'), '<w:pStyle w:val="H1"/>')
            . self::p(self::r('Mass', '<w:b/>') . self::r(' of H') . self::r('2', '<w:vertAlign w:val="subscript"/>') . self::r('O'))
            . self::p(self::r('First'), self::num(0)) . self::p(self::r('small'), self::num(1)) . self::p(self::r('Second'), self::num(0))
            . self::p('<m:oMathPara><m:oMath><m:r><m:t>ρ=</m:t></m:r><m:f><m:num><m:r><m:t>m</m:t></m:r></m:num><m:den><m:r><m:t>V</m:t></m:r></m:den></m:f></m:oMath></m:oMathPara>')
            . '<w:tbl><w:tr><w:tc>' . self::p(self::r('Metal')) . '</w:tc><w:tc>' . self::p(self::r('Use')) . '</w:tc></w:tr></w:tbl>'
            . self::p('<w:hyperlink r:id="web">' . self::r('Moon') . '</w:hyperlink>' . self::r(' and ') . '<w:hyperlink r:id="js">' . self::r('bad') . '</w:hyperlink>')
        ));
        self::assertNotNull($r);
        self::assertSame("# Density\n\n**Mass** of H_{2}O\n1. First\n   a) small\n2. Second\n\n= ρ=frac{m}{V}\n\n| Metal | Use |\n\n[Moon](https://example.org/moon) and bad", $r['parts'][0]['body']);
        self::assertSame(1, $r['found']['equations']);
    }

    public function testPicturesTheirCaptionsAndPathsOutsideTheDocument(): void
    {
        $pic = static fn (string $id): string => self::p("<w:r><w:drawing><a:blip r:embed=\"$id\"/></w:drawing></w:r>");
        $r = (new DocxReader())->read($this->docx($pic('p1') . self::p(self::r('Figure 1: A canoe')) . $pic('bad'), ['word/media/image1.png' => 'PNGDATA']));
        self::assertNotNull($r);
        self::assertSame([['type' => 'image', 'body' => 'Figure 1: A canoe', 'data' => 'PNGDATA', 'ext' => 'png']], $r['parts']);
        self::assertSame(1, $r['found']['skipped']);
    }

    public function testFilesThatAreNotWordDocumentsOrTryToAttackAreRefused(): void
    {
        $text = (string) tempnam(sys_get_temp_dir(), 'scdoc');
        $this->files[] = $text;
        file_put_contents($text, 'hello');
        self::assertNull((new DocxReader())->read($text));
        self::assertNull((new DocxReader())->read($this->docx('<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><x>&e;</x>')));
    }

    public function testATextIsSplitAtItsMainHeadings(): void
    {
        self::assertCount(2, NoteImport::sections("# One\ntext\n\n## Part\nmore\n\n# Two\ntext"));
        // One title over everything: split at the next level, and the title stays with the first section.
        $s = NoteImport::sections("# Cells\n\n## Parts\na\n\n## Uses\nb");
        self::assertCount(2, $s);
        self::assertStringContainsString("# Cells", $s[0]);
        self::assertStringContainsString("## Parts", $s[0]);
        self::assertSame(['only words'], NoteImport::sections('only words'));
    }
}
