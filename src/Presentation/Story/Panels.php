<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Story;

/**
 * What the people look at: small drawings of the real pages, in a box of 240 by 290.
 * Parts with the class a1 to a7 appear one after the other when the scene plays.
 */
final class Panels
{
    public static function draw(string $name): string
    {
        return in_array($name, ['draw', 'board'], true) ? self::{$name . '_'}() : self::$name();
    }

    /* ---------- Parts ---------- */

    private static function t(float $x, float $y, string $text, string $class = '', int $step = 0): string
    {
        return '<text x="' . $x . '" y="' . $y . '" class="st-t ' . $class . ($step > 0 ? " a a$step" : '') . '">' . e($text) . '</text>';
    }

    private static function box(float $x, float $y, float $w, float $h, string $class, string $in = '', int $step = 0, int $r = 10): string
    {
        return '<g' . ($step > 0 ? " class=\"a a$step\"" : '') . "><rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"$r\" class=\"$class\"/>$in</g>";
    }

    /** Grey lines that stand for text. @param list<int> $widths */
    private static function lines(float $x, float $y, array $widths, int $gap = 13): string
    {
        $d = '';
        foreach ($widths as $i => $w) {
            $d .= "M$x " . ($y + $i * $gap) . "h$w";
        }

        return "<path class=\"st-words\" d=\"$d\"/>";
    }

    private static function tick(float $x, float $y, int $step = 0, string $class = 'st-green'): string
    {
        return '<g' . ($step > 0 ? " class=\"a a-pop a$step\"" : '') . "><circle cx=\"$x\" cy=\"$y\" r=\"10\" class=\"$class\"/><path class=\"st-check\" d=\"M" . ($x - 4.5) . ' ' . $y . 'l3.5 4 6 -7.5"/></g>';
    }

    private static function lock(float $x, float $y): string
    {
        return "<g transform=\"translate($x $y)\"><path class=\"st-stroke\" d=\"M-5 -2v-4a5 5 0 0 1 10 0v4\"/><rect x=\"-8\" y=\"-2\" width=\"16\" height=\"12\" rx=\"3\" class=\"st-slate\"/></g>";
    }

    private static function button(float $x, float $y, float $w, string $label, int $step = 0, string $class = 'st-blue'): string
    {
        return self::box($x, $y, $w, 30, $class, self::t($x + $w / 2, $y + 20, $label, 'st-on st-mid st-b'), $step, 15);
    }

    /** A white page with a coloured head. */
    private static function page(string $title, string $in, string $class = 'st-blue'): string
    {
        return '<rect x="0" y="0" width="240" height="290" rx="16" class="st-paper"/><path class="' . $class . '" d="M0 16q0 -16 16 -16h208q16 0 16 16v24H0Z"/>' . self::t(16, 26, $title, 'st-on st-b') . $in;
    }

    private static function phone(string $title, string $in, string $class = 'st-blue'): string
    {
        return '<rect x="22" y="-6" width="196" height="302" rx="24" class="st-ink"/><rect x="31" y="6" width="178" height="278" rx="14" class="st-paper"/><path class="' . $class . '" d="M31 20q0 -14 14 -14h150q14 0 14 14v22H31Z"/>'
            . self::t(44, 30, $title, 'st-on st-b') . $in;
    }

    private static function board(string $in, string $foot = ''): string
    {
        return '<rect x="-14" y="6" width="268" height="250" rx="14" class="st-ink"/><rect x="-5" y="15" width="250" height="222" rx="8" class="st-sheet"/><circle cx="120" cy="247" r="3" class="st-slate"/>' . $in
            . ($foot === '' ? '' : self::box(20, 264, 200, 28, 'st-ink', self::t(120, 283, $foot, 'st-on st-mid'), 6, 14));
    }

    /** @param list<array{0: string, 1: string, 2?: string}> $rows text and sign (tick, lock, none), role */
    private static function rows(array $rows, float $y = 58, float $x = 14, float $w = 212, int $h = 38): string
    {
        $out = '';
        foreach ($rows as $i => $row) {
            $top = $y + $i * ($h + 8);
            $out .= self::box($x, $top, $w, $h, $row[1] === 'lock' ? 'st-mist' : 'st-' . ($row[2] ?? 'tint'), self::t($x + 12, $top + $h / 2 + 5, $row[0], $row[1] === 'lock' ? 'st-quiet' : '')
                . ($row[1] === 'lock' ? self::lock($x + $w - 20, $top + $h / 2 - 2) : ''), $i + 1)
                . ($row[1] === 'tick' ? self::tick($x + $w - 20, $top + $h / 2, $i + 3) : '');
        }

        return $out;
    }

    /* ---------- Applying ---------- */

    private static function form(): string
    {
        return self::phone('Apply', self::t(44, 64, 'Full name', 'st-quiet') . self::box(44, 71, 152, 26, 'st-field', self::t(52, 89, 'Alice', '', 1), 0, 6)
            . self::t(44, 116, 'Form', 'st-quiet') . self::box(44, 123, 34, 26, 'st-blue', self::t(61, 141, '1', 'st-on st-mid st-b'), 2, 13) . self::box(84, 123, 34, 26, 'st-field', self::t(101, 141, '2', 'st-mid'), 0, 13) . self::box(124, 123, 34, 26, 'st-field', self::t(141, 141, '3', 'st-mid'), 0, 13)
            . self::t(44, 170, 'Email (optional)', 'st-quiet') . self::box(44, 177, 152, 26, 'st-field', '', 0, 6)
            . self::t(44, 222, 'No email? We use', 'st-small', 3) . self::t(44, 237, 'your phone number.', 'st-small', 3) . self::button(44, 246, 152, 'Send', 4, 'st-greend'));
    }

    private static function quiz(): string
    {
        return self::page('Entry quiz', self::t(16, 62, 'Our class has covered', 'st-quiet') . self::box(14, 72, 100, 28, 'st-green-tint', self::t(24, 91, 'Standard 8'), 1, 14) . self::box(120, 72, 106, 28, 'st-green-tint', self::t(130, 91, 'Form 1: sets'), 2, 14)
            . self::t(16, 128, 'What is ¾ of 20 oranges?', 'st-b', 3)
            . self::box(14, 142, 212, 32, 'st-field', self::t(28, 163, '12'), 3) . self::box(14, 182, 212, 32, 'st-field', self::t(28, 203, '15'), 3) . self::box(14, 222, 212, 32, 'st-field', self::t(28, 243, '18'), 3)
            . self::box(14, 182, 212, 32, 'st-picked', self::t(28, 203, '15', 'st-b'), 5) . self::tick(206, 198, 5) . self::t(16, 278, 'Question 4 of 10', 'st-small'));
    }

