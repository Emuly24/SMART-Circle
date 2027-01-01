<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Story;

use SmartCircle\Application\Story\Scenes;

/** Draws one scene of the story (600 by 450): the place, the people, what they look at, and the card that comes in and goes on. */
final class Stage
{
    /** @param array<string, mixed> $scene one of Scenes::ALL; $people false: without the characters */
    public static function draw(array $scene, string $label, bool $people = true): string
    {
        $who = $scene['people'];
        $spots = match (count($who)) { 1 => [[88, 1.06, false]], 2 => [[86, 1.0, false], [514, 1.0, true]], 4 => [[46, .86, false], [134, .86, false], [466, .86, true], [554, .86, true]], default => [[86, 1.0, false], [552, .94, true], [466, .84, true]] };
        $out = '';
        foreach ($people ? array_reverse($who, true) : [] as $i => [$key, $pose, $mood]) {
            [$x, $scale, $flip] = $spots[$i];
            $out .= '<g class="a a-rise a0">' . Figures::person($key, $pose, $mood, $x, $i === 2 ? 366 : 380, $flip, $scale * .98) . '</g>';
        }
        $also = isset($scene['also']) ? self::card((string) $scene['also'], 30, 384, 'a a-in a0') : '';

        return '<svg class="stage" viewBox="0 0 600 450" role="img" aria-label="' . e($label) . '">' . self::place((string) $scene['place']) . $out
            . '<g class="a a-pop a0" ><g transform="translate(' . (count($who) === 1 ? 250 : 180) . ' 46)">' . Panels::draw((string) $scene['panel']) . '</g></g>'
            . '<path class="st-chain" d="M0 420H600"/><circle class="st-spark" cx="300" cy="420" r="6"/>' . $also . self::card((string) $scene['in'], 14, 392, 'a a-in a0') . self::card((string) $scene['out'], 406, 392, 'a a-out a7') . '</svg>';
    }


    /** One card alone, for the map. */
    public static function cardPicture(string $key): string
    {
        return '<svg class="stage-card" viewBox="0 0 184 56" aria-hidden="true">' . self::card($key, 2, 2) . '</svg>';
    }

    private static function card(string $key, float $x, float $y, string $class = ''): string
    {
        [$one, $two, $role, $sign] = Scenes::CARDS[$key];

        return "<g class=\"$class\"><g transform=\"translate($x $y)\"><rect width=\"180\" height=\"52\" rx=\"12\" class=\"st-card\"/><rect width=\"44\" height=\"52\" rx=\"12\" class=\"st-$role\"/><path class=\"st-$role\" d=\"M30 0h14v52H30Z\"/><g transform=\"translate(22 26)\">" . self::sign($sign) . '</g>'
            . '<text x="54" y="23" class="st-t st-b">' . e($one) . '</text><text x="54" y="41" class="st-t st-small">' . e($two) . '</text></g></g>';
    }

    private static function sign(string $sign): string
    {
        return '<path class="st-sign" d="' . match ($sign) {
            'tick' => 'M-8 1l6 7 11 -14',
            'letter' => 'M-10 -7h20v15h-20ZM-10 -7l10 9 10 -9',
            'book' => 'M0 -5q-5 -4 -11 -3v14q6 -1 11 3 5 -4 11 -3v-14q-6 -1 -11 3v14',
            'pen' => 'M-8 8l2 -6 11 -11 4 4 -11 11Z',
            'ask' => 'M-5 -4a5 5 0 1 1 7 5q-2 1 -2 4M0 9v.5',
            'play' => 'M-6 -8v16l13 -8Z',
            'home' => 'M-10 0l10 -9 10 9M-7 -2v10h14v-10',
            'link' => 'M-2 4l-3 3a5 5 0 0 1 -6 -6l4 -4a5 5 0 0 1 6 0M2 -4l3 -3a5 5 0 0 1 6 6l-4 4a5 5 0 0 1 -6 0M-3 3l6 -6',
            'pin' => 'M0 10v-7M-6 3h12l-3 -5v-6h-6v6Z',
            'star' => 'M0 -10l3 6 7 1 -5 5 1 7 -6 -3 -6 3 1 -7 -5 -5 7 -1Z',
            default => 'M-8 -10h11l5 5v15h-16ZM-4 -2h8M-4 3h8',
        } . '"/>';
    }

