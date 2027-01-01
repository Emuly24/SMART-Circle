<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Story;

use SmartCircle\Application\Story\Cast;

/**
 * Draws the people of the story as SVG, from the looks in Cast. Colours are classes (fig-… in app.css), never values,
 * so the themes and the printed sheet decide them. Feet stand at 0,0; an adult is 250 high.
 */
final class Figures
{
    /** pose => left elbow, left hand, right elbow, right hand */
    private const ARMS = [
        'rest' => [[-37, -118], [-33, -82], [37, -118], [33, -82]],
        'wave' => [[-37, -118], [-33, -82], [50, -140], [56, -186]],
        'phone' => [[-37, -112], [-5, -116], [37, -112], [12, -120]],
        'book' => [[-38, -112], [-20, -112], [38, -112], [20, -112]],
        'write' => [[-37, -116], [-26, -84], [42, -120], [66, -138]],
        'point' => [[-37, -118], [-33, -82], [50, -146], [80, -166]],
        'think' => [[-36, -110], [14, -108], [38, -112], [16, -158]],
        'cheer' => [[-50, -144], [-52, -192], [50, -144], [52, -192]],
    ];

    /** One person. $flip: looks to the left. */
    public static function person(string $key, string $pose = 'rest', string $mood = 'smile', float $x = 0, float $y = 0, bool $flip = false, float $scale = 1): string
    {
        $look = Cast::PEOPLE[$key]['look'];
        $arms = self::ARMS[$pose] ?? self::ARMS['rest'];
        $k = (float) $look['size'] * $scale;
        $sleeve = in_array($look['top'], ['suit', 'coat'], true) ? 'long' : 'short';

        return '<g class="fig fig--' . $key . ' fig-skin' . $look['skin'] . ' fig-wear-' . $look['color'] . '" transform="translate(' . self::n($x) . ' ' . self::n($y) . ') scale(' . self::n($flip ? -$k : $k) . ' ' . self::n($k) . ')">'
            . '<ellipse class="fig-shadow" cx="0" cy="1" rx="44" ry="6"/>'
            . self::legs((string) $look['top']) . '<g class="fig-body">' . self::hairBehind((string) $look['hair'])
            . ($pose === 'think' ? self::arm($arms, 0, $sleeve) : '') . self::torso((string) $look['top'])
            . '<g class="fig-head">' . self::head((string) $look['hair'], $mood, !empty($look['glasses'])) . '</g>'
            . ($pose === 'think' ? '' : self::arm($arms, 0, $sleeve)) . '<g class="fig-arm fig-arm--' . $pose . '">' . self::arm($arms, 2, $sleeve) . self::holds($pose) . '</g></g></g>';
    }

    /** One person alone, as a picture for an empty page. */
    public static function picture(string $key, string $pose = 'rest', string $mood = 'smile', string $label = ''): string
    {
        return '<svg class="figure" viewBox="-75 -262 150 274" ' . ($label === '' ? 'aria-hidden="true"' : 'role="img" aria-label="' . e($label) . '"') . '>' . self::person($key, $pose, $mood) . '</svg>';
    }

    private static function legs(string $top): string
    {
        if (in_array($top, ['dress', 'chitenje'], true)) {
            return '<path class="fig-limb fig-limb--leg" d="M-13 -30V-6M13 -30V-6"/><path class="fig-shoe" d="M-24 -8h16v8h-22q0 -6 6 -8ZM8 -8h16q6 2 6 8H8Z"/>';
        }
        $skirt = $top === 'uniform';

        return ($skirt ? '<path class="fig-limb fig-limb--leg" d="M-12 -60V-8M12 -60V-8"/><path class="fig-sock" d="M-19 -22h14v14h-14ZM5 -22h14v14H5Z"/>'
            : '<path class="fig-trousers" d="M-25 -96H25L23 -6H5L0 -70L-5 -6H-23Z"/>')
            . '<path class="fig-shoe" d="M-22 -9h17v9h-24q0 -6 7 -9ZM5 -9h17q7 3 7 9H5Z"/>';
    }