    private static function quiz4(): string
    {
        return self::page('Entry quiz, Form 4', self::box(14, 54, 70, 28, 'st-green-tint', self::t(24, 73, 'Form 3'), 1, 14) . self::box(90, 54, 136, 28, 'st-green-tint', self::t(100, 73, 'Form 4, first part'), 2, 14)
            . self::t(16, 110, 'A ray enters glass.', 'st-b', 3) . self::t(16, 128, 'Which way does it bend?', 'st-b', 3)
            . '<path class="st-tint" d="M14 190h212v40H14Z"/><path class="st-dash" d="M120 142v92"/><path class="st-stroke-amber a a3" d="M70 142L120 190"/><path class="st-stroke-green st-draw a5" pathLength="1" d="M120 190L144 232"/>'
            . self::tick(212, 148, 6) . self::t(16, 262, 'A new quiz, not the old one', 'st-small', 6));
    }

    private static function mail(): string
    {
        return self::phone('Mail', self::box(40, 54, 160, 78, 'st-amber-tint', '<path class="st-amber" d="M40 64q0 -10 10 -10v78q-10 0 -10 -10Z"/>' . self::t(58, 76, 'Action needed', 'st-b') . self::t(58, 96, '2 applications') . self::t(58, 114, 'just arrived'), 1)
            . self::button(54, 144, 132, 'Open', 3) . self::box(40, 190, 74, 72, 'st-field', self::t(77, 213, 'Alice', 'st-mid st-b') . self::t(77, 231, 'Form 1', 'st-mid st-small') . self::t(77, 251, 'seat free', 'st-mid st-small st-go'), 4)
            . self::box(126, 190, 74, 72, 'st-field', self::t(163, 213, 'Tadala', 'st-mid st-b') . self::t(163, 231, 'Form 3', 'st-mid st-small') . self::t(163, 251, 'full', 'st-mid st-small'), 5), 'st-ink2');
    }

    private static function letter(): string
    {
        return self::page('SMART Circle', self::t(16, 68, 'Dear Alice,') . self::t(16, 92, 'You are admitted!', 'st-big st-go', 2) . self::lines(16, 110, [200, 180, 196, 120])
            . self::t(16, 184, 'Your setup code', 'st-quiet') . self::box(14, 192, 212, 42, 'st-blue-tint', self::t(120, 221, 'K7M2 9QRT', 'st-code st-mid'), 4) . '<path class="st-stroke" d="M18 268q14 -18 22 -4t20 -6 18 2"/>' . self::t(90, 270, 'Osman, tutor', 'st-small'), 'st-greend');
    }

    private static function chat(): string
    {
        return self::phone('Osman, SMART Circle', self::box(40, 54, 150, 118, 'st-green-tint', self::t(50, 75, 'Moni Amayi!') . self::t(50, 94, 'Alice walandiridwa') . self::t(50, 113, 'mu SMART Circle.') . self::t(50, 132, 'Ndi zaulere.') . self::t(50, 158, 'Tsimikizani apa ›', 'st-link'), 1)
            . self::box(56, 184, 144, 92, 'st-paper2', self::t(128, 205, 'Mumamudziwa Alice?', 'st-mid st-small st-b') . self::button(68, 214, 56, 'Inde') . self::button(132, 214, 56, 'Ayi', 0, 'st-slate'), 3) . self::tick(118, 216, 4) . self::t(128, 266, 'Zikomo!', 'st-mid st-go st-b', 5), 'st-greend');
    }

    /* ---------- Not admitted this time ---------- */

    private static function keep(): string
    {
        return self::page('Dear Tadala,', self::t(16, 62, 'There was no seat this time.') . self::t(16, 82, 'This stays open to you:', 'st-b', 1) . self::rows([['Free library', 'tick', 'green-tint'], ['English words', 'tick', 'green-tint'], ['Playground', 'tick', 'green-tint']], 96, 14, 212, 36)
            . self::button(14, 240, 212, 'Apply again next time', 6, 'st-blue'), 'st-amberd');
    }

    private static function shelf(): string
    {
        $book = static fn (int $x, int $y, string $c, string $t, int $s): string => "<g class=\"a a$s\"><rect x=\"$x\" y=\"$y\" width=\"62\" height=\"80\" rx=\"5\" class=\"$c\"/><path class=\"st-spine\" d=\"M" . ($x + 8) . ' ' . $y . 'v80"/>' . self::t($x + 35, $y + 46, $t, 'st-on st-mid st-small st-b') . '</g>';

        return self::page('Free library', $book(16, 56, 'sub-mathematics', 'Maths', 1) . $book(89, 56, 'sub-physics', 'Physics', 1) . $book(162, 56, 'sub-chemistry', 'Chem', 2) . $book(16, 146, 'sub-biology', 'Biology', 2) . $book(89, 146, 'sub-agriculture', 'Agric', 3) . $book(162, 146, 'sub-english', 'English', 3)
            . self::box(14, 240, 212, 36, 'st-green-tint', self::t(120, 263, 'No account needed', 'st-mid st-b st-go'), 5), 'st-greend');
    }

    /* ---------- The students ---------- */

    private static function login(): string
    {
        return self::phone('Set up the account', self::t(44, 68, 'Code from the letter', 'st-quiet') . self::box(44, 76, 152, 30, 'st-blue-tint', self::t(120, 97, 'K7M2 9QRT', 'st-code st-code--s st-mid', 1), 0, 6) . self::t(44, 130, 'Our own password', 'st-quiet') . self::box(44, 138, 152, 30, 'st-field', self::t(54, 160, '••••••••••', 'st-b', 2), 0, 6)
            . self::button(44, 180, 152, 'Start', 3, 'st-greend') . self::box(44, 222, 152, 50, 'st-mist', '<rect x="52" y="230" width="34" height="34" rx="9" class="st-blue"/><circle cx="69" cy="247" r="9" class="st-ring"/><circle cx="69" cy="247" r="3.5" class="st-amber"/>' . self::t(96, 244, 'On my', 'st-small') . self::t(96, 260, 'home screen', 'st-small'), 5));
    }