    private static function place(string $place): string
    {
        $sky = '<rect width="600" height="450" class="st-sky"/>';
        $ground = '<path class="st-ground" d="M0 356H600V450H0Z"/>';
        $wall = static fn (string $class): string => "<rect width=\"600\" height=\"450\" class=\"$class\"/><path class=\"st-floor\" d=\"M0 356H600V450H0Z\"/><path class=\"st-skirting\" d=\"M0 352H600v6H0Z\"/>";
        $hills = '<path class="st-hill-far" d="M0 300Q90 190 170 240 230 150 330 226 420 170 480 240 550 200 600 250V370H0Z"/><path class="st-hill" d="M0 330Q120 270 260 318T600 300V370H0Z"/>';
        $sun = '<circle cx="520" cy="70" r="30" class="st-sun"/>';
        $tree = static fn (int $x, int $y): string => "<path class=\"st-trunk\" d=\"M" . ($x - 5) . " {$y}q4 -40 0 -70h10q-4 30 0 70Z\"/><ellipse class=\"st-leaf\" cx=\"$x\" cy=\"" . ($y - 86) . '" rx="46" ry="24"/><ellipse class="st-leaf" cx="' . ($x + 14) . '" cy="' . ($y - 102) . '" rx="28" ry="16"/>';
        $window = static fn (int $x): string => "<g transform=\"translate($x 70)\"><rect width=\"84\" height=\"84\" rx=\"4\" class=\"st-frame\"/><rect x=\"6\" y=\"6\" width=\"72\" height=\"72\" class=\"st-sky\"/><path class=\"st-hill\" d=\"M6 60q30 -22 72 -6v24H6Z\"/><path class=\"st-frame-line\" d=\"M42 6v72M6 42h72\"/></g>";

        return match ($place) {
            'home' => $wall('st-wall-warm') . $window(16) . $window(500) . '<ellipse class="st-mat" cx="300" cy="420" rx="270" ry="36"/>',
            'class' => $wall('st-wall-cool') . '<rect x="6" y="70" width="150" height="96" rx="4" class="st-slateboard"/><path class="st-chalk" d="M22 96h60M22 114h90M22 132h44"/><rect x="452" y="70" width="140" height="96" rx="4" class="st-slateboard"/><path class="st-chalk" d="M470 104h84M470 126h50"/>',
            'office' => $wall('st-wall-cool') . $window(20) . '<path class="st-shelf" d="M466 84h120v8H466ZM466 146h120v8H466Z"/><path class="st-blue" d="M474 50h12v34h-12ZM534 112h12v34h-12Z"/><path class="st-amber" d="M488 56h10v28h-10ZM548 118h10v28h-10Z"/><path class="st-green" d="M500 46h14v38h-14ZM476 108h14v38h-14Z"/><path class="st-pink" d="M516 58h10v26h-10ZM492 116h10v30h-10Z"/>',
            'lab' => $wall('st-wall-cool') . '<path class="st-shelf" d="M10 130h130v8H10ZM460 130h130v8H460Z"/><path class="st-glass" d="M28 130l10 -24v-18h12v18l10 24ZM74 130v-40h16v40ZM108 130v-30h20v30ZM480 130v-40h16v40ZM512 130l10 -24v-18h12v18l10 24ZM560 130v-30h20v30Z"/><path class="st-amber" d="M34 128l5 -12h10l5 12ZM482 128v-18h12v18Z"/><path class="st-purple" d="M76 128v-22h12v22ZM518 128l5 -12h10l5 12Z"/>',
            'bus' => $sky . $sun . '<g class="st-pass">' . $hills . '</g><path class="st-road" d="M0 356H600V450H0Z"/><path class="st-road-line" d="M0 384H600"/><g class="st-bus"><rect x="6" y="160" width="222" height="196" rx="20" class="st-amber"/><rect x="24" y="180" width="128" height="86" rx="8" class="st-sky"/><rect x="164" y="180" width="48" height="176" rx="8" class="st-sky"/><path class="st-ink" d="M6 300h222v10H6Z"/><circle cx="62" cy="360" r="22" class="st-ink"/><circle cx="62" cy="360" r="8" class="st-slate"/><circle cx="188" cy="360" r="22" class="st-ink"/><circle cx="188" cy="360" r="8" class="st-slate"/></g>',
            'campus' => $sky . $sun . $hills . $ground . '<path class="st-wall-warm" d="M10 232h200v126H10ZM394 232h200v126H394Z"/><path class="st-roof" d="M0 234l110 -50 110 50ZM384 234l110 -50 110 50Z"/><path class="st-frame" d="M30 260h26v36H30ZM72 260h26v36H72ZM550 260h26v36H550Z"/>' . $tree(236, 360),
            default => $sky . $sun . $hills . $ground . '<path class="st-wall-warm" d="M12 280h110v78H12ZM480 284h104v74H480Z"/><path class="st-thatch" d="M-4 286q70 -66 142 0ZM468 290q66 -62 130 0Z"/><path class="st-ink2" d="M54 312h26v46H54ZM520 314h24v44H520Z"/>' . $tree(430, 358),
        };
    }
}
