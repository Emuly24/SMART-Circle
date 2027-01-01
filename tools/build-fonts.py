#!/usr/bin/env python3
"""Makes the fonts of the PDF booklets: src/Support/Pdf/fonts/*.ttf and metrics.php.

Run only to change the letters a booklet can show. Needs: pip install fonttools brotli
  npm pack inter-ui@4.1.1     (Inter, SIL Open Font License: see public/assets/fonts/OFL.txt)
  DejaVuSans.ttf              (Ubuntu package fonts-dejavu-core: for symbols that Inter does not have)

  python3 tools/build-fonts.py <folder of inter-ui/web> <DejaVuSans.ttf>

Each font keeps only the letters of SETS and no composite letters or hints, so that PdfFont can leave out every letter a
booklet does not use with a few lines of PHP. metrics.php tells it the place and width of each letter.
"""
import os
import sys

from fontTools import subset
from fontTools.pens.recordingPen import DecomposingRecordingPen
from fontTools.pens.ttGlyphPen import TTGlyphPen
from fontTools.ttLib import TTFont

OUT = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'src', 'Support', 'Pdf', 'fonts')
LATIN = [*range(0x20, 0x7F), *range(0xA0, 0x180), *range(0x2010, 0x2028), *range(0x2030, 0x203B), 0x20AC, 0x2122]
SCIENCE = [*range(0x370, 0x400), 0x1E00, 0x1E01, 0x2070, 0x2071, *range(0x2074, 0x208F), *range(0x2100, 0x2150),
           *range(0x2150, 0x218A), *range(0x2190, 0x2200), *range(0x2200, 0x2300), *range(0x2300, 0x2308), *range(0x2460, 0x2474),
           *range(0x25A0, 0x2600), *range(0x2600, 0x2670), *range(0x2700, 0x2760), *range(0x27C0, 0x2800), 0x2A7D, 0x2A7E]


def build(name, source, codes):
    font = TTFont(source)
    options = subset.Options()
    options.layout_features = []
    options.hinting = False
    options.notdef_outline = True
    options.drop_tables += ['GSUB', 'GPOS', 'GDEF', 'DSIG', 'STAT', 'MATH', 'kern', 'name', 'post', 'OS/2', 'gasp', 'meta']
    os2 = font['OS/2']
    cap = getattr(os2, 'sCapHeight', 0) or 1493
    tool = subset.Subsetter(options)
    tool.populate(unicodes=codes)
    tool.subset(font)

    glyphs, glyf = font.getGlyphSet(), font['glyf']
    for g in font.getGlyphOrder():
        if glyf[g].isComposite():
            record = DecomposingRecordingPen(glyphs)
            glyphs[g].draw(record)
            pen = TTGlyphPen(None)
            record.replay(pen)
            glyf[g] = pen.glyph()
    for table in ('cvt ', 'fpgm', 'prep'):
        if table in font:
            del font[table]
    cmap, upem = font.getBestCmap(), font['head'].unitsPerEm
    del font['cmap']
    font.flavor = None
    path = os.path.join(OUT, name + '.ttf')
    font.save(path)

    def em(v):
        return round(v * 1000 / upem)
    head, hhea = font['head'], font['hhea']
    letters = {c: [font.getGlyphID(g), em(font['hmtx'][g][0])] for c, g in sorted(cmap.items())}
    print(name, len(letters), os.path.getsize(path))

    return "    '%s' => ['ascent' => %d, 'descent' => %d, 'cap' => %d, 'box' => [%d, %d, %d, %d], 'italic' => %d, 'missing' => %d, 'letters' => [%s]],\n" % (
        name, em(hhea.ascent), em(hhea.descent), em(cap), em(head.xMin), em(head.yMin), em(head.xMax), em(head.yMax),
        -9 if 'italic' in name else 0, em(font['hmtx'][font.getGlyphOrder()[0]][0]),
        ', '.join('%d => [%d, %d]' % (c, *v) for c, v in letters.items()))


def main():
    inter, dejavu = sys.argv[1:3]
    os.makedirs(OUT, exist_ok=True)
    have = set(TTFont(os.path.join(inter, 'Inter-Regular.woff2')).getBestCmap())
    rows = [build('regular', os.path.join(inter, 'Inter-Regular.woff2'), LATIN + SCIENCE),
            build('bold', os.path.join(inter, 'Inter-Bold.woff2'), LATIN + SCIENCE),
            build('italic', os.path.join(inter, 'Inter-Italic.woff2'), LATIN + SCIENCE),
            build('title', os.path.join(inter, '..', 'display', 'InterDisplay-Bold.woff2'), LATIN + SCIENCE),
            build('symbols', dejavu, [c for c in SCIENCE if c not in have])]
    with open(os.path.join(OUT, 'metrics.php'), 'w', encoding='utf-8') as f:
        f.write("<?php\n\ndeclare(strict_types=1);\n\n// Written by tools/build-fonts.py. letters: code point => [glyph, width]; all sizes in thousandths of the font size.\n\nreturn [\n" + ''.join(rows) + "];\n")


main()