    private static function dash(): string
    {
        return self::page('Mwadzuka bwanji, Alice?', self::box(14, 54, 212, 66, 'st-blue-tint', self::t(28, 78, 'Go on with Fractions', 'st-b') . '<rect x="28" y="92" width="180" height="8" rx="4" class="st-paper"/><rect x="28" y="92" width="110" height="8" rx="4" class="st-green st-grow a3"/>', 1)
            . self::box(14, 130, 101, 60, 'st-amber-tint', self::t(26, 156, 'Quick 5', 'st-b') . self::t(26, 175, 'today', 'st-small'), 2) . self::box(125, 130, 101, 60, 'st-green-tint', self::t(137, 156, 'Feedback', 'st-b') . self::t(137, 175, '1 new', 'st-small'), 3)
            . self::box(14, 202, 212, 72, 'st-mist', self::t(28, 226, 'Why is this here?', 'st-link') . self::t(28, 246, 'You opened Fractions', 'st-small') . self::t(28, 262, 'yesterday evening.', 'st-small'), 5));
    }

    private static function topics(): string
    {
        return self::page('Our topics, Form 1', self::rows([['Fractions', 'tick', 'green-tint'], ['Integers', 'tick', 'green-tint'], ['Algebra', 'lock'], ['Angles', 'lock']], 54) . self::t(16, 258, 'Opens when your school', 'st-small', 6) . self::t(16, 274, 'has taught it', 'st-small', 6));
    }

    private static function player(): string
    {
        return '<rect x="-14" y="0" width="268" height="288" rx="14" class="st-ink"/><rect x="-5" y="9" width="250" height="176" rx="8" class="st-sheet"/>'
            . '<g class="a a1"><rect x="22" y="44" width="46" height="34" class="st-blue-tint2"/><rect x="68" y="44" width="46" height="34" class="st-blue-tint2"/><rect x="114" y="44" width="46" height="34" class="st-sheet"/><path class="st-stroke-blue" d="M22 44h138v34H22ZM68 44v34M114 44v34"/></g>' . self::t(178, 72, '²⁄₃', 'st-huge', 2)
            . self::t(22, 118, 'Three equal parts.', '', 2) . self::t(22, 140, 'Two are shaded.', '', 3) . '<g class="st-pointer a a3"><circle cx="92" cy="60" r="11" class="st-halo"/><circle cx="92" cy="60" r="4.5" class="st-amber"/></g>'
            . '<rect x="4" y="198" width="232" height="6" rx="3" class="st-slate"/><rect x="4" y="198" width="118" height="6" rx="3" class="st-amber st-grow a2"/><path class="st-marks" d="M52 195v12M150 195v12M196 195v12"/>' . self::t(4, 224, '04:12', 'st-on st-b') . self::t(236, 224, 'chapter 2', 'st-on st-end st-small')
            . self::box(4, 236, 232, 40, 'st-amber-tint', self::t(18, 261, 'Why must the parts be equal?'), 5);
    }

    private static function play(): string
    {
        $tile = static fn (int $x, int $y, string $c, string $t, int $s): string => self::box($x, $y, 102, 44, $c, self::t($x + 51, $y + 27, $t, 'st-mid st-b'), $s);

        return self::page('Playground', self::t(16, 62, 'Mathematics › Fractions › Part 2', 'st-small') . $tile(14, 76, 'st-blue-tint', 'Mastery', 1) . $tile(124, 76, 'st-green-tint', 'Match', 1) . $tile(14, 128, 'st-amber-tint', 'Trio', 2) . $tile(124, 128, 'st-pink-tint', 'Exam sprint', 2)
            . self::box(14, 188, 212, 86, 'st-mist', self::t(28, 212, '²⁄₃ + ¹⁄₆ = ?', 'st-b') . self::t(28, 234, 'Hint: make sixths first', 'st-link', 4) . self::t(28, 260, '⁵⁄₆', 'st-big st-go', 5) . '', 3) . self::tick(200, 252, 6));
    }

    private static function draw_(): string
    {
        return self::page('Our answer', '<rect x="14" y="52" width="212" height="86" rx="8" class="st-sheet st-edge"/><path class="st-rough a-fade" d="M27 66q60 -5 184 1 3 20 -1 32 -90 5 -184 0 -3 -20 1 -33M88 64q3 18 0 36M149 65q-3 18 1 34"/><g class="a a3"><rect x="28" y="66" width="122" height="34" class="st-blue-tint2"/><path class="st-stroke-blue" d="M28 66h183v34H28ZM89 66v34M150 66v34"/></g>' . self::t(28, 126, '²⁄₃ of the bar', 'st-small', 3)
            . '<rect x="14" y="146" width="102" height="92" rx="8" class="st-sheet st-edge"/><path class="st-stroke st-draw a3" pathLength="1" d="M42 176q7 14 0 30M42 176h62"/>' . self::t(26, 198, '7', '', 4) . self::t(52, 198, '91', '', 4) . self::t(52, 170, '13', 'st-go st-b', 5)
            . '<rect x="124" y="146" width="102" height="92" rx="8" class="st-sheet st-edge"/><path class="st-stroke a a3" d="M130 196h92M176 164q9 32 0 64 -9 -32 0 -64ZM140 196v-18m-4 5l4 -5 4 5"/><path class="st-stroke-amber st-draw a4" pathLength="1" d="M140 178h36L221 218M140 178L221 218"/>'
            . self::button(60, 248, 120, 'Insert', 6, 'st-greend'));
    }

    private static function marked(): string
    {
        return self::page('Alice’s answer', '<rect x="28" y="58" width="122" height="28" class="st-blue-tint2"/><path class="st-stroke-blue" d="M28 58h183v28H28ZM89 58v28M150 58v28"/>' . '<path class="st-stroke-green st-draw a1" pathLength="1" d="M24 52q96 -10 196 2 8 20 -4 38 -98 8 -192 -2 -8 -20 2 -40"/>'
            . self::button(14, 106, 64, 'Got it', 0, 'st-greend') . self::box(84, 106, 84, 30, 'st-amber', self::t(126, 126, 'Partly there', 'st-mid st-small st-b'), 2, 15) . self::box(174, 106, 52, 30, 'st-field', self::t(200, 126, 'Not yet', 'st-mid st-small'), 0, 15)
            . self::box(14, 148, 212, 58, 'st-green-tint', self::t(26, 170, 'Went well', 'st-b st-go') . self::t(26, 191, 'Equal parts. Clear bar.'), 3) . self::box(14, 214, 212, 58, 'st-amber-tint', self::t(26, 236, 'Next step', 'st-b') . self::t(26, 257, 'Name the shaded part.'), 5));
    }