    private static function torso(string $top): string
    {
        $neck = '<path class="fig-skin-dark" d="M-9 -182h18v18q-9 8 -18 0Z"/>';
        $body = '<path class="fig-top" d="M-30 -158q4 -12 18 -13l12 6 12 -6q14 1 18 13l-3 68H-27Z"/>';

        return $neck . match ($top) {
            // White shirt, tie and skirt in the school's colour.
            'uniform' => '<path class="fig-white" d="M-30 -158q4 -12 18 -13l12 6 12 -6q14 1 18 13l-3 60H-27Z"/><path class="fig-top" d="M-28 -104H28L34 -52Q0 -44 -34 -52Z"/><path class="fig-top" d="M-4 -163h8l3 34 -7 9 -7 -9Z"/><path class="fig-line" d="M-12 -171l12 10 12 -10"/><path class="fig-fold" d="M-12 -100l-4 48M12 -100l4 48"/>',
            // The same school, in trousers.
            'boy' => '<path class="fig-white" d="M-30 -158q4 -12 18 -13l12 6 12 -6q14 1 18 13l-3 68H-27Z"/><path class="fig-top" d="M-4 -163h8l3 34 -7 9 -7 -9Z"/><path class="fig-line" d="M-12 -171l12 10 12 -10"/>',
            'shirt' => $body . '<path class="fig-line" d="M0 -164V-92"/><path class="fig-white" d="M-13 -172l13 10 13 -10 -4 -3 -9 6 -9 -6Z"/><path class="fig-belt" d="M-27 -96H27v7H-27Z"/>',
            'tee' => $body . '<g transform="translate(0 -130)"><circle class="fig-ring" r="11"/><circle class="fig-spark" r="4"/></g>',
            'coat' => '<path class="fig-top" d="M-22 -170h44v76h-44Z"/><path class="fig-white" d="M-32 -158q4 -12 20 -13l8 30v71h-32ZM32 -158q-4 -12 -20 -13l-8 30v71h32Z"/><path class="fig-line" d="M-4 -141l-8 -30M4 -141l8 -30M14 -128h10"/>',
            'suit' => '<path class="fig-white" d="M-14 -172h28l-8 50H-6Z"/><path class="fig-top" d="M-32 -158q4 -12 19 -14l11 46v40h-31ZM32 -158q-4 -12 -19 -14l-11 46v40h31Z"/><path class="fig-spark" d="M-3 -163h6l2 26 -5 7 -5 -7Z"/>',
            'dress' => '<path class="fig-top" d="M-29 -158q4 -12 17 -13 12 10 24 0 13 1 17 13l-5 44L37 -26Q0 -16 -37 -26L-24 -114Z"/><path class="fig-belt" d="M-25 -116H25l1 7H-26Z"/>',
            default => '<path class="fig-white" d="M-29 -158q4 -12 17 -13 12 10 24 0 13 1 17 13l-5 44H-24Z"/><path class="fig-top" d="M-26 -118H26L36 -26Q0 -16 -36 -26Z"/><path class="fig-weave" d="M-28 -96l8 -10 8 10 8 -10 8 10 8 -10 8 10 8 -10M-31 -70l9 -10 9 10 9 -10 9 10 9 -10 9 10 9 -10M-34 -44l10 -10 10 10 10 -10 10 10 10 -10 10 10 10 -10"/>',
        };
    }

    /** @param list<array{int, int}> $arms */
    private static function arm(array $arms, int $from, string $sleeve): string
    {
        $sx = $from === 0 ? -27 : 27;
        [[$ex, $ey], [$hx, $hy]] = [$arms[$from], $arms[$from + 1]];
        $cut = $sleeve === 'long' ? "M$sx -156L$ex $ey L" . self::n($ex + ($hx - $ex) * .82) . ' ' . self::n($ey + ($hy - $ey) * .82) : "M$sx -156L" . self::n($sx + ($ex - $sx) * .75) . ' ' . self::n(-156 + ($ey + 156) * .75);

        return "<path class=\"fig-limb\" d=\"M$sx -156L$ex $ey L$hx $hy\"/><path class=\"fig-sleeve\" d=\"$cut\"/><circle class=\"fig-skin\" cx=\"$hx\" cy=\"$hy\" r=\"7.5\"/>";
    }

    private static function holds(string $pose): string
    {
        return match ($pose) {
            'phone' => '<g transform="translate(4 -124) rotate(-8)"><rect class="fig-ink" x="-10" y="-17" width="20" height="33" rx="4"/><rect class="fig-screen" x="-7.5" y="-13" width="15" height="24" rx="1.5"/></g>',
            'book' => '<path class="fig-white" d="M-27 -131q14 -6 27 2 13 -8 27 -2v27q-14 -5 -27 3 -13 -8 -27 -3Z"/><path class="fig-cover" d="M-30 -104q16 -6 30 3 14 -9 30 -3v5q-16 -5 -30 3 -14 -8 -30 -3Z"/><path class="fig-line" d="M0 -129v27M-21 -124q9 -3 16 1M-21 -116q9 -3 16 1M6 -123q7 -4 16 -1M6 -115q7 -4 16 -1"/>',
            'write' => '<path class="fig-pen" d="M62 -132L78 -154"/>',
            default => '',
        };
    }

