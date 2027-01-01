<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * The makers of new questions of the same kind ("Try one like it"). They run on the student's device, so they also work
 * without internet: public/assets/js/practice/drills.js has one function for each key (a test checks that both lists agree).
 */
final class PracticeDrills
{
    /** @var array<string, array{0: string, 1: string}> key => subject, what it asks */
    public const ALL = [
        'fraction-add' => ['mathematics', 'Add or subtract two fractions'],
        'percentage' => ['mathematics', 'A percentage of an amount'],
        'percentage-change' => ['mathematics', 'Profit, loss or change in percent'],
        'ratio' => ['mathematics', 'Share an amount in a ratio'],
        'directed' => ['mathematics', 'Add, subtract and multiply directed numbers'],
        'linear-eq' => ['mathematics', 'Solve ax + b = c'],
        'linear-eq-both' => ['mathematics', 'Solve ax + b = cx + d'],
        'angles' => ['mathematics', 'The missing angle on a line, at a point or in a triangle'],
        'polygon' => ['mathematics', 'Angles of a polygon'],
        'area' => ['mathematics', 'Area or perimeter of a rectangle, triangle or trapezium'],
        'circle' => ['mathematics', 'Circumference and area of a circle'],
        'volume' => ['mathematics', 'Volume of a cuboid, cylinder, cone or sphere'],
        'mean' => ['mathematics', 'Mean, median, mode or range of a list'],
        'indices' => ['mathematics', 'Laws of indices'],
        'factorise' => ['mathematics', 'Two numbers for factorising x² + bx + c'],
        'quadratic' => ['mathematics', 'Solve a quadratic equation'],
        'simultaneous' => ['mathematics', 'Two linear equations'],
        'pythagoras' => ['mathematics', 'A side of a right-angled triangle'],
        'trig-side' => ['mathematics', 'A side with sine, cosine or tangent'],
        'elevation' => ['mathematics', 'A height from an angle of elevation'],
        'gradient' => ['mathematics', 'Gradient or midpoint of two points'],
        'simple-interest' => ['mathematics', 'Simple interest'],
        'variation' => ['mathematics', 'Direct and inverse variation'],
        'logs' => ['mathematics', 'Logarithms of powers'],
        'surds' => ['mathematics', 'Simplify a surd'],
        'sequence' => ['mathematics', 'A term or sum of a progression'],
        'matrix' => ['mathematics', 'Determinant or product of 2 × 2 matrices'],
        'probability' => ['mathematics', 'Probability from a bag'],
        'vector' => ['mathematics', 'Magnitude of a vector'],
        'similar' => ['mathematics', 'A side of similar triangles'],
        'density' => ['physics', 'Density, mass or volume'],
        'speed' => ['physics', 'Speed, distance or time'],
        'acceleration' => ['physics', 'Acceleration or final speed'],
        'force' => ['physics', 'F = ma'],
        'weight' => ['physics', 'Weight and mass'],
        'hooke' => ['physics', 'Extension of a spring'],
        'moment' => ['physics', 'Balance a beam'],
        'pressure' => ['physics', 'Pressure of a solid'],
        'liquid-pressure' => ['physics', 'Pressure at a depth'],
        'gas-law' => ['physics', "Boyle's and Charles' laws"],
        'work' => ['physics', 'Work, energy and power'],
        'kinetic' => ['physics', 'Kinetic and potential energy'],
        'machine' => ['physics', 'Mechanical advantage and efficiency'],
        'ohm' => ['physics', "Ohm's law"],
        'resistors' => ['physics', 'Resistors in series and in parallel'],
        'power' => ['physics', 'Electrical power and cost'],
        'wave' => ['physics', 'Wave speed, frequency and wavelength'],
        'refraction' => ['physics', 'Refractive index'],
        'heat' => ['physics', 'Heat and temperature change'],
        'half-life' => ['physics', 'Half-life'],
        'nucleus' => ['physics', 'Protons, neutrons and decay'],
        'units' => ['physics', 'Change units'],
        'balance' => ['chemistry', 'Balance an equation'],
        'mr' => ['chemistry', 'Relative formula mass'],
        'moles' => ['chemistry', 'Moles and mass'],
        'concentration' => ['chemistry', 'Concentration of a solution'],
        'atom' => ['chemistry', 'Particles in an atom and electron arrangement'],
        'formula' => ['chemistry', 'Formula of an ionic compound'],
        'percent-mass' => ['chemistry', 'Percentage by mass'],
        'rate' => ['chemistry', 'Average rate of a reaction'],
        'homologous' => ['chemistry', 'Names and formulae of organic compounds'],
        'farm-area' => ['agriculture', 'Plants or fertiliser for a field'],
        'farm-profit' => ['agriculture', 'Gross margin of a crop'],
        'punnett' => ['biology', 'Chances in a monohybrid cross'],
        'magnification' => ['biology', 'Magnification'],
        'population' => ['biology', 'Population estimates and changes'],
    ];

    /** @return array<string, string> key => what it asks, those of the subject first */
    public static function forSubject(string $subject): array
    {
        $own = array_filter(self::ALL, static fn (array $d): bool => $d[0] === $subject);

        return array_map(static fn (array $d): string => $d[1], $own + self::ALL);
    }
}