    private static function recheck(): string
    {
        return self::page('Question 3', self::box(14, 54, 180, 52, 'st-blue-tint', self::t(26, 76, 'We wrote 4/6. Is that') . self::t(26, 94, 'not the same as 2/3?'), 1) . self::box(46, 118, 180, 70, 'st-green-tint', self::t(58, 140, 'Yes, it is! Well seen.') . self::t(58, 158, 'Both are the same size.') . self::t(58, 176, 'Maupo', 'st-small'), 3)
            . '<g class="a a5"><rect x="46" y="204" width="148" height="12" class="st-blue-tint2"/><rect x="46" y="222" width="148" height="12" class="st-blue-tint2"/><path class="st-stroke-blue" d="M46 204h148v12H46ZM120 204v12M46 222h148v12H46ZM83 222v12M120 222v12M157 222v12"/></g>' . self::box(14, 246, 212, 30, 'st-greend', self::t(120, 266, 'Changed to: Got it', 'st-on st-mid st-b'), 6, 15));
    }

    /* ---------- Tadala is stuck, and asks for help ---------- */

    private static function worries(): string
    {
        $row = static fn (int $y, string $c, string $subject, string $what, int $s): string => self::box(14, $y, 212, 60, 'st-mist', "<rect x=\"14\" y=\"$y\" width=\"8\" height=\"60\" rx=\"4\" class=\"$c\"/>" . self::t(34, $y + 24, $subject, 'st-b') . self::t(34, $y + 45, $what, 'st-hand'), $s)
            . '<g class="a a-pop a' . ($s + 3) . '"><circle cx="204" cy="' . ($y + 30) . '" r="13" class="st-amber"/>' . self::t(204, $y + 36, '?', 'st-big st-mid') . '</g>';

        return self::page('Still not clear', $row(54, 'sub-chemistry', 'Chemistry', '12 g = ? mol', 1) . $row(122, 'sub-mathematics', 'Mathematics', 'x² − 5x + 6 = 0', 2) . $row(190, 'sub-english', 'English', 'go, went, have …', 3) . self::t(16, 274, 'List for tonight', 'st-small'), 'st-ink2');
    }

    /** What SMART Circle wants for a student, with a small picture for each. */
    private static function reasons(): string
    {
        $row = static fn (int $y, string $tint, string $picture, string $one, string $two, int $s): string => '<g class="a a' . $s . '"><rect x="14" y="' . $y . '" width="212" height="62" rx="12" class="' . $tint . '"/><g transform="translate(46 ' . ($y + 31) . ')">' . $picture . '</g>' . self::t(82, $y + 27, $one, 'st-big') . self::t(82, $y + 47, $two, 'st-small') . '</g>';

        return self::page('Why we are here', $row(52, 'st-amber-tint', '<circle cx="0" cy="-5" r="14" class="st-amber"/><path class="st-ink" d="M-6 11h12v4h-12ZM-4 17h8v3h-8Z"/>', 'Understand it', 'not only remember it', 1)
            . $row(122, 'st-green-tint', '<path class="st-wood" d="M-3 2h6v20h-6Z"/><path class="st-greend" d="M0 4q-22 -2 -20 -22q20 0 20 22q0 -22 20 -22q2 20 -20 22Z"/>', 'Use it in life', 'farm, market, clinic', 2)
            . $row(192, 'st-blue-tint', '<circle cx="-11" cy="-9" r="8" class="st-blue"/><path class="st-blue" d="M-23 17q0 -16 12 -16t12 16Z"/><circle cx="12" cy="-7" r="7" class="st-greend"/><path class="st-greend" d="M2 17q0 -14 10 -14t11 14Z"/>', 'Help others', 'share what you know', 3)
            . self::t(120, 277, 'School is more than exams', 'st-mid st-b st-go', 4), 'st-greend');
    }

    /** The circle itself: who belongs to it. */
    private static function circle(): string
    {
        $who = ['Students' => [120, 74, 'st-blue'], 'Guardians' => [190, 126, 'st-amberd'], 'Teachers' => [164, 200, 'st-greend'], 'Schools' => [76, 200, 'st-purple'], 'Volunteers' => [50, 126, 'st-pink']];
        $out = '<path class="st-stroke-green st-thick st-draw a1" pathLength="1" d="M120 76a70 70 0 1 1 -.1 0"/><circle cx="120" cy="146" r="33" class="st-blue"/><circle cx="120" cy="146" r="19" class="st-paper"/><circle cx="120" cy="146" r="9" class="st-amber"/>';
        $i = 0;
        foreach ($who as $name => [$x, $y, $class]) {
            $i++;
            $out .= '<g class="a a-pop a' . $i . '"><rect x="' . ($x - 44) . '" y="' . ($y - 14) . '" width="88" height="28" rx="14" class="' . $class . '"/>' . self::t($x, $y + 5, $name, 'st-on st-mid st-b') . '</g>';
        }

        return self::page('Who we are', $out . self::box(14, 232, 212, 46, 'st-green-tint', self::t(120, 251, 'Form 1 to Form 4', 'st-mid st-b') . self::t(120, 269, 'Free, always', 'st-mid st-b st-go'), 6, 12));
    }

    /** @param list<array{0: string, 1: string, 2: string}> $people name, role, what this person does */
    private static function roles(string $title, array $people, string $class): string
    {
        $high = count($people) > 3 ? 50 : 66;
        $out = '';
        foreach ($people as $i => [$name, $role, $does]) {
            $y = 52 + $i * ($high + 8);
            $tint = ['st-amber-tint', 'st-green-tint', 'st-blue-tint', 'st-tint'][$i];
            $out .= '<g class="a a' . ($i + 1) . '"><rect x="14" y="' . $y . '" width="212" height="' . $high . '" rx="12" class="' . $tint . '"/>' . self::t(28, $y + 21, $name, 'st-b') . self::t(28, $y + 39, $role, $does === '' ? 'st-small' : 'st-small st-b') . ($does === '' ? '' : self::t(28, $y + 56, $does, 'st-small')) . '</g>';
        }

        return self::page($title, $out, $class);
    }

    private static function role_learn(): string
    {
        return self::roles('We learn', [['Alice', 'Student, Form 1', ''], ['Tadala', 'Student, Form 3', ''], ['Amayi', 'Alice’s mother', ''], ['Abambo', 'Alice’s father', '']], 'st-blue');
    }

    private static function role_teach(): string
    {
        return self::roles('We teach', [['Osman', 'Our tutor', 'reads every application'], ['Maupo', 'Maths and Physics', 'teaches and marks'], ['Taina', 'Chemistry', 'teaches and marks']], 'st-greend');
    }