    private static function hairBehind(string $hair): string
    {
        return match ($hair) {
            'braids' => '<path class="fig-hair" d="M-27 -222q-4 34 -6 62 6 6 12 0l4 -40h34l4 40q6 6 12 0 -2 -28 -6 -62Z"/><path class="fig-braid" d="M-28 -206v44M28 -206v44"/>',
            'afro' => '<circle class="fig-hair" cx="0" cy="-214" r="38"/>',
            'scarf' => '<path class="fig-top" d="M-29 -214q0 -32 29 -32t29 32q2 30 8 46 -16 14 -37 14t-37 -14q6 -16 8 -46Z"/>',
            'puffs' => '<circle class="fig-hair" cx="-27" cy="-232" r="13"/><circle class="fig-hair" cx="27" cy="-232" r="13"/>',
            'bun' => '<circle class="fig-hair" cx="0" cy="-246" r="13"/>',
            default => '',
        };
    }

    private static function head(string $hair, string $mood, bool $glasses): string
    {
        $mouth = match ($mood) {
            'glad' => '<path class="fig-laugh" d="M-10 -193q10 15 20 0Z"/>',
            'smile', 'kind' => '<path class="fig-face" d="M-9 -192q9 9 18 0"/>',
            'think' => '<path class="fig-face" d="M-5 -190h9"/>',
            default => '<path class="fig-face" d="M-7 -190q7 4 14 0"/>',
        };
        $brows = $mood === 'think' ? '<path class="fig-face fig-face--thin" d="M-16 -218l9 -2M7 -222l9 2"/>' : '<path class="fig-face fig-face--thin" d="M-16 -219q4 -4 9 -1M7 -220q5 -3 9 1"/>';
        $eyes = $mood === 'glad' ? '<path class="fig-face" d="M-15 -207q4 -5 8 0M7 -207q4 -5 8 0"/>' : '<g class="fig-eyes"><circle class="fig-ink" cx="-11" cy="-208" r="2.9"/><circle class="fig-ink" cx="11" cy="-208" r="2.9"/></g>';
        $cap = match ($hair) {
            'wrap' => '<path class="fig-wrap" d="M-28 -212q-4 -30 20 -38 20 -10 34 6 8 12 2 32 -28 -12 -56 0Z"/><path class="fig-weave" d="M-22 -226q20 -14 44 -6M-14 -240q14 -6 30 0"/><path class="fig-wrap" d="M20 -244q16 -12 18 2 -4 10 -16 6Z"/>',
            'scarf' => '<path class="fig-top" d="M-26 -210q-2 -32 26 -33 28 1 26 33 -6 -18 -26 -19 -20 1 -26 19Z"/>',
            'cap' => '<path class="fig-trousers" d="M-27 -218q2 -26 27 -27 25 1 27 27Z"/><path class="fig-trousers" d="M-29 -221h66q2 6 -6 6H-29Z"/>',
            'flat' => '<path class="fig-hair" d="M-26 -212q-3 -18 0 -38h52q3 20 0 38 -4 -14 -8 -16h-36q-4 2 -8 16Z"/>',
            'grey' => '<path class="fig-grey" d="M-26 -206q-4 -38 26 -39 30 1 26 39 -4 -20 -12 -24h-28q-8 4 -12 24Z"/>',
            'afro', 'puffs', 'braids', 'bun', 'short' => '<path class="fig-hair" d="M-26 -208q-4 -36 26 -37 30 1 26 37 -4 -16 -10 -19 -16 -6 -32 0 -6 3 -10 19Z"/>',
            default => '',
        };

        return ($hair === 'scarf' ? '' : '<circle class="fig-skin" cx="-26" cy="-204" r="5.5"/><circle class="fig-skin" cx="26" cy="-204" r="5.5"/>')
            . '<path class="fig-skin" d="M-26 -210q0 -32 26 -32t26 32q0 34 -26 35 -26 -1 -26 -35Z"/>' . $cap . $eyes . $brows . $mouth . '<path class="fig-face fig-face--thin" d="M-2 -200q2 2 4 0"/>'
            . ($mood === 'kind' || $mood === 'glad' ? '<circle class="fig-cheek" cx="-17" cy="-198" r="4"/><circle class="fig-cheek" cx="17" cy="-198" r="4"/>' : '')
            . ($glasses ? '<g class="fig-glasses"><circle cx="-11" cy="-208" r="8"/><circle cx="11" cy="-208" r="8"/><path d="M-3 -209h6M-19 -210l-6 -2M19 -210l6 -2"/></g>' : '');
    }

    private static function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
