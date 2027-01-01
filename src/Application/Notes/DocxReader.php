<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

/**
 * Reads a Word document (.docx, also saved from Google Docs or Pages) into notes markup and pictures.
 * Headings, bold, italics, lists, tables, links, small letters above and below, and simple equations are kept;
 * colours, fonts and sizes are left behind, because the brand gives every note the same look.
 */
final class DocxReader
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const MAX_XML = 15 * 1024 * 1024;
    private const MAX_PICTURES = 60;
    private const PICTURES = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp'];

    private ZipArchive $zip;
    private DOMXPath $x;
    /** @var array<string, string> relationship id => target */
    private array $links = [];
    /** @var array<string, array<int, string>> numId => [level => mark kind: 1 | a | A | i | I | ul] */
    private array $lists = [];
    /** @var array<string, array<int, int>> numId => [level => last number] */
    private array $count = [];
    /** @var array<string, int> style id => heading level */
    private array $headings = [];
    /** @var list<array{type: string, body: string, data?: string, ext?: string}> */
    private array $parts = [];
    /** @var array<string, int> what to tell the writer: equations, skipped, guessed */
    private array $found = ['equations' => 0, 'skipped' => 0, 'guessed' => 0];

    /**
     * @return array{parts: list<array{type: string, body: string, data?: string, ext?: string}>, found: array<string, int>}|null
     *         null when it is not a Word document that can be read
     */
    public function read(string $path): ?array
    {
        if (!class_exists(ZipArchive::class)) {
            return null;
        }
        $this->zip = new ZipArchive();
        if ($this->zip->open($path, ZipArchive::RDONLY) !== true) {
            return null;
        }
        try {
            $doc = $this->xml('word/document.xml');
            if ($doc === null) {
                return null;
            }
            $this->relations();
            $this->numbering();
            $this->styles();
            $this->x = self::xpath($doc);
            foreach ($this->x->query('/w:document/w:body/*') ?: [] as $node) {
                if ($node instanceof DOMElement) {
                    $this->element($node);
                }
            }

            return ['parts' => $this->parts, 'found' => $this->found];
        } finally {
            $this->zip->close();
        }
    }

    private function element(DOMElement $node): void
    {
        if ($node->localName === 'p') {
            $this->paragraph($node);
        } elseif ($node->localName === 'tbl') {
            $this->table($node);
        } elseif ($node->localName === 'sdt') { // a content control: what is inside it counts
            foreach ($this->x->query('w:sdtContent/*', $node) ?: [] as $inner) {
                if ($inner instanceof DOMElement) {
                    $this->element($inner);
                }
            }
        }
    }

    private function paragraph(DOMElement $p): void
    {
        $text = trim($this->inline($p));
        $level = $this->headings[$this->value('w:pPr/w:pStyle', $p)] ?? 0;
        $num = $this->value('w:pPr/w:numPr/w:numId', $p);
        if ($text !== '') {
            if ($level > 0) {
                $this->text(str_repeat('#', min(3, $level)) . ' ' . self::plain($text), true);
            } elseif ($num !== '' && $num !== '0') {
                $this->text($this->listMark($num, (int) $this->value('w:pPr/w:numPr/w:ilvl', $p)) . $text, false);
            } elseif (preg_match('/^\*\*([^*]{2,90}[^*.:;,])\*\*$/u', $text, $m) === 1) {
                $this->found['guessed']++; // a short line all in bold is a heading that was made by hand
                $this->text('## ' . $m[1], true);
            } else {
                $only = $this->x->query('.//m:oMathPara', $p);
                $this->text($only !== false && $only->length > 0 && preg_match('/^=/', $text) !== 1 ? '= ' . $text : $text, true);
            }
        }
        foreach ($this->x->query('.//a:blip/@r:embed', $p) ?: [] as $id) {
            $this->picture((string) $id->nodeValue);
        }
        foreach ($this->x->query('.//w:pict//v:imagedata/@r:id', $p) ?: [] as $id) {
            $this->picture((string) $id->nodeValue);
        }
    }

    private function text(string $line, bool $apart): void
    {
        $last = array_key_last($this->parts);
        if ($last !== null && $this->parts[$last]['type'] === 'image' && preg_match('/^(?:\*{0,2})(?:figure|fig\.?|picture|diagram)\s*\d/i', $line) === 1) {
            $this->parts[$last]['body'] = mb_substr(self::plain($line), 0, 500); // the line under a picture is its caption

            return;
        }
        if ($last === null || $this->parts[$last]['type'] !== 'text') {
            $this->parts[] = ['type' => 'text', 'body' => $line];

            return;
        }
        $this->parts[$last]['body'] .= ($apart ? "\n\n" : "\n") . $line;
    }

    private function picture(string $id): void
    {
        $target = $this->links[$id] ?? '';
        $ext = self::PICTURES[strtolower(pathinfo($target, PATHINFO_EXTENSION))] ?? null;
        $name = 'word/' . ltrim((string) preg_replace('#^(/word/|\./)#', '', $target), '/');
        $size = $this->zip->statName($name)['size'] ?? 0;
        if ($ext === null || str_contains($name, '..') || $size === 0 || $size > NoteService::MAX_IMAGE_BYTES
            || count(array_filter($this->parts, static fn (array $p): bool => $p['type'] === 'image')) >= self::MAX_PICTURES) {
            $this->found['skipped']++;

            return;
        }
        $this->parts[] = ['type' => 'image', 'body' => '', 'data' => (string) $this->zip->getFromName($name), 'ext' => $ext];
    }

    private function table(DOMElement $tbl): void
    {
        $rows = [];
        foreach ($this->x->query('w:tr', $tbl) ?: [] as $tr) {
            $cells = [];
            foreach ($this->x->query('w:tc', $tr) ?: [] as $tc) {
                $text = [];
                foreach ($this->x->query('.//w:p', $tc) ?: [] as $p) {
                    $text[] = $p instanceof DOMElement ? trim($this->inline($p)) : '';
                }
                $cells[] = str_replace('|', '/', trim(implode(' ', array_filter($text, static fn (string $t): bool => $t !== ''))));
            }
            $rows[] = '| ' . implode(' | ', $cells) . ' |';
        }
        if ($rows !== []) {
            $this->text(implode("\n", $rows), true);
        }
        foreach ($this->x->query('.//a:blip/@r:embed', $tbl) ?: [] as $id) {
            $this->picture((string) $id->nodeValue);
        }
    }

    /** The words of a paragraph with their bold, italics, links and equations. */
    private function inline(DOMElement $p): string
    {
        $runs = []; // [style, text], so that neighbours with the same style join
        $add = static function (string $style, string $text) use (&$runs): void {
            $last = array_key_last($runs);
            if ($last !== null && $runs[$last][0] === $style) {
                $runs[$last][1] .= $text;
            } elseif ($text !== '') {
                $runs[] = [$style, $text];
            }
        };
        foreach ($p->childNodes as $c) {
            if (!$c instanceof DOMElement) {
                continue;
            }
            if ($c->localName === 'r') {
                $add($this->style($c), $this->runText($c));
            } elseif ($c->localName === 'hyperlink') {
                $words = trim((string) preg_replace('/[\[\]]/', '', $this->plainText($c)));
                $to = $this->links[$c->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id')] ?? '';
                $link = \SmartCircle\Support\NoteLink::resolve($to);
                $add('', $link !== null && $link['external'] && $words !== '' ? "[$words]($to)" : $words);
            } elseif (in_array($c->localName, ['ins', 'smartTag', 'sdt', 'sdtContent'], true)) {
                $add('', $this->inline($c));
            } elseif ($c->localName === 'oMath' || $c->localName === 'oMathPara') {
                $this->found['equations']++;
                $add('', $this->equation($c));
            }
        }
        $out = '';
        foreach ($runs as [$style, $text]) {
            $out .= $style === '' || trim($text) === '' ? $text : (string) preg_replace_callback('/^(\s*)(.*?)(\s*)$/su', static fn (array $m): string => $m[1] . match ($style) {
                'b' => '**' . $m[2] . '**',
                'i' => '*' . $m[2] . '*',
                'sub' => '_{' . $m[2] . '}',
                'sup' => '^{' . $m[2] . '}',
                default => $m[2],
            } . $m[3], $text);
        }

        return $out;
    }

    private function style(DOMElement $run): string
    {
        $vertical = $this->value('w:rPr/w:vertAlign', $run);
        $on = function (string $tag) use ($run): bool {
            $n = $this->x->query('w:rPr/w:' . $tag, $run);

            return $n !== false && $n->length > 0 && !in_array($this->value('w:rPr/w:' . $tag, $run), ['0', 'false', 'none'], true);
        };

        return match (true) {
            $vertical === 'subscript' => 'sub',
            $vertical === 'superscript' => 'sup',
            $on('b') => 'b',
            $on('i') => 'i',
            default => '',
        };
    }

    private function runText(DOMElement $run): string
    {
        $out = '';
        foreach ($run->childNodes as $c) {
            $out .= match ($c->localName) {
                't' => (string) $c->textContent,
                'tab' => ' ',
                'br', 'cr' => $c instanceof DOMElement && $c->getAttributeNS(self::W, 'type') === 'page' ? '' : "\n",
                'noBreakHyphen' => '-',
                default => '',
            };
        }

        return str_replace("\u{00A0}", ' ', $out);
    }

    private function plainText(DOMElement $node): string
    {
        $out = '';
        foreach ($this->x->query('.//w:t', $node) ?: [] as $t) {
            $out .= $t->textContent;
        }

        return $out;
    }

    /** Word's equations: fractions, powers, small letters and roots become markup, the rest is kept as it reads. */
    private function equation(DOMElement $node): string
    {
        $part = fn (string $name): string => trim(implode('', array_map(
            fn (DOMElement $e): string => $this->equation($e),
            array_filter(iterator_to_array($node->childNodes), static fn ($n): bool => $n instanceof DOMElement && $n->localName === $name)
        )));
        switch ($node->localName) {
            case 'f':
                return 'frac{' . $part('num') . '}{' . $part('den') . '}';
            case 'sSup':
                return $part('e') . '^{' . $part('sup') . '}';
            case 'sSub':
                return $part('e') . '_{' . $part('sub') . '}';
            case 'sSubSup':
                return $part('e') . '_{' . $part('sub') . '}^{' . $part('sup') . '}';
            case 'rad':
                return ($part('deg') !== '' ? '^{' . $part('deg') . '}' : '') . '√(' . $part('e') . ')';
            case 'd':
                return '(' . $part('e') . ')';
            case 't':
                return (string) $node->textContent;
        }
        $out = '';
        foreach ($node->childNodes as $c) {
            $out .= $c instanceof DOMElement && !str_ends_with((string) $c->localName, 'Pr') ? $this->equation($c) : '';
        }

        return $out;
    }

    private function listMark(string $num, int $level): string
    {
        $kind = $this->lists[$num][$level] ?? 'ul';
        $this->count[$num] = array_filter($this->count[$num] ?? [], static fn (int $l): bool => $l <= $level, ARRAY_FILTER_USE_KEY);
        $n = $this->count[$num][$level] = ($this->count[$num][$level] ?? 0) + 1;

        return str_repeat('   ', max(0, min(5, $level))) . match ($kind) {
            '1' => $n . '. ',
            'a' => chr(96 + min(26, $n)) . ') ',
            'A' => chr(64 + min(26, $n)) . ') ',
            'i' => NoteParser::toRoman($n) . ') ',
            'I' => strtoupper(NoteParser::toRoman($n)) . ') ',
            default => '- ',
        };
    }

    private function relations(): void
    {
        $doc = $this->xml('word/_rels/document.xml.rels');
        foreach ($doc?->documentElement->childNodes ?? [] as $r) {
            if ($r instanceof DOMElement) {
                $this->links[$r->getAttribute('Id')] = $r->getAttribute('Target');
            }
        }
    }

    private function numbering(): void
    {
        $doc = $this->xml('word/numbering.xml');
        if ($doc === null) {
            return;
        }
        $x = self::xpath($doc);
        $kinds = ['decimal' => '1', 'decimalZero' => '1', 'lowerLetter' => 'a', 'upperLetter' => 'A', 'lowerRoman' => 'i', 'upperRoman' => 'I'];
        $abstract = [];
        foreach ($x->query('//w:abstractNum') ?: [] as $a) {
            foreach ($x->query('w:lvl', $a) ?: [] as $l) {
                if ($a instanceof DOMElement && $l instanceof DOMElement) {
                    $abstract[$a->getAttributeNS(self::W, 'abstractNumId')][(int) $l->getAttributeNS(self::W, 'ilvl')] = $kinds[(string) $x->evaluate('string(w:numFmt/@w:val)', $l)] ?? 'ul';
                }
            }
        }
        foreach ($x->query('//w:num') ?: [] as $n) {
            if ($n instanceof DOMElement) {
                $this->lists[$n->getAttributeNS(self::W, 'numId')] = $abstract[(string) $x->evaluate('string(w:abstractNumId/@w:val)', $n)] ?? [];
            }
        }
    }

    private function styles(): void
    {
        $doc = $this->xml('word/styles.xml');
        if ($doc === null) {
            return;
        }
        $x = self::xpath($doc);
        foreach ($x->query('//w:style') ?: [] as $s) {
            $name = strtolower((string) $x->evaluate('string(w:name/@w:val)', $s));
            if ($s instanceof DOMElement && ($name === 'title' || preg_match('/^heading (\d)$/', $name, $m) === 1)) {
                $this->headings[$s->getAttributeNS(self::W, 'styleId')] = $name === 'title' ? 1 : (int) $m[1];
            }
        }
    }

    private function value(string $path, DOMElement $node): string
    {
        return (string) $this->x->evaluate("string($path/@w:val)", $node);
    }

    /** Headings and captions have no bold of their own. */
    private static function plain(string $text): string
    {
        return trim(str_replace(["\n", '**'], [' ', ''], $text));
    }

    private function xml(string $name): ?DOMDocument
    {
        $size = $this->zip->statName($name)['size'] ?? 0;
        if ($size === 0 || $size > self::MAX_XML) {
            return null;
        }
        $source = (string) $this->zip->getFromName($name);
        if (stripos($source, '<!DOCTYPE') !== false || stripos($source, '<!ENTITY') !== false) {
            return null; // Word never writes these; they are only used to attack readers
        }
        $doc = new DOMDocument();

        return @$doc->loadXML($source, LIBXML_NONET | LIBXML_COMPACT) ? $doc : null;
    }

    private static function xpath(DOMDocument $doc): DOMXPath
    {
        $x = new DOMXPath($doc);
        foreach (['w' => self::W, 'm' => 'http://schemas.openxmlformats.org/officeDocument/2006/math', 'a' => 'http://schemas.openxmlformats.org/drawingml/2006/main',
            'r' => 'http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'v' => 'urn:schemas-microsoft-com:vml'] as $p => $uri) {
            $x->registerNamespace($p, $uri);
        }

        return $x;
    }
}