    private static function role_check(): string
    {
        return self::roles('We check', [['Mrs. Sokoloku', 'Biology teacher', 'checks our notes'], ['Mr. Kanthuzi', 'English teacher', 'checks our notes'], ['Mphatso', 'Head teacher', 'sees the whole school']], 'st-amberd');
    }

    private static function role_guide(): string
    {
        return self::roles('We show the road', [['Esau', 'After Form 4', 'helps with college forms'], ['Tasneem', 'After Form 4', 'NCHE and the loans board'], ['Angella', 'Medical imaging, year 1', 'keeps others going']], 'st-greend');
    }

    private static function found(): string
    {
        return self::phone('A shared link', self::box(40, 54, 160, 96, 'st-blue', '<circle cx="120" cy="88" r="20" class="st-ring"/><circle cx="120" cy="88" r="7" class="st-amber"/>' . self::t(120, 136, 'SMART Circle', 'st-on st-mid st-b'), 1, 12)
            . self::t(44, 176, 'Free lessons', 'st-b', 2) . self::tick(188, 171, 2) . self::t(44, 204, 'Ask a tutor', 'st-b', 3) . self::tick(188, 199, 3) . self::button(44, 226, 152, 'See how it works', 5, 'st-greend'));
    }

    private static function try_one(): string
    {
        return self::page('Electrolysis, question 1', self::t(16, 64, 'How many moles are in', 'st-b') . self::t(16, 82, '12 g of magnesium?', 'st-b') . self::t(16, 100, '(1 mol Mg = 24 g)', 'st-small') . self::box(14, 110, 212, 40, 'st-field', self::t(28, 136, '12 × 24 = 288', 'st-hand st-big', 1))
            . self::box(14, 160, 78, 30, 'st-amber', self::t(53, 180, 'Not yet', 'st-mid st-b'), 3, 15) . self::box(14, 200, 212, 74, 'st-amber-tint', self::t(26, 222, 'Next step', 'st-b') . self::t(26, 242, 'Is 12 g more or less') . self::t(26, 261, 'than one mole?'), 5));
    }

    private static function ask(): string
    {
        return self::phone('Ask for this topic', self::box(40, 52, 160, 40, 'st-green-tint', self::t(52, 69, 'Electrolysis', 'st-b') . self::t(52, 85, 'taught at school', 'st-small') . '', 1) . self::tick(184, 72, 2)
            . self::t(44, 112, 'Where do you get lost?', 'st-quiet') . self::box(40, 120, 160, 78, 'st-field', self::t(50, 142, 'We get lost when', 'st-hand', 3) . self::t(50, 162, 'grams become', 'st-hand', 3) . self::t(50, 182, 'moles.', 'st-hand', 4), 0, 6)
            . self::button(44, 208, 152, 'Ask for help', 5, 'st-greend') . self::t(120, 268, 'Sent to the tutor', 'st-mid st-go st-b', 6));
    }

    private static function moles(): string
    {
        $dot = static fn (int $x, int $y): string => "<circle cx=\"$x\" cy=\"$y\" r=\"8\" class=\"st-amber\"/>";
        $eggs = '';
        for ($i = 0; $i < 12; $i++) {
            $eggs .= $dot(22 + ($i % 6) * 18, 62 + intdiv($i, 6) * 19);
        }

        return self::board(self::t(14, 42, '1 dozen = 12', 'st-b', 1) . '<g class="a a1">' . $eggs . '</g>' . self::t(140, 42, '1 mole Mg', 'st-b', 2) . '<g class="a a2"><path class="st-slate" d="M142 86h84l-8 12h-68Z"/><path class="st-blue-tint2" d="M160 86l6 -26h36l6 26Z"/></g>' . self::t(184, 80, '24 g', 'st-mid st-b', 2)
            . '<path class="st-edge" d="M8 112h224"/>' . self::t(14, 142, 'moles = grams ÷ 24', 'st-hand st-big', 3) . self::t(14, 176, '12 g ÷ 24 g = 0.5 mol', 'st-b', 4) . '<path class="st-stroke-green st-draw a5" pathLength="1" d="M108 183q40 6 84 0"/><g class="a a6"><rect x="10" y="192" width="220" height="36" rx="8" class="st-green-tint"/>' . self::t(120, 215, 'In real life: fertiliser, medicine', 'st-mid st-small st-b') . '</g>', 'Grams to moles');
    }

    private static function solved(): string
    {
        return self::page('Electrolysis, question 1', self::t(16, 64, '12 g of magnesium', 'st-b') . self::box(14, 74, 212, 40, 'st-field', self::t(28, 100, '12 ÷ 24 = 0.5 mol', 'st-hand st-big', 1)) . self::box(14, 124, 212, 62, 'st-greend', self::t(120, 164, 'Got it!', 'st-on st-mid st-huge'), 3)
            . self::t(16, 212, 'Chemistry: moles', '', 4) . self::tick(210, 207, 4) . self::t(16, 240, 'Maths: quadratics', '', 5) . self::tick(210, 235, 5) . self::t(16, 268, 'English: tenses', '', 6) . self::tick(210, 263, 6), 'st-greend');
    }

    private static function proud(): string
    {
        return self::board(self::t(14, 46, 'Moles, by Tadala', 'st-big st-b', 1) . self::t(14, 84, '24 g  →  1 mol', 'st-hand st-big', 2) . self::t(14, 116, '12 g  →  0.5 mol', 'st-hand st-big', 3) . self::t(14, 148, '48 g  →  2 mol', 'st-hand st-big', 4) . self::tick(196, 110, 4) . self::tick(196, 142, 5) . self::tick(196, 78, 3)
            . '<g class="a a-pop a6"><path class="st-amber" d="M50 168l8 16 18 2 -13 13 3 18 -16 -8 -16 8 3 -18 -13 -13 18 -2Z"/></g>' . self::t(92, 200, 'Ask, try, explain.', 'st-b', 6));
    }

    /* ---------- English, and no internet ---------- */

    private static function offline(): string
    {
        return self::phone('Fractions', self::box(40, 52, 160, 26, 'st-amber-tint', self::t(120, 70, 'No internet · still working', 'st-mid st-small'), 1, 13) . self::t(44, 104, 'Equal parts', 'st-b') . self::lines(44, 118, [150, 138, 146, 90]) . '<path class="st-stroke-blue" d="M44 172h150v26H44ZM94 172v26M144 172v26"/><rect x="44" y="172" width="100" height="26" class="st-blue-tint2"/>'
            . self::box(40, 212, 160, 30, 'st-field', self::t(52, 232, 'Waiting to send: 1'), 3, 15) . self::box(40, 212, 160, 30, 'st-greend', self::t(120, 232, 'Sent', 'st-on st-mid st-b'), 6, 15) . self::t(44, 266, 'Saved on this phone', 'st-small'));
    }

    private static function english(): string
    {
        return self::page('English words', self::box(14, 54, 212, 30, 'st-field', self::t(28, 74, 'Search 5,000 entries', 'st-quiet'), 0, 15) . self::box(14, 94, 66, 28, 'st-pink', self::t(47, 113, 'Idioms', 'st-on st-mid st-small st-b'), 1, 14) . self::box(86, 94, 62, 28, 'st-pink-tint', self::t(117, 113, 'Tenses', 'st-mid st-small'), 1, 14) . self::box(154, 94, 72, 28, 'st-pink-tint', self::t(190, 113, 'Tags', 'st-mid st-small'), 1, 14)
            . self::box(14, 134, 212, 74, 'st-mist', self::t(28, 158, 'a piece of cake', 'st-b') . self::t(28, 178, 'something very easy') . self::t(28, 197, '“The test was a piece of cake.”', 'st-small'), 2) . '<rect x="14" y="224" width="212" height="8" rx="4" class="st-line"/><rect x="14" y="224" width="212" height="8" rx="4" class="st-green st-grow a4"/>' . self::button(40, 244, 160, 'Practise these 20', 5, 'st-pink'), 'st-pink');
    }

    private static function studio(): string
    {
        return self::page('A letter to a friend', self::rows([['Address and date', 'tick', 'green-tint'], ['Greeting', 'tick', 'green-tint']], 54, 14, 212, 30) . self::box(14, 130, 212, 92, 'st-sheet st-edge', self::t(26, 152, 'Body', 'st-b') . self::t(26, 174, 'I am writing to tell you', 'st-hand', 2) . self::t(26, 192, 'about my new lessons.', 'st-hand', 3) . self::t(26, 211, 'Example ›', 'st-link'), 0)
            . self::t(16, 244, '84 words · saved on this phone', 'st-small') . self::button(14, 252, 212, 'Send for marking', 5, 'st-pink'), 'st-pink');
    }

    /* ---------- The tutor and the board ---------- */

    private static function queue(): string
    {
        return self::page('Good evening, Osman', self::rows([['Re-check: Alice', 'tick', 'amber-tint'], ['Guardian replied', 'tick', 'amber-tint'], ['Letter to mark', 'none', 'tint']], 54) . self::box(14, 200, 212, 74, 'st-mist', self::t(28, 224, 'Most used this week', 'st-quiet') . self::t(28, 246, 'Marking · Recording', 'st-b') . self::t(28, 264, 'Move or hide any card', 'st-small'), 5));
    }

    private static function checklist(): string
    {
        return self::page('Publish as a booklet', self::rows([['Title', 'tick'], ['About', 'tick'], ['You will learn', 'tick']], 52, 14, 138, 40)
            . '<g class="a a5"><rect x="164" y="60" width="62" height="86" rx="4" class="st-blue"/><circle cx="195" cy="92" r="13" class="st-ring"/><circle cx="195" cy="92" r="4" class="st-amber"/><path class="st-words st-words--on" d="M176 120h38M182 130h26"/></g><g class="a a6">' . self::qr(168, 158) . '</g>'
            . self::button(14, 216, 212, 'Publish', 6, 'st-greend') . self::t(16, 270, 'PDF and print, colour or grey', 'st-small'));
    }

    private static function qr(int $x, int $y): string
    {
        return "<path class=\"st-ink\" d=\"M$x {$y}h16v16h-16ZM" . ($x + 34) . " {$y}h16v16h-16ZM$x " . ($y + 30) . 'h16v16h-16ZM' . ($x + 22) . ' ' . $y . 'h6v10h-6ZM' . ($x + 22) . ' ' . ($y + 18) . 'h12v6h-12ZM' . ($x + 38) . ' ' . ($y + 24) . 'h12v8h-12ZM' . ($x + 24) . ' ' . ($y + 34) . 'h8v12h-8ZM' . ($x + 38) . ' ' . ($y + 38) . 'h6v8h-6Z"/>';
    }

    private static function board_(): string
    {
        return self::board('<path class="st-rough a-fade" d="M24 150q60 4 122 -3 -2 -60 3 -108 -66 50 -126 112"/><path class="st-stroke-blue st-thick st-draw a2" pathLength="1" d="M24 150H146V40Z"/><path class="st-stroke a a3" d="M134 150v-12h12"/><path class="st-stroke-amber a a3" d="M52 150q0 -14 -8 -20"/>' . self::t(60, 142, '42°', 'st-b', 3) . self::t(154, 100, 'h', 'st-hand st-big', 3) . self::t(66, 172, '20 m', 'st-hand', 3)
            . self::t(14, 210, 'tan 42° = h ÷ 20', 'st-hand st-big', 4) . '<g class="a a5">' . self::t(188, 48, 'π', 'st-big st-mid') . self::t(222, 48, 'θ', 'st-big st-mid') . self::t(188, 84, 'x²', 'st-big st-mid') . self::t(222, 84, '√', 'st-big st-mid') . self::t(188, 122, '∫', 'st-big st-mid') . self::t(222, 122, '½', 'st-big st-mid') . '</g>', 'Shape recognised');
    }

    private static function balance(): string
    {
        $atom = static fn (int $x, int $y, string $c): string => "<circle cx=\"$x\" cy=\"$y\" r=\"9\" class=\"$c\"/>";

        return self::board(self::t(120, 60, '2H₂ + O₂ → 2H₂O', 'st-big st-mid st-b', 1) . '<g class="a a2">' . $atom(24, 100, 'st-blue') . $atom(40, 100, 'st-blue') . $atom(24, 126, 'st-blue') . $atom(40, 126, 'st-blue') . $atom(74, 113, 'st-amber') . $atom(91, 113, 'st-amber') . '</g><path class="st-stroke a a3" d="M112 113h22m-6 -5l6 5 -6 5"/><g class="a a4">'
            . $atom(158, 100, 'st-amber') . $atom(146, 112, 'st-blue') . $atom(170, 112, 'st-blue') . $atom(208, 100, 'st-amber') . $atom(196, 112, 'st-blue') . $atom(220, 112, 'st-blue') . '</g>'
            . self::box(10, 150, 104, 66, 'st-tint', self::t(62, 176, 'H 4', 'st-mid st-b') . self::t(62, 200, 'O 2', 'st-mid st-b'), 3) . self::box(126, 150, 104, 66, 'st-tint', self::t(178, 176, 'H 4', 'st-mid st-b') . self::t(178, 200, 'O 2', 'st-mid st-b'), 4) . self::tick(120, 183, 5), 'Balanced');
    }

    private static function add(): string
    {
        return self::board(self::t(14, 48, 'Photosynthesis', 'st-big st-b') . self::t(14, 76, 'light + water + CO₂', 'st-hand') . self::t(14, 96, '→ sugar + oxygen', 'st-hand')
            . '<g class="a a-slide a3"><rect x="76" y="108" width="160" height="116" rx="8" class="st-paper st-edge"/><path class="st-greend" d="M76 116q0 -8 8 -8h144q8 0 8 8v14H76Z"/>' . self::t(86, 125, 'Our notes', 'st-on st-small st-b') . '<path class="st-green" d="M150 206q-46 -10 -40 -60 46 4 44 56ZM158 206q40 -8 40 -48 -38 0 -42 44Z"/><path class="st-stroke-green" d="M154 220v-26"/></g>'
            . '<g class="st-pointer a a5"><circle cx="128" cy="172" r="12" class="st-halo"/><circle cx="128" cy="172" r="5" class="st-amber"/></g><g class="a a1"><circle cx="222" cy="36" r="6" class="st-red"/></g>', 'Same part, no gap');
    }

    /* ---------- Team, partners, head teacher ---------- */

    private static function team(): string
    {
        return self::page('Team agreement', self::lines(16, 62, [206, 190, 200]) . '<path class="st-stroke-blue st-draw a1" pathLength="1" d="M20 126q16 -26 26 -6t24 -8 22 4 20 -8"/><path class="st-edge" d="M16 136h120"/>' . self::tick(206, 118, 2)
            . self::t(16, 166, 'Maupo', 'st-b') . self::box(70, 150, 62, 24, 'sub-mathematics', self::t(101, 167, 'Maths', 'st-on st-mid st-small st-b'), 3, 12) . self::box(138, 150, 66, 24, 'sub-physics', self::t(171, 167, 'Physics', 'st-on st-mid st-small st-b'), 3, 12)
            . self::t(16, 202, 'Taina', 'st-b') . self::box(70, 186, 84, 24, 'sub-chemistry', self::t(112, 203, 'Chemistry', 'st-on st-mid st-small st-b'), 4, 12) . self::box(14, 228, 212, 46, 'st-mist', self::t(28, 248, 'Other subjects', 'st-quiet') . self::t(28, 265, 'not shown to them', 'st-small') . self::lock(206, 250), 5));
    }

    private static function review(): string
    {
        return self::page('Notes: the cell', '<ellipse cx="74" cy="96" rx="54" ry="36" class="st-green-tint st-edge"/><circle cx="66" cy="94" r="12" class="st-green"/><path class="st-stroke" d="M78 92L142 78"/>' . self::t(146, 82, 'nucleus', 'st-small') . self::box(14, 144, 212, 52, 'st-amber-tint', self::t(26, 165, 'Add the cell wall, please.') . self::t(26, 184, 'Mrs. Sokoloku', 'st-small'), 2)
            . self::box(14, 204, 212, 28, 'st-blue-tint', self::t(26, 223, '+ Suggest a syllabus topic', 'st-link'), 3, 14) . self::box(14, 240, 212, 36, 'st-greend', self::t(120, 263, 'Approved by Mrs. Sokoloku', 'st-on st-mid st-small st-b'), 5, 18), 'st-greend');
    }

    private static function ticks(): string
    {
        return self::page('Topics taught', self::t(16, 62, 'English, Form 1 East', 'st-quiet') . self::rows([['Parts of speech', 'tick', 'green-tint'], ['Tenses', 'tick', 'green-tint'], ['Direct speech', 'none']], 72, 14, 212, 34) . self::box(14, 204, 212, 70, 'st-mist', self::t(28, 226, 'My class', 'st-b') . '<rect x="28" y="238" width="180" height="8" rx="4" class="st-line"/><rect x="28" y="238" width="120" height="8" rx="4" class="st-green st-grow a5"/>' . self::t(28, 264, 'Progress to read, not change', 'st-small'), 5), 'st-pink');
    }

    private static function guest(): string
    {
        return self::page('Food tests', self::box(154, 50, 72, 26, 'st-amber', self::t(190, 68, 'Guest', 'st-mid st-b'), 2, 13) . self::t(16, 69, 'Mrs. Sokoloku', 'st-b') . self::rack(150) . self::box(14, 206, 212, 30, 'st-amber-tint', self::t(120, 226, 'Waits for the tutor', 'st-mid'), 3, 15) . self::box(14, 206, 212, 30, 'st-greend', self::t(120, 226, 'Published by Osman', 'st-on st-mid st-b'), 6, 15) . self::t(16, 264, 'Asked for by Form 4', 'st-small'), 'st-greend');
    }

    private static function rack(int $y): string
    {
        $tube = static fn (int $x, string $c, int $s): string => "<path class=\"st-glass\" d=\"M" . ($x - 10) . ' ' . ($y - 52) . "h20v66a10 10 0 0 1 -20 0Z\"/><path class=\"$c a a$s\" d=\"M" . ($x - 8) . ' ' . ($y - 20) . 'h16v34a8 8 0 0 1 -16 0Z"/>';

        return $tube(60, 'st-amber', 1) . $tube(104, 'st-ink2', 3) . $tube(148, 'st-purple', 4) . $tube(192, 'st-orange', 5) . '<path class="st-wood" d="M34 ' . ($y - 4) . 'h180v10H34Z"/>';
    }

    private static function practical(): string
    {
        return self::page('Our practical', self::rack(112) . self::rows([['Starch: blue-black', 'tick', 'tint'], ['Protein: purple', 'tick', 'tint'], ['Sugar: orange', 'tick', 'tint']], 142, 14, 212, 36), 'st-greend');
    }

    private static function school(): string
    {
        $bar = static fn (int $i, int $h, string $c): string => '<rect x="' . (28 + $i * 50) . '" y="' . (164 - $h) . "\" width=\"30\" height=\"$h\" rx=\"4\" class=\"$c st-rise a" . ($i + 1) . '"/>' . self::t(43 + $i * 50, 182, 'F' . ($i + 1), 'st-mid st-small');

        return self::page('Our school', self::t(16, 62, 'Topics practised', 'st-quiet') . $bar(0, 52, 'st-blue') . $bar(1, 74, 'st-blue') . $bar(2, 40, 'st-blue') . $bar(3, 88, 'st-blue') . '<path class="st-edge" d="M16 164h208"/>' . self::box(14, 194, 212, 44, 'st-amber-tint', self::t(28, 212, 'What we need from the school', 'st-small st-b') . self::t(28, 229, 'A quiet room on Tuesdays', 'st-small'), 5) . self::button(14, 246, 212, 'Print the summary', 6), 'st-ink2');
    }

    private static function safe(): string
    {
        return self::page('Community', self::box(14, 54, 196, 40, 'st-tint', self::t(26, 79, 'How do you revise sets?'), 1) . self::box(14, 104, 212, 52, 'st-mist', self::t(28, 126, 'Message removed', 'st-quiet st-b') . self::t(28, 144, 'Reason: unkind words', 'st-small'), 3) . '<g class="a a4"><path class="st-greend" d="M120 172q26 14 46 12 2 50 -46 74 -48 -24 -46 -74 20 2 46 -12Z"/><path class="st-check st-check--big" d="M102 212l13 14 24 -28"/></g>' . self::t(120, 278, 'No strangers. No adverts.', 'st-mid st-small', 5));
    }

    /* ---------- After Form 4 ---------- */

    private static function steps(): string
    {
        return self::page('Applications', self::rows([['College form', 'tick', 'green-tint'], ['Certificates copied', 'tick', 'green-tint'], ['NCHE', 'tick', 'green-tint'], ['Loans board', 'none', 'amber-tint']], 54) . self::t(16, 258, 'Done by you,', 'st-small', 6) . self::t(16, 274, 'checked by the tutor', 'st-small', 6));
    }

    private static function stages(): string
    {
        $out = '<path class="st-line-path" d="M34 72V244"/><path class="st-stroke-green st-thick st-draw a2" pathLength="1" d="M34 72V244"/>';
        foreach (['Preparing', 'Submitted', 'Waiting', 'Admitted', 'Settled in'] as $i => $s) {
            $out .= self::tick(34, 72 + $i * 43, $i + 1) . self::t(58, 77 + $i * 43, $s, $i === 4 ? 'st-big st-go' : '');
        }

        return self::page('Where Angella is', $out . self::t(58, 268, 'may now advise others', 'st-small', 6), 'st-greend');
    }

    private static function guide(): string
    {
        return self::page('How to apply', self::box(14, 52, 190, 36, 'st-blue-tint', self::t(26, 75, 'Where do I get the form?'), 1) . '<g class="a a3"><rect x="14" y="100" width="212" height="174" rx="10" class="st-amber-tint"/><path class="st-red" d="M196 92a9 9 0 1 1 10 10l-8 12 -2 -14Z"/></g>'
            . self::t(28, 124, '1  Choose a programme', '', 3) . self::t(28, 148, '2  Get the official form', '', 4) . self::t(28, 172, '3  Copy your certificates', '', 4) . self::t(28, 196, '4  Loans board: by the date', '', 5) . '<path class="st-edge" d="M28 212h184"/>' . self::t(28, 234, 'Esau and Tasneem', 'st-b', 5) . self::t(28, 254, 'Checked by Osman', 'st-small', 6));
    }

    /** Angella's road in three pictures: the lamp and the book, the lesson to replay, the X-ray picture of a first-year student in medical imaging. */
    private static function story(): string
    {
        $row = static fn (int $y, string $tint, string $picture, string $one, string $two, int $s): string => '<g class="a a' . $s . '"><rect x="14" y="' . $y . '" width="212" height="70" rx="12" class="' . $tint . '"/><g transform="translate(50 ' . ($y + 35) . ')">' . $picture . '</g>' . self::t(92, $y + 30, $one, 'st-b') . self::t(92, $y + 50, $two, 'st-small') . '</g>';

        return self::page('Angella’s story', '<path class="st-line-path" d="M50 110V234"/>'
            . $row(50, 'st-amber-tint', '<circle cx="-10" cy="-6" r="19" class="st-halo"/><path class="st-slate" d="M-20 18h20l-3 -8h-14Z"/><path class="st-glass" d="M-17 10q-6 -18 3 -30h8q9 12 3 30Z"/><path class="st-amber" d="M-10 8q-7 -7 0 -19q7 12 0 19Z"/><path class="st-blue" d="M4 8h26v10H4Z"/><path class="st-paper" d="M7 10.5h23v5H7Z"/>', 'Where we started', 'one lamp, one book', 1)
            . $row(128, 'st-blue-tint', '<rect x="-15" y="-27" width="30" height="54" rx="6" class="st-ink"/><rect x="-11" y="-21" width="22" height="41" rx="2" class="st-paper"/><path class="st-stroke-green" d="M7 -4a8 8 0 1 0 1 6"/><path class="st-greend" d="M11 -9v9h-9ZM-3 -3v8l7 -4Z"/>', 'What helped us', 'lessons to replay', 2)
            . $row(206, 'st-green-tint', '<rect x="-25" y="-27" width="50" height="54" rx="6" class="st-ink"/><rect x="-2" y="-20" width="4" height="40" rx="2" class="st-paper"/>' . implode('', array_map(static fn (int $q): string => '<path class="st-paper" d="M-4 ' . $q . 'q-15 -1 -15 11h3q1 -8 12 -7ZM4 ' . $q . 'q15 -1 15 11h-3q-1 -8 -12 -7Z"/>', [-17, -6, 5])), 'Today', 'medical imaging', 3)
            . '<path class="st-amber a a-pop a4" d="M214 196l5 11 12 1 -9 8 3 12 -11 -6 -11 6 3 -12 -9 -8 12 -1Z"/>', 'st-greend');
    }

    private static function share(): string
    {
        return self::phone('Share', self::box(40, 54, 160, 110, 'st-blue', '<circle cx="120" cy="96" r="24" class="st-ring"/><circle cx="120" cy="96" r="8" class="st-amber"/>' . self::t(120, 148, 'See the tour', 'st-on st-mid st-b'), 1, 12) . self::box(40, 174, 160, 30, 'st-greend', self::t(120, 194, 'Send by WhatsApp', 'st-on st-mid st-small st-b'), 3, 15) . '<g class="a a5">' . self::qr(95, 218) . '</g>');
    }
}
