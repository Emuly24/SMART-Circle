/**
 * "Try one like it": each maker builds a new question of its kind, with hints and worked steps. r is a source of chance
 * (0 to 1); tests give it a seed. Keys and descriptions for tutors: src/Support/PracticeDrills.php.
 * A question: { ask, answer, unit?, need? (the unit must be written), tol? (percent), options?, fields?, steps, hints }
 */
const kit = (r) => {
    const int = (a, b) => a + Math.floor(r() * (b - a + 1));
    const pick = (list) => list[Math.floor(r() * list.length)];
    const nonzero = (a, b) => { let x = 0; while (x === 0) x = int(a, b); return x; };
    const mix = (list) => { const a = [...list]; for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(r() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
    return { int, pick, nonzero, mix };
};
/** At most three figures after the point, no zeros at the end, a proper minus. */
export const n = (x, places = 3) => String(Number(x.toFixed(places)) || 0).replace('-', '−').replace(/\B(?<!\.\d*)(?=(\d{3})+(?!\d))/g, ',');
const round = (x, places = 2) => Number(x.toFixed(places));
const gcd = (a, b) => (b ? gcd(b, a % b) : Math.abs(a));
const plus = (x) => (x < 0 ? `− ${n(-x)}` : `+ ${n(x)}`);
/** 1x is x, −1x is −x */
const co = (a, x) => (a === 1 ? x : a === -1 ? `−${x}` : `${n(a)}${x}`);
const PI = 3.142;
const people = ['Chikondi', 'Thoko', 'Yamikani', 'Mphatso', 'Limbani', 'Tawina', 'Kondwani', 'Atupele'];

export const DRILLS = {
    /* ---------- Mathematics ---------- */
    'fraction-add'(r) {
        const { int, pick } = kit(r);
        const [b, d] = pick([[2, 3], [3, 4], [4, 5], [2, 5], [3, 5], [4, 6], [6, 8], [5, 6]]);
        const a = int(1, b - 1);
        const c = int(1, d - 1);
        const sub = a / b > c / d && r() < 0.5;
        const l = b * d / gcd(b, d);
        const top = a * l / b + (sub ? -1 : 1) * c * l / d;
        const g = gcd(top, l);
        return { ask: `Work out frac{${a}}{${b}} ${sub ? '−' : '+'} frac{${c}}{${d}}. Write your answer like 7/12.`, answer: top / l, tol: 0.01,
            hints: ['Parts of different sizes cannot be counted together. Make the bottoms the same first.', `Which number do both ${b} and ${d} go into?`, `Write both with ${l} at the bottom.`],
            steps: [`The smallest number that ${b} and ${d} both go into is ${l}.`, `frac{${a}}{${b}} = frac{${a * l / b}}{${l}} and frac{${c}}{${d}} = frac{${c * l / d}}{${l}}`, `${a * l / b} ${sub ? '−' : '+'} ${c * l / d} = ${top}, so the answer is frac{${top}}{${l}}${g > 1 ? ` = frac{${top / g}}{${l / g}}` : ''}.`] };
    },
    percentage(r) {
        const { int, pick } = kit(r);
        const p = pick([5, 10, 15, 20, 25, 30, 40, 60, 75]);
        const amount = int(2, 40) * 500;
        const [what] = pick([['a bag of fertiliser', 0], ['a school bag', 0], ['a phone', 0], ['a goat', 0]]);
        return { ask: `${pick(people)} gets ${p}% off ${what} that costs K${n(amount)}. How many kwacha is taken off?`, answer: amount * p / 100, unit: 'kwacha',
            hints: ['Percent means “out of a hundred”.', `${p}% is frac{${p}}{100}. What does “of” tell you to do?`, `Work out 1% of K${n(amount)} first.`],
            steps: [`1% of ${n(amount)} = ${n(amount)} ÷ 100 = ${n(amount / 100)}`, `${p}% = ${p} × ${n(amount / 100)} = ${n(amount * p / 100)}`] };
    },
    'percentage-change'(r) {
        const { int, pick } = kit(r);
        const old = int(4, 40) * 100;
        const p = pick([5, 10, 15, 20, 25, 30, 50]);
        const up = r() < 0.6;
        const now = old * (1 + (up ? p : -p) / 100);
        return { ask: `A trader buys a basket of tomatoes for K${n(old)} and sells it for K${n(now)}. What is the percentage ${up ? 'profit' : 'loss'}?`, answer: p, unit: '%',
            hints: [`First find the ${up ? 'profit' : 'loss'} in kwacha.`, 'Compare it with what the trader paid, not with the selling price.', `frac{${n(Math.abs(now - old))}}{${n(old)}} × 100`],
            steps: [`${up ? 'Profit' : 'Loss'} = K${n(Math.abs(now - old))}`, `As a percentage of the cost price: frac{${n(Math.abs(now - old))}}{${n(old)}} × 100 = ${p}%`] };
    },
    ratio(r) {
        const { int, pick, mix } = kit(r);
        let [a, b] = [int(1, 7), int(1, 7)];
        if (a === b) b++;
        const g = gcd(a, b);
        [a, b] = [a / g, b / g];
        const one = int(2, 30) * 50;
        const [x, y] = mix(people);
        return { ask: `${x} and ${y} share K${n((a + b) * one)} in the ratio ${a} : ${b}. How much does ${x} get?`, answer: a * one, unit: 'kwacha',
            hints: ['How many equal parts are there altogether?', `${a} + ${b} = ${a + b} parts. What is one part worth?`, `${x} gets ${a} of those parts.`],
            steps: [`Parts altogether: ${a} + ${b} = ${a + b}`, `One part: ${n((a + b) * one)} ÷ ${a + b} = ${n(one)}`, `${x}: ${a} × ${n(one)} = K${n(a * one)}`] };
    },
    directed(r) {
        const { nonzero, pick } = kit(r);
        const [a, b] = [nonzero(-12, 12), -Math.abs(nonzero(1, 9))];
        const op = pick(['+', '−', '×']);
        const answer = op === '+' ? a + b : op === '−' ? a - b : a * b;
        const how = { '+': `Adding ${n(b)} moves ${-b} to the left on the number line.`, '−': `Taking away ${n(b)} is the same as adding ${-b}.`, '×': a < 0 ? 'Two negative numbers multiply to a positive one.' : 'A positive and a negative number multiply to a negative one.' }[op];
        return { ask: `Work out ${n(a)} ${op} (${n(b)}).`, answer, tol: 0, hints: [op === '×' ? 'Multiply the numbers first, then decide the sign.' : 'Draw a number line and start at the first number.', how], steps: [how, `${n(a)} ${op} (${n(b)}) = ${n(answer)}`] };
    },
    'linear-eq'(r) {
        const { int, nonzero } = kit(r);
        const [a, x, b] = [int(2, 9), nonzero(-6, 12), nonzero(-12, 12)];
        const c = a * x + b;
        return { ask: `Solve ${a}x ${plus(b)} = ${n(c)}. What is x?`, answer: x, tol: 0,
            hints: ['Whatever you do to one side, do to the other.', `First ${b > 0 ? `take ${b} from` : `add ${-b} to`} both sides.`, `Then divide both sides by ${a}.`],
            steps: [`${a}x = ${n(c)} ${plus(-b)} = ${n(c - b)}`, `x = ${n(c - b)} ÷ ${a} = ${n(x)}`, `Check: ${a} × ${n(x)} ${plus(b)} = ${n(c)}`] };
    },
    'linear-eq-both'(r) {
        const { int, nonzero } = kit(r);
        const [a, k, x, b] = [int(5, 9), int(1, 3), nonzero(-5, 9), nonzero(-9, 9)];
        const d = (a - k) * x + b;
        const g = a - k;
        return { ask: `Solve ${a}x ${plus(b)} = ${co(k, 'x')} ${plus(d || 0)}. What is x?`, answer: x, tol: 0,
            hints: ['Bring the terms with x to one side and the numbers to the other.', `Take ${co(k, 'x')} from both sides.`, `You should have ${g}x on the left.`],
            steps: [`${a}x − ${co(k, 'x')} ${plus(b)} = ${n(d)}`, `${g}x = ${n(d)} ${plus(-b)} = ${n(d - b)}`, `x = ${n(d - b)} ÷ ${g} = ${n(x)}`] };
    },
    angles(r) {
        const { int, pick } = kit(r);
        const kind = pick(['line', 'triangle', 'point', 'isosceles']);
        if (kind === 'line') { const a = int(25, 155); return { ask: `Two angles lie next to each other on a straight line. One is ${a}°. What is the other, in degrees?`, answer: 180 - a, unit: '°', tol: 0, hints: ['How many degrees make a straight line?', 'Together they make 180°.'], steps: ['Angles on a straight line add up to 180°.', `180° − ${a}° = ${180 - a}°`] }; }
        if (kind === 'point') { const [a, b] = [int(60, 130), int(60, 130)]; return { ask: `Three angles meet at a point. Two of them are ${a}° and ${b}°. What is the third, in degrees?`, answer: 360 - a - b, unit: '°', tol: 0, hints: ['How many degrees are there in one full turn?', 'Together they make 360°.'], steps: ['Angles at a point add up to 360°.', `360° − ${a}° − ${b}° = ${360 - a - b}°`] }; }
        if (kind === 'isosceles') { const a = int(20, 75) * 2 - 20; return { ask: `An isosceles triangle has an angle of ${a}° between its two equal sides. How big is each of the other angles, in degrees?`, answer: (180 - a) / 2, unit: '°', tol: 0, hints: ['The angles opposite equal sides are equal.', 'Take the known angle from 180° first.', 'Share what is left between two equal angles.'], steps: [`180° − ${a}° = ${180 - a}°`, `The two are equal: ${180 - a}° ÷ 2 = ${n((180 - a) / 2)}°`] }; }
        const [a, b] = [int(30, 80), int(30, 80)];
        return { ask: `Two angles of a triangle are ${a}° and ${b}°. What is the third, in degrees?`, answer: 180 - a - b, unit: '°', tol: 0, hints: ['What do the three angles of any triangle add up to?', 'They add up to 180°.'], steps: ['The angles of a triangle add up to 180°.', `180° − ${a}° − ${b}° = ${180 - a - b}°`] };
    },
    polygon(r) {
        const { pick } = kit(r);
        const k = pick([5, 6, 8, 9, 10, 12]);
        if (r() < 0.5) return { ask: `What do the inside angles of a polygon with ${k} sides add up to, in degrees?`, answer: (k - 2) * 180, unit: '°', tol: 0, hints: ['Draw lines from one corner to all the others. How many triangles do you get?', `A polygon with ${k} sides makes ${k - 2} triangles.`], steps: [`Number of triangles: ${k} − 2 = ${k - 2}`, `${k - 2} × 180° = ${n((k - 2) * 180)}°`] };
        return { ask: `How big is each inside angle of a regular polygon with ${k} sides, in degrees?`, answer: 180 - 360 / k, unit: '°', tol: 0.1, hints: ['The outside angles of every polygon add up to 360°.', `Each outside angle is 360° ÷ ${k}.`, 'An inside and an outside angle make a straight line.'], steps: [`Outside angle: 360° ÷ ${k} = ${360 / k}°`, `Inside angle: 180° − ${360 / k}° = ${180 - 360 / k}°`] };
    },
    area(r) {
        const { int, pick } = kit(r);
        const kind = pick(['garden', 'fence', 'triangle', 'trapezium']);
        const [a, b] = [int(6, 20), int(3, 12)];
        if (kind === 'garden') return { ask: `A maize plot is ${a} m long and ${b} m wide. What is its area?`, answer: a * b, unit: 'm²', need: true, hints: ['Area tells you how many squares cover the plot.', 'Length × width. Which unit does an area have?'], steps: [`Area = length × width = ${a} m × ${b} m = ${a * b} m²`] };
        if (kind === 'fence') return { ask: `How many metres of fence go round a rectangular garden ${a} m long and ${b} m wide?`, answer: 2 * (a + b), unit: 'm', hints: ['Walk round the garden in your mind: how many sides do you pass?', 'Two lengths and two widths.'], steps: [`Perimeter = 2 × (${a} + ${b}) = 2 × ${a + b} = ${2 * (a + b)} m`] };
        if (kind === 'triangle') return { ask: `A triangle has a base of ${a} cm and a height of ${b} cm. What is its area?`, answer: a * b / 2, unit: 'cm²', need: true, hints: ['A triangle is half of a rectangle.', 'Half × base × height.'], steps: [`Area = ½ × ${a} × ${b} = ${n(a * b / 2)} cm²`] };
        const c = a + int(2, 8);
        return { ask: `The parallel sides of a trapezium are ${a} cm and ${c} cm, and its height is ${b} cm. What is its area?`, answer: (a + c) * b / 2, unit: 'cm²', need: true, hints: ['Use the average of the two parallel sides.', '½ × (sum of the parallel sides) × height.'], steps: [`½ × (${a} + ${c}) × ${b} = ½ × ${a + c} × ${b} = ${n((a + c) * b / 2)} cm²`] };
    },
    circle(r) {
        const { int } = kit(r);
        const rad = int(2, 15);
        if (r() < 0.5) return { ask: `A bicycle wheel has a radius of ${rad * 2 + 20} cm. How far does it roll in one turn? Use π = 3.142.`, answer: 2 * PI * (rad * 2 + 20), unit: 'cm', hints: ['In one turn the wheel rolls as far as its rim is long.', 'Circumference = 2πr.'], steps: [`C = 2πr = 2 × 3.142 × ${rad * 2 + 20} = ${n(2 * PI * (rad * 2 + 20), 1)} cm`] };
        return { ask: `Find the area of a circle with a radius of ${rad} cm. Use π = 3.142.`, answer: PI * rad * rad, unit: 'cm²', hints: ['Area = πr². What is squared?', 'Square the radius first, then multiply by π.'], steps: [`r^2 = ${rad} × ${rad} = ${rad * rad}`, `A = 3.142 × ${rad * rad} = ${n(PI * rad * rad, 1)} cm²`] };
    },
    volume(r) {
        const { int, pick } = kit(r);
        const [a, b, c] = [int(3, 12), int(3, 10), int(2, 9)];
        const kind = pick(['cuboid', 'cylinder', 'cone', 'sphere']);
        if (kind === 'cuboid') return { ask: `A water tank is ${a} m long, ${b} m wide and ${c} m high. How many cubic metres does it hold?`, answer: a * b * c, unit: 'm³', hints: ['How many cubic metres cover the floor?', 'Length × width × height.'], steps: [`V = ${a} × ${b} × ${c} = ${n(a * b * c)} m³`] };
        if (kind === 'cylinder') return { ask: `A tin has a radius of ${c} cm and a height of ${a} cm. What is its volume? Use π = 3.142.`, answer: PI * c * c * a, unit: 'cm³', hints: ['First find the area of the circle at the bottom.', 'Volume = πr²h.'], steps: [`Bottom: πr² = 3.142 × ${c * c} = ${n(PI * c * c)} cm²`, `V = ${n(PI * c * c)} × ${a} = ${n(PI * c * c * a, 1)} cm³`] };
        if (kind === 'cone') return { ask: `A heap of maize is a cone with a radius of ${c} m and a height of ${b} m. What is its volume? Use π = 3.142.`, answer: PI * c * c * b / 3, unit: 'm³', hints: ['A cone holds one third of the cylinder round it.', 'V = ⅓πr²h.'], steps: [`πr²h = 3.142 × ${c * c} × ${b} = ${n(PI * c * c * b, 1)}`, `One third of it: ${n(PI * c * c * b / 3, 1)} m³`] };
        return { ask: `What is the volume of a ball with a radius of ${c} cm? Use π = 3.142.`, answer: 4 / 3 * PI * c ** 3, unit: 'cm³', hints: ['V = frac{4}{3}πr³.', `r³ = ${c} × ${c} × ${c}.`], steps: [`r^3 = ${c ** 3}`, `V = frac{4}{3} × 3.142 × ${c ** 3} = ${n(4 / 3 * PI * c ** 3, 1)} cm³`] };
    },
    mean(r) {
        const { int, pick } = kit(r);
        const kind = pick(['mean', 'median', 'range']);
        const list = Array.from({ length: 5 }, () => int(2, 20));
        if (kind === 'mean') list[4] += (5 - list.reduce((a, b) => a + b, 0) % 5) % 5;
        const s = [...list].sort((a, b) => a - b);
        const total = list.reduce((a, b) => a + b, 0);
        const answer = { mean: total / 5, median: s[2], range: s[4] - s[0] }[kind];
        return { ask: `Five students scored ${list.join(', ')} in a test. What is the ${kind}?`, answer, tol: 0,
            hints: [{ mean: 'The mean is what each would have if all were equal.', median: 'Put the numbers in order first.', range: 'How far is it from the smallest to the largest?' }[kind], { mean: 'Add them all, then divide by how many there are.', median: 'Which one is in the middle?', range: 'Largest − smallest.' }[kind]],
            steps: { mean: [`Sum: ${list.join(' + ')} = ${total}`, `Mean = ${total} ÷ 5 = ${total / 5}`], median: [`In order: ${s.join(', ')}`, `The middle one is ${s[2]}.`], range: [`Largest ${s[4]}, smallest ${s[0]}`, `${s[4]} − ${s[0]} = ${s[4] - s[0]}`] }[kind] };
    },
    indices(r) {
        const { int, pick } = kit(r);
        const [a, b] = [int(3, 9), int(2, 6)];
        const kind = pick(['×', '÷', 'power']);
        const x = pick(['x', 'a', 'y', 'p']);
        const answer = kind === '×' ? a + b : kind === '÷' ? a - b : a * b;
        const text = kind === 'power' ? `(${x}^{${a}})^{${b}}` : `${x}^{${a}} ${kind} ${x}^{${b}}`;
        return { ask: `${text} = ${x}^{?}. Which number is the power?`, answer, tol: 0,
            hints: [`${x}^{3} means ${x} × ${x} × ${x}. Try it with small powers.`, { '×': 'Multiplying: how many are there together?', '÷': 'Dividing: some of them cancel.', power: `${b} groups with ${a} in each.` }[kind]],
            steps: [{ '×': `Same base, multiply: add the powers. ${a} + ${b} = ${answer}`, '÷': `Same base, divide: subtract the powers. ${a} − ${b} = ${n(answer)}`, power: `Power of a power: multiply. ${a} × ${b} = ${answer}` }[kind], `${text} = ${x}^{${n(answer)}}`] };
    },
    factorise(r) {
        const { nonzero } = kit(r);
        const p = nonzero(-9, 9);
        let q = nonzero(-9, 9);
        if (q === p || q === -p) q = p > 0 ? p + 1 : p - 1;
        const [lo, hi] = [Math.min(p, q), Math.max(p, q)];
        return { ask: `Factorise x^2 ${co(p + q, 'x').startsWith('−') ? `− ${co(-(p + q), 'x')}` : `+ ${co(p + q, 'x')}`} ${plus(p * q)} = (x + a)(x + b). Give a and b, the smaller one first.`, fields: ['a', 'b'], answer: [lo, hi],
            hints: [`Which two numbers multiply to ${n(p * q)}?`, `The same two numbers must add up to ${n(p + q)}.`],
            steps: [`${n(lo)} × ${n(hi)} = ${n(p * q)} and ${n(lo)} ${plus(hi)} = ${n(p + q)}`, `So the factors are (x ${plus(lo)})(x ${plus(hi)}).`] };
    },
    quadratic(r) {
        const { nonzero } = kit(r);
        const p = nonzero(-8, 8);
        let q = nonzero(-8, 8);
        if (q === p || q === -p) q = p > 0 ? p + 1 : p - 1;
        const [lo, hi] = [Math.min(p, q), Math.max(p, q)];
        const b = -(p + q);
        return { ask: `Solve x^2 ${b < 0 ? `− ${co(-b, 'x')}` : `+ ${co(b, 'x')}`} ${plus(p * q)} = 0. Give the smaller value of x first.`, fields: ['x =', 'or x ='], answer: [lo, hi],
            hints: [`Which two numbers multiply to ${n(p * q)} and add up to ${n(b)}?`, 'When a product is zero, one of its factors is zero.'],
            steps: [`(x ${plus(-lo)})(x ${plus(-hi)}) = 0`, `x ${plus(-lo)} = 0 or x ${plus(-hi)} = 0`, `x = ${n(lo)} or x = ${n(hi)}`] };
    },
    simultaneous(r) {
        const { int } = kit(r);
        const [x, y, a, b] = [int(1, 9), int(1, 9), int(2, 5), int(1, 4)];
        return { ask: `Solve ${a}x ${plus(b).replace('1', b === 1 ? '' : '1')}y = ${a * x + b * y} and x − y = ${n(x - y)}.`, fields: ['x =', 'y ='], answer: [x, y],
            hints: ['Use the second equation to write x with y.', `x = y ${plus(x - y)}. Put that into the first equation.`],
            steps: [`From the second: x = y ${plus(x - y)}`, `${a}(y ${plus(x - y)}) + ${co(b, 'y')} = ${a * x + b * y}`, `${a + b}y = ${n(a * x + b * y - a * (x - y))}, so y = ${y}`, `x = ${y} ${plus(x - y)} = ${x}`] };
    },
    pythagoras(r) {
        const { pick, int } = kit(r);
        const [a, b, c] = pick([[3, 4, 5], [5, 12, 13], [8, 15, 17], [7, 24, 25]]).map((v) => v * 1);
        const k = c < 15 ? int(1, 3) : 1;
        if (r() < 0.5) return { ask: `The two short sides of a right-angled triangle are ${a * k} cm and ${b * k} cm. How long is the longest side?`, answer: c * k, unit: 'cm', tol: 0.1, hints: ['a^2 + b^2 = c^2, where c is opposite the right angle.', `Add ${a * k}^2 and ${b * k}^2, then take the square root.`], steps: [`c^2 = ${(a * k) ** 2} + ${(b * k) ** 2} = ${n((c * k) ** 2)}`, `c = √${(c * k) ** 2} = ${c * k} cm`] };
        return { ask: `A ladder ${c * k} m long leans against a wall. Its foot is ${a * k} m from the wall. How high does it reach?`, answer: b * k, unit: 'm', tol: 0.1, hints: ['Which side is opposite the right angle? It is the ladder.', `height^2 = ${c * k}^2 − ${a * k}^2`], steps: [`h^2 = ${(c * k) ** 2} − ${(a * k) ** 2} = ${(b * k) ** 2}`, `h = √${(b * k) ** 2} = ${b * k} m`] };
    },
    'trig-side'(r) {
        const { int, pick } = kit(r);
        const [f, side, other] = pick([['sin', 'opposite', 'hypotenuse'], ['cos', 'adjacent', 'hypotenuse'], ['tan', 'opposite', 'adjacent']]);
        const [deg, len] = [int(20, 70), int(5, 20)];
        const v = Math[f](deg * Math.PI / 180);
        return { ask: `In a right-angled triangle one angle is ${deg}° and the ${other} side is ${len} cm. How long is the ${side} side? (${f} ${deg}° = ${v.toFixed(4)})`, answer: v * len, unit: 'cm',
            hints: ['SOH CAH TOA: which two sides do you have?', `${f} ${deg}° = frac{${side}}{${other}}`], steps: [`${side} = ${other} × ${f} ${deg}°`, `= ${len} × ${v.toFixed(4)} = ${n(v * len, 2)} cm`] };
    },
    elevation(r) {
        const { int, pick } = kit(r);
        const [deg, d] = [int(25, 60), int(8, 60)];
        const v = Math.tan(deg * Math.PI / 180);
        const thing = pick(['a mbawa tree', 'a phone mast', 'a water tower', 'a church tower']);
        return { ask: `From ${d} m away on flat ground, the angle of elevation of the top of ${thing} is ${deg}°. How high is it? (tan ${deg}° = ${v.toFixed(4)})`, answer: v * d, unit: 'm',
            hints: ['Sketch the right-angled triangle: ground, height and line of sight.', 'You know the side next to the angle and want the one opposite it.', `tan ${deg}° = frac{height}{${d}}`], steps: [`height = ${d} × tan ${deg}°`, `= ${d} × ${v.toFixed(4)} = ${n(v * d, 1)} m`] };
    },
    gradient(r) {
        const { int, nonzero } = kit(r);
        const [x1, y1, dx, m] = [int(-4, 4), int(-5, 5), int(1, 5), nonzero(-4, 4)];
        const [x2, y2] = [x1 + dx * 2, y1 + m * dx * 2];
        if (r() < 0.35) return { ask: `M is the midpoint of A(${n(x1)}, ${n(y1)}) and B(${n(x2)}, ${n(y2)}). Give its coordinates.`, fields: ['x', 'y'], answer: [(x1 + x2) / 2, (y1 + y2) / 2], hints: ['The midpoint is halfway along, in both directions.', 'Add the two x values and halve them; then the same with y.'], steps: [`x = frac{${n(x1)} ${plus(x2)}}{2} = ${n((x1 + x2) / 2)}`, `y = frac{${n(y1)} ${plus(y2)}}{2} = ${n((y1 + y2) / 2)}`] };
        return { ask: `What is the gradient of the line through A(${n(x1)}, ${n(y1)}) and B(${n(x2)}, ${n(y2)})?`, answer: m, tol: 0, hints: ['How far up does the line go for each step to the right?', 'gradient = frac{change in y}{change in x}'], steps: [`Change in y: ${n(y2)} − (${n(y1)}) = ${n(y2 - y1)}`, `Change in x: ${n(x2)} − (${n(x1)}) = ${x2 - x1}`, `Gradient = ${n(y2 - y1)} ÷ ${x2 - x1} = ${n(m)}`] };
    },
    'simple-interest'(r) {
        const { int, pick } = kit(r);
        const [p, rate, t] = [int(2, 40) * 5000, pick([5, 8, 10, 12, 15, 20]), int(1, 5)];
        return { ask: `${pick(people)} saves K${n(p)} at ${rate}% simple interest a year. How much interest is there after ${t} year${t > 1 ? 's' : ''}?`, answer: p * rate * t / 100, unit: 'kwacha', hints: ['I = frac{PRT}{100}', 'Find the interest for one year first.'], steps: [`One year: ${rate}% of ${n(p)} = ${n(p * rate / 100)}`, `${t} year${t > 1 ? 's' : ''}: ${t} × ${n(p * rate / 100)} = K${n(p * rate * t / 100)}`] };
    },
    variation(r) {
        const { int } = kit(r);
        const [k, x1, x2] = [int(2, 9), int(2, 6), int(7, 12)];
        if (r() < 0.5) return { ask: `y varies directly as x, and y = ${k * x1} when x = ${x1}. What is y when x = ${x2}?`, answer: k * x2, tol: 0, hints: ['y = kx. Find k first.', `k = ${k * x1} ÷ ${x1}`], steps: [`k = ${k * x1} ÷ ${x1} = ${k}`, `y = ${k} × ${x2} = ${k * x2}`] };
        const [men, days] = [int(2, 6), int(2, 6) * 6];
        const more = men * 2;
        return { ask: `${men} people build a wall in ${days} days. How many days do ${more} people need, working at the same speed?`, answer: days / 2, unit: 'days', tol: 0, hints: ['More people need fewer days: this is inverse variation.', `people × days stays the same: ${men} × ${days}.`], steps: [`${men} × ${days} = ${men * days}`, `${men * days} ÷ ${more} = ${days / 2} days`] };
    },
    logs(r) {
        const { pick, int } = kit(r);
        const b = pick([2, 3, 5, 10]);
        const e = int(2, b === 2 ? 7 : b === 3 ? 4 : 3);
        return { ask: `What is log_{${b}} ${n(b ** e)}?`, answer: e, tol: 0, hints: [`A logarithm asks: to which power must ${b} be raised?`, `${b}^{?} = ${n(b ** e)}`], steps: [`${b}^{${e}} = ${n(b ** e)}`, `so log_{${b}} ${n(b ** e)} = ${e}`] };
    },
    surds(r) {
        const { pick, int } = kit(r);
        const [a, b] = [int(2, 7), pick([2, 3, 5, 6, 7])];
        return { ask: `Simplify √${a * a * b} = a√b, with b as small as possible.`, fields: ['a', 'b'], answer: [a, b], hints: [`Which square number goes into ${a * a * b}?`, `Try the squares 4, 9, 16, 25, 36, 49. The largest that fits is ${a * a}.`], steps: [`${a * a * b} = ${a * a} × ${b}`, `√${a * a * b} = √${a * a} × √${b} = ${a}√${b}`] };
    },
    sequence(r) {
        const { int, pick } = kit(r);
        const kind = pick(['ap', 'sum', 'gp']);
        if (kind === 'gp') { const [a, q, k] = [int(1, 5), int(2, 3), int(4, 6)]; const t = [0, 1, 2].map((i) => a * q ** i); return { ask: `What is term number ${k} of ${t.join(', ')}, …?`, answer: a * q ** (k - 1), tol: 0, hints: ['What is each term multiplied by?', `The common ratio is ${q}.`, 'T_{n} = ar^{n−1}'], steps: [`a = ${a}, r = ${q}`, `T_${k} = ${a} × ${q}^{${k - 1}} = ${n(a * q ** (k - 1))}`] }; }
        const [a, d, k] = [int(1, 12), int(2, 7), int(8, 20)];
        const t = [0, 1, 2].map((i) => a + i * d);
        const last = a + (k - 1) * d;
        if (kind === 'ap') return { ask: `What is term number ${k} of ${t.join(', ')}, …?`, answer: last, tol: 0, hints: ['How much is added each time?', `From the first term to term ${k} there are ${k - 1} steps.`], steps: [`a = ${a}, d = ${d}`, `T_{${k}} = ${a} + ${k - 1} × ${d} = ${last}`] };
        return { ask: `Find the sum of the first ${k} terms of ${t.join(', ')}, …`, answer: k * (a + last) / 2, tol: 0, hints: ['S = frac{n}{2}(first + last)', `The last term is ${a} + ${k - 1} × ${d}.`], steps: [`Last term: ${last}`, `S = frac{${k}}{2} × (${a} + ${last}) = ${n(k * (a + last) / 2)}`] };
    },
    matrix(r) {
        const { int } = kit(r);
        const [a, b, c, d] = [int(1, 7), int(-4, 6), int(-4, 6), int(1, 7)];
        if (r() < 0.5) return { ask: `A matrix has the rows (${n(a)}  ${n(b)}) and (${n(c)}  ${n(d)}). What is its determinant?`, answer: a * d - b * c, tol: 0, hints: ['Multiply along the two diagonals.', 'ad − bc'], steps: [`ad = ${n(a * d)}, bc = ${n(b * c)}`, `${n(a * d)} − (${n(b * c)}) = ${n(a * d - b * c)}`] };
        const [x, y] = [int(1, 6), int(1, 6)];
        return { ask: `A matrix with the rows (${n(a)}  ${n(b)}) and (${n(c)}  ${n(d)}) is multiplied by the column (${x}, ${y}). Give the result, top first.`, fields: ['top', 'bottom'], answer: [a * x + b * y, c * x + d * y], hints: ['Row times column.', 'Top: first row with the column, multiply in pairs and add.'], steps: [`Top: ${n(a)} × ${x} ${b < 0 ? '−' : '+'} ${Math.abs(b)} × ${y} = ${n(a * x + b * y)}`, `Bottom: ${n(c)} × ${x} + ${d} × ${y} = ${n(c * x + d * y)}`] };
    },
    probability(r) {
        const { int } = kit(r);
        const [a, b, c] = [int(2, 7), int(2, 7), int(1, 6)];
        const t = a + b + c;
        const two = r() < 0.4;
        return { ask: `A bag holds ${a} red, ${b} blue and ${c} green bottle tops. ${two ? 'One is taken, put back, and another is taken. What is the probability that both are red?' : 'One is taken without looking. What is the probability that it is not red?'} Write it like 3/8.`, answer: two ? (a / t) ** 2 : (b + c) / t, tol: 0.1,
            hints: [`How many bottle tops are there altogether? ${t}.`, two ? '“And” means: multiply the two probabilities.' : 'Count those that are not red.'], steps: two ? [`P(red) = frac{${a}}{${t}}`, `P(red and red) = frac{${a}}{${t}} × frac{${a}}{${t}} = frac{${a * a}}{${t * t}}`] : [`Not red: ${b} + ${c} = ${b + c}`, `P(not red) = frac{${b + c}}{${t}}`] };
    },
    vector(r) {
        const { pick } = kit(r);
        const [a, b, c] = pick([[3, 4, 5], [5, 12, 13], [8, 6, 10], [8, 15, 17], [12, 9, 15]]);
        const [x, y] = [r() < 0.5 ? a : -a, r() < 0.5 ? b : -b];
        return { ask: `How long is the vector (${n(x)}, ${n(y)})?`, answer: c, tol: 0.1, hints: ['The two numbers are the short sides of a right-angled triangle.', '√(x² + y²)'], steps: [`${a * a} + ${b * b} = ${c * c}`, `√${c * c} = ${c}`] };
    },
    similar(r) {
        const { int, pick } = kit(r);
        const [stick, shade, k] = [pick([1, 1.5, 2]), pick([2, 2.5, 3]), int(3, 9)];
        return { ask: `A stick ${stick} m high has a shadow ${shade} m long. At the same moment a tree has a shadow ${n(shade * k)} m long. How high is the tree?`, answer: stick * k, unit: 'm', hints: ['The sun makes two similar triangles.', `How many times longer is the tree’s shadow? ${k} times.`], steps: [`${n(shade * k)} ÷ ${shade} = ${k}`, `Height = ${k} × ${stick} = ${n(stick * k)} m`] };
    },

    /* ---------- Physics ---------- */
    density(r) {
        const { pick, int } = kit(r);
        const [name, d] = pick([['aluminium', 2.7], ['iron', 7.9], ['copper', 8.9], ['wood', 0.6], ['glass', 2.5]]);
        const v = int(2, 20) * 10;
        const m = round(d * v);
        if (r() < 0.6) return { ask: `A piece of ${name} has a mass of ${n(m)} g and a volume of ${v} cm³. What is its density?`, answer: d, unit: 'g/cm³', need: true, hints: ['Density tells you the mass of one cubic centimetre.', 'density = frac{mass}{volume}'], steps: [`ρ = frac{${n(m)}}{${v}} = ${d} g/cm³`] };
        return { ask: `The density of ${name} is ${d} g/cm³. What is the mass of ${v} cm³ of it?`, answer: m, unit: 'g', need: true, hints: ['Each cubic centimetre has a mass of ' + d + ' g.', 'mass = density × volume'], steps: [`m = ${d} × ${v} = ${n(m)} g`] };
    },
    speed(r) {
        const { int, pick } = kit(r);
        const [v, t] = [int(4, 18) * 5, pick([0.5, 1.5, 2, 2.5, 3, 4])];
        const kind = pick(['v', 'd', 't']);
        const tri = ['distance = speed × time'];
        if (kind === 'v') return { ask: `A minibus travels ${n(v * t)} km in ${t} hours. What is its average speed?`, answer: v, unit: 'km/h', need: true, hints: ['How many kilometres does it travel in one hour?', 'speed = frac{distance}{time}'], steps: [`v = ${n(v * t)} ÷ ${t} = ${v} km/h`] };
        if (kind === 'd') return { ask: `How far does a bus travel in ${t} hours at ${v} km/h?`, answer: v * t, unit: 'km', need: true, hints: tri, steps: [`d = ${v} × ${t} = ${n(v * t)} km`] };
        return { ask: `How long does a lorry need for ${n(v * t)} km at ${v} km/h?`, answer: t, unit: 'hours', hints: [...tri, 'time = frac{distance}{speed}'], steps: [`t = ${n(v * t)} ÷ ${v} = ${t} hours`] };
    },
    acceleration(r) {
        const { int, pick } = kit(r);
        const [u, a, t] = [int(0, 10), pick([0.5, 1, 1.5, 2, 2.5, 3]), int(2, 10)];
        const v = u + a * t;
        if (r() < 0.5) return { ask: `A bicycle speeds up from ${u} m/s to ${n(v)} m/s in ${t} s. What is its acceleration?`, answer: a, unit: 'm/s²', need: true, hints: ['By how much does the speed change in one second?', 'a = frac{v − u}{t}'], steps: [`v − u = ${n(v)} − ${u} = ${n(v - u)} m/s`, `a = ${n(v - u)} ÷ ${t} = ${a} m/s²`] };
        return { ask: `A car moving at ${u} m/s accelerates at ${a} m/s² for ${t} s. What is its speed then?`, answer: v, unit: 'm/s', need: true, hints: ['Each second the speed grows by the acceleration.', 'v = u + at'], steps: [`at = ${a} × ${t} = ${n(a * t)} m/s`, `v = ${u} + ${n(a * t)} = ${n(v)} m/s`] };
    },
    force(r) {
        const { int, pick } = kit(r);
        const [m, a] = [int(2, 60), pick([0.5, 1, 1.5, 2, 3, 4])];
        if (r() < 0.5) return { ask: `What resultant force gives a mass of ${m} kg an acceleration of ${a} m/s²?`, answer: m * a, unit: 'N', need: true, hints: ['F = ma'], steps: [`F = ${m} × ${a} = ${n(m * a)} N`] };
        const friction = int(1, 9) * 5;
        return { ask: `A box of ${m} kg is pulled with ${n(m * a + friction)} N. Friction is ${friction} N. What is its acceleration?`, answer: a, unit: 'm/s²', need: true, hints: ['Two forces act against each other. What is left?', `Resultant force: ${n(m * a + friction)} − ${friction}`, 'a = frac{F}{m}'], steps: [`Resultant force = ${n(m * a)} N`, `a = ${n(m * a)} ÷ ${m} = ${a} m/s²`] };
    },
    weight(r) {
        const { int } = kit(r);
        const m = int(2, 90);
        return r() < 0.6 ? { ask: `What is the weight of a mass of ${m} kg on Earth? (g = 10 N/kg)`, answer: m * 10, unit: 'N', need: true, hints: ['Weight is a force. Each kilogram is pulled with 10 N.', 'W = mg'], steps: [`W = ${m} × 10 = ${m * 10} N`] }
            : { ask: `A goat weighs ${m * 10} N. What is its mass? (g = 10 N/kg)`, answer: m, unit: 'kg', need: true, hints: ['W = mg. Which one is missing?', 'm = frac{W}{g}'], steps: [`m = ${m * 10} ÷ 10 = ${m} kg`] };
    },
    hooke(r) {
        const { int, pick } = kit(r);
        const [k, e1, f2] = [pick([0.5, 1, 2, 4, 5]), int(2, 8), int(3, 9)];
        return { ask: `A spring stretches ${e1} cm with a load of ${n(k * e1)} N. How far does it stretch with ${n(k * (e1 + f2))} N, if it stays below its elastic limit?`, answer: e1 + f2, unit: 'cm', hints: ['Extension is proportional to the load.', `How many newtons stretch it by 1 cm? ${k} N.`], steps: [`k = ${n(k * e1)} ÷ ${e1} = ${k} N/cm`, `e = ${n(k * (e1 + f2))} ÷ ${k} = ${e1 + f2} cm`] };
    },
    moment(r) {
        const { int, pick } = kit(r);
        const [f1, d1, d2] = [int(2, 12) * 10, pick([0.5, 1, 1.5, 2]), pick([0.5, 1, 2, 2.5])];
        return { ask: `A force of ${f1} N pushes down ${d1} m to the left of the pivot of a beam. Which force ${d2} m to the right balances it?`, answer: f1 * d1 / d2, unit: 'N', need: true, hints: ['When balanced, clockwise and anticlockwise moments are equal.', 'moment = force × distance from the pivot', `The left moment is ${n(f1 * d1)} N m.`], steps: [`Left: ${f1} × ${d1} = ${n(f1 * d1)} N m`, `F × ${d2} = ${n(f1 * d1)}, so F = ${n(f1 * d1 / d2)} N`] };
    },
    pressure(r) {
        const { int, pick } = kit(r);
        const [f, a] = [int(2, 40) * 20, pick([0.02, 0.04, 0.05, 0.1, 0.2, 0.5])];
        return { ask: `A box pushes on the floor with ${f} N over an area of ${a} m². What pressure does it make?`, answer: f / a, unit: 'Pa', hints: ['Pressure tells you the force on each square metre.', 'P = frac{F}{A}'], steps: [`P = ${f} ÷ ${a} = ${n(f / a)} Pa (N/m²)`] };
    },
    'liquid-pressure'(r) {
        const { int } = kit(r);
        const h = int(2, 40);
        return { ask: `What pressure does the water of Lake Malawi make at a depth of ${h} m? (density 1,000 kg/m³, g = 10 N/kg)`, answer: h * 10000, unit: 'Pa', hints: ['Only the depth, the density and g matter, not the shape.', 'P = hρg'], steps: [`P = ${h} × 1,000 × 10 = ${n(h * 10000)} Pa`] };
    },
    'gas-law'(r) {
        const { int, pick } = kit(r);
        if (r() < 0.5) { const [p, v, k] = [int(1, 5) * 100, int(2, 12) * 10, pick([2, 4, 5])]; return { ask: `A gas has a volume of ${v * k} cm³ at a pressure of ${p} kPa. It is pressed together to ${v} cm³ at the same temperature. What is the pressure now?`, answer: p * k, unit: 'kPa', need: true, hints: ["Temperature stays the same: Boyle's law.", 'P_1V_1 = P_2V_2'], steps: [`${p} × ${v * k} = P_2 × ${v}`, `P_2 = ${n(p * v * k)} ÷ ${v} = ${n(p * k)} kPa`] }; }
        const [v, t] = [int(2, 9) * 30, int(0, 5) * 10 + 27];
        const t2 = (t + 273) * 1.5 - 273;
        return { ask: `A gas fills ${v} cm³ at ${t} °C. What is its volume at ${n(t2)} °C, at the same pressure?`, answer: v * 1.5, unit: 'cm³', hints: ['Change both temperatures to kelvin first.', `${t} °C = ${t + 273} K and ${n(t2)} °C = ${n(t2 + 273)} K`, 'frac{V_1}{T_1} = frac{V_2}{T_2}'], steps: [`T_1 = ${t + 273} K, T_2 = ${n(t2 + 273)} K`, `V_2 = ${v} × ${n(t2 + 273)} ÷ ${t + 273} = ${n(v * 1.5)} cm³`] };
    },
    work(r) {
        const { int } = kit(r);
        const [f, d, t] = [int(2, 20) * 20, int(2, 12), int(2, 10)];
        if (r() < 0.5) return { ask: `${kit(r).pick(people)} pushes a wheelbarrow with ${f} N for ${d} m. How much work is done?`, answer: f * d, unit: 'J', need: true, hints: ['Work = force × distance in the direction of the force.'], steps: [`W = ${f} × ${d} = ${n(f * d)} J`] };
        return { ask: `A motor lifts a load of ${f} N by ${d} m in ${t} s. What is its power?`, answer: f * d / t, unit: 'W', need: true, hints: ['Find the work first.', 'power = frac{work}{time}'], steps: [`Work = ${f} × ${d} = ${n(f * d)} J`, `P = ${n(f * d)} ÷ ${t} = ${n(f * d / t)} W`] };
    },
    kinetic(r) {
        const { int } = kit(r);
        const [m, v, h] = [int(1, 20) * 2, int(2, 12), int(2, 20)];
        if (r() < 0.5) return { ask: `What is the kinetic energy of a mass of ${m} kg moving at ${v} m/s?`, answer: m * v * v / 2, unit: 'J', need: true, hints: ['Only the speed is squared.', 'KE = ½mv²'], steps: [`v^2 = ${v * v}`, `KE = ½ × ${m} × ${v * v} = ${n(m * v * v / 2)} J`] };
        return { ask: `How much potential energy does a mass of ${m} kg gain when it is lifted ${h} m? (g = 10 N/kg)`, answer: m * 10 * h, unit: 'J', need: true, hints: ['It is the work done against the weight.', 'PE = mgh'], steps: [`PE = ${m} × 10 × ${h} = ${n(m * 10 * h)} J`] };
    },
    machine(r) {
        const { int, pick } = kit(r);
        const vr = int(2, 6);
        const eff = pick([60, 75, 80, 90]);
        const effort = int(2, 10) * 10;
        const load = vr * eff / 100 * effort;
        return { ask: `A pulley system has a velocity ratio of ${vr}. An effort of ${effort} N lifts a load of ${n(load)} N. What is its efficiency, in percent?`, answer: eff, unit: '%', hints: ['First find the mechanical advantage: load ÷ effort.', 'efficiency = frac{MA}{VR} × 100%'], steps: [`MA = ${n(load)} ÷ ${effort} = ${n(load / effort)}`, `Efficiency = ${n(load / effort)} ÷ ${vr} × 100 = ${eff}%`] };
    },
    ohm(r) {
        const { int, pick } = kit(r);
        const [i, R] = [pick([0.2, 0.25, 0.5, 1, 1.5, 2, 3]), int(2, 24)];
        const kind = pick(['v', 'i', 'r']);
        if (kind === 'v') return { ask: `A current of ${i} A flows through a resistor of ${R} Ω. What is the voltage across it?`, answer: i * R, unit: 'V', need: true, hints: ['V = IR'], steps: [`V = ${i} × ${R} = ${n(i * R)} V`] };
        if (kind === 'i') return { ask: `A resistor of ${R} Ω is joined to ${n(i * R)} V. What current flows?`, answer: i, unit: 'A', need: true, hints: ['V = IR. Which one is missing?', 'I = frac{V}{R}'], steps: [`I = ${n(i * R)} ÷ ${R} = ${i} A`] };
        return { ask: `A lamp lets ${i} A through at ${n(i * R)} V. What is its resistance?`, answer: R, unit: 'Ω', need: true, hints: ['R = frac{V}{I}'], steps: [`R = ${n(i * R)} ÷ ${i} = ${R} Ω`] };
    },
    resistors(r) {
        const { pick, int } = kit(r);
        if (r() < 0.4) { const [a, b, c] = [int(1, 12), int(1, 12), int(1, 12)]; return { ask: `Resistors of ${a} Ω, ${b} Ω and ${c} Ω are joined in series. What is the total resistance?`, answer: a + b + c, unit: 'Ω', hints: ['In series the current must go through all of them.'], steps: [`R = ${a} + ${b} + ${c} = ${a + b + c} Ω`] }; }
        const [a, b] = pick([[2, 2], [3, 6], [4, 4], [4, 12], [6, 12], [10, 15], [6, 6], [20, 30], [8, 24], [5, 20]]);
        return { ask: `Resistors of ${a} Ω and ${b} Ω are joined in parallel. What is the total resistance?`, answer: a * b / (a + b), unit: 'Ω', hints: [`It must be less than ${Math.min(a, b)} Ω: the current has two ways.`, 'frac{1}{R} = frac{1}{R_1} + frac{1}{R_2}', 'For two: R = frac{product}{sum}'], steps: [`R = frac{${a} × ${b}}{${a} + ${b}} = frac{${a * b}}{${a + b}}`, `R = ${n(a * b / (a + b))} Ω`] };
    },
    power(r) {
        const { pick, int } = kit(r);
        const [thing, w] = pick([['kettle', 2000], ['cooker plate', 1500], ['iron', 1000], ['television', 100], ['fridge', 200]]);
        const h = int(2, 10);
        const price = pick([100, 120, 150, 200]);
        return { ask: `A ${thing} of ${n(w)} W runs for ${h} hours. One unit (kWh) costs K${price}. What does it cost, in kwacha?`, answer: w / 1000 * h * price, unit: 'kwacha', hints: ['Change watts to kilowatts.', 'units = kilowatts × hours'], steps: [`${n(w)} W = ${w / 1000} kW`, `Energy = ${w / 1000} × ${h} = ${n(w / 1000 * h)} kWh`, `Cost = ${n(w / 1000 * h)} × ${price} = K${n(w / 1000 * h * price)}`] };
    },
    wave(r) {
        const { int, pick } = kit(r);
        const [f, l] = [int(2, 50) * 10, pick([0.5, 0.8, 1.5, 2, 2.5])];
        return r() < 0.5 ? { ask: `A wave has a frequency of ${f} Hz and a wavelength of ${l} m. How fast does it travel?`, answer: f * l, unit: 'm/s', need: true, hints: ['Each second, that many waves pass, each one wavelength long.', 'v = fλ'], steps: [`v = ${f} × ${l} = ${n(f * l)} m/s`] }
            : { ask: `A wave travels at ${n(f * l)} m/s with a frequency of ${f} Hz. What is its wavelength?`, answer: l, unit: 'm', hints: ['v = fλ', 'λ = frac{v}{f}'], steps: [`λ = ${n(f * l)} ÷ ${f} = ${l} m`] };
    },
    refraction(r) {
        const { int } = kit(r);
        const real = int(4, 15) * 4;
        const which = r() < 0.5 ? ['water', 4 / 3, '1.33'] : ['glass', 1.5, '1.5'];
        return { ask: `A coin lies under ${real} cm of ${which[0]}. It seems to be only ${n(real / which[1], 1)} cm deep. What is the refractive index of ${which[0]}?`, answer: which[1], tol: 2, hints: ['Light bends away from the normal as it leaves, so things look less deep.', 'n = frac{real depth}{apparent depth}'], steps: [`n = ${real} ÷ ${n(real / which[1], 1)} = ${which[2]}`] };
    },
    heat(r) {
        const { int, pick } = kit(r);
        const [name, c] = pick([['water', 4200], ['aluminium', 900], ['copper', 400], ['iron', 450]]);
        const [m, t] = [pick([0.5, 1, 2, 3]), int(2, 8) * 10];
        return { ask: `How much heat warms ${m} kg of ${name} by ${t} °C? (specific heat capacity ${n(c)} J/(kg °C))`, answer: m * c * t, unit: 'J', hints: ['It takes ' + n(c) + ' J to warm one kilogram by one degree.', 'Q = mcθ'], steps: [`Q = ${m} × ${n(c)} × ${t} = ${n(m * c * t)} J`] };
    },
    'half-life'(r) {
        const { int, pick } = kit(r);
        const [k, h, left] = [int(2, 5), pick([3, 5, 8, 10, 14]), pick([5, 10, 20, 25])];
        const start = left * 2 ** k;
        return r() < 0.5 ? { ask: `A radioactive sample of ${start} g has a half-life of ${h} days. How much is left after ${h * k} days?`, answer: left, unit: 'g', hints: [`How many half-lives are ${h * k} days?`, `Halve it ${k} times.`], steps: [`${h * k} ÷ ${h} = ${k} half-lives`, `${Array.from({ length: k + 1 }, (_, i) => start / 2 ** i).join(' → ')} g`] }
            : { ask: `The count rate of a source falls from ${start} to ${left} per second in ${h * k} hours. What is its half-life, in hours?`, answer: h, unit: 'hours', hints: [`How many times must you halve ${start} to reach ${left}?`, `${k} times, in ${h * k} hours.`], steps: [Array.from({ length: k + 1 }, (_, i) => start / 2 ** i).join(' → '), `${k} half-lives = ${h * k} hours, so one is ${h} hours.`] };
    },
    nucleus(r) {
        const { pick } = kit(r);
        const [name, a, z] = pick([['Uranium-238', 238, 92], ['Radium-226', 226, 88], ['Thorium-232', 232, 90], ['Polonium-210', 210, 84], ['Carbon-14', 14, 6], ['Strontium-90', 90, 38]]);
        if (a < 200) return { ask: `${name} has ${z} protons and sends out a beta particle. Give the mass number and the proton number of what is left.`, fields: ['mass number', 'proton number'], answer: [a, z + 1], hints: ['In beta decay a neutron becomes a proton and an electron.', 'The electron leaves. What happens to the number of protons?'], steps: [`The mass number stays ${a}.`, `One more proton: ${z} + 1 = ${z + 1}`] };
        return { ask: `${name} has ${z} protons and sends out an alpha particle. Give the mass number and the proton number of what is left.`, fields: ['mass number', 'proton number'], answer: [a - 4, z - 2], hints: ['An alpha particle is a helium nucleus.', 'It takes 2 protons and 2 neutrons away.'], steps: [`Mass number: ${a} − 4 = ${a - 4}`, `Proton number: ${z} − 2 = ${z - 2}`] };
    },
    units(r) {
        const { pick, int } = kit(r);
        const [from, to, k] = pick([['km', 'm', 1000], ['m', 'cm', 100], ['kg', 'g', 1000], ['hours', 'minutes', 60], ['m²', 'cm²', 10000], ['litres', 'cm³', 1000]]);
        const x = int(2, 90) / pick([1, 2, 10]);
        return r() < 0.5 ? { ask: `Change ${n(x)} ${from} to ${to}.`, answer: x * k, unit: to, hints: [`1 ${from === 'hours' ? 'hour' : from} = ${n(k)} ${to}`, 'Smaller units: you need more of them, so multiply.'], steps: [`${n(x)} × ${n(k)} = ${n(x * k)} ${to}`] }
            : { ask: `Change ${n(x * k)} ${to} to ${from}.`, answer: x, unit: from, hints: [`${n(k)} ${to} = 1 ${from === 'hours' ? 'hour' : from}`, 'Larger units: you need fewer of them, so divide.'], steps: [`${n(x * k)} ÷ ${n(k)} = ${n(x)} ${from}`] };
    },

    /* ---------- Chemistry ---------- */
    balance(r) {
        const { left, right, c } = kit(r).pick(EQUATIONS);
        const all = [...left, ...right];
        const show = (k) => all.map((f, i) => `${k[i] === 1 ? '' : k[i]}${sub(f)}`);
        const s = show(c);
        return { ask: `Balance: ${left.map(sub).join(' + ')} → ${right.map(sub).join(' + ')}. Write 1 where nothing is needed.`, fields: all.map(sub), answer: c,
            hints: ['Only the numbers in front may change, never the small ones.', 'Count each kind of atom on both sides. Start with the one that appears least often.', 'Leave oxygen and hydrogen until last.'],
            steps: [`${s.slice(0, left.length).join(' + ')} → ${s.slice(left.length).join(' + ')}`, Object.entries(atoms(left, c)).map(([a, k]) => `${a}: ${k} = ${k}`).join(', ')] };
    },
    mr(r) {
        const f = kit(r).pick(['H2O', 'CO2', 'NaOH', 'CaCO3', 'H2SO4', 'NH3', 'MgO', 'CuSO4', 'HNO3', 'Ca(OH)2', 'NH4NO3', 'NaCl']);
        const a = count(f);
        return { ask: `What is the relative formula mass of ${sub(f)}? (${Object.keys(a).map((x) => `${x} = ${AR[x]}`).join(', ')})`, answer: mass(f), tol: 0, hints: ['How many atoms of each kind are there?', 'Add the masses of all the atoms.'], steps: [Object.entries(a).map(([x, k]) => `${k} × ${AR[x]}`).join(' + ') + ` = ${mass(f)}`] };
    },
    moles(r) {
        const { pick } = kit(r);
        const f = pick(['H2O', 'CO2', 'NaOH', 'CaCO3', 'NH3', 'MgO', 'NaCl']);
        const k = pick([0.1, 0.2, 0.25, 0.5, 2, 3, 4]);
        return r() < 0.5 ? { ask: `What is the mass of ${k} mol of ${sub(f)}? (M_{r} = ${mass(f)})`, answer: k * mass(f), unit: 'g', hints: [`One mole has a mass of ${mass(f)} g.`, 'mass = moles × molar mass'], steps: [`m = ${k} × ${mass(f)} = ${n(k * mass(f))} g`] }
            : { ask: `How many moles are ${n(k * mass(f))} g of ${sub(f)}? (M_{r} = ${mass(f)})`, answer: k, unit: 'mol', hints: [`One mole has a mass of ${mass(f)} g.`, 'n = frac{m}{M}'], steps: [`n = ${n(k * mass(f))} ÷ ${mass(f)} = ${k} mol`] };
    },
    concentration(r) {
        const { pick } = kit(r);
        const [c, v] = [pick([0.1, 0.2, 0.5, 1, 2]), pick([100, 200, 250, 500])];
        return r() < 0.5 ? { ask: `${n(c * v / 1000)} mol of salt is dissolved to make ${v} cm³ of solution. What is the concentration?`, answer: c, unit: 'mol/dm³', hints: ['1 dm³ = 1,000 cm³', 'c = frac{n}{V}'], steps: [`V = ${v} ÷ 1,000 = ${v / 1000} dm³`, `c = ${n(c * v / 1000)} ÷ ${v / 1000} = ${c} mol/dm³`] }
            : { ask: `How many moles are in ${v} cm³ of a solution of ${c} mol/dm³?`, answer: c * v / 1000, unit: 'mol', hints: ['Change cm³ to dm³ first.', 'n = cV'], steps: [`V = ${v / 1000} dm³`, `n = ${c} × ${v / 1000} = ${n(c * v / 1000)} mol`] };
    },
    atom(r) {
        const { pick } = kit(r);
        const [name, a, z] = pick([['Sodium', 23, 11], ['Oxygen', 16, 8], ['Chlorine', 35, 17], ['Magnesium', 24, 12], ['Aluminium', 27, 13], ['Calcium', 40, 20], ['Carbon', 12, 6], ['Nitrogen', 14, 7], ['Potassium', 39, 19]]);
        const shells = [2, 8, 8, 2].reduce((o, m) => { const k = Math.min(m, z - o.reduce((s, x) => s + x, 0)); return k > 0 ? [...o, k] : o; }, []);
        if (r() < 0.5) return { ask: `${name} has the mass number ${a} and the atomic number ${z}. How many protons, neutrons and electrons does one atom have?`, fields: ['protons', 'neutrons', 'electrons'], answer: [z, a - z, z], hints: ['The atomic number counts the protons.', 'Protons and neutrons together make the mass number.', 'An atom is neutral.'], steps: [`Protons: ${z}; electrons: ${z}`, `Neutrons: ${a} − ${z} = ${a - z}`] };
        return { ask: `${name} has the atomic number ${z}. How many electrons are in its outer shell?`, answer: shells.at(-1), tol: 0, hints: ['Fill the shells from the inside: 2, then 8, then 8.', `There are ${z} electrons to place.`], steps: [`Arrangement: ${shells.join('.')}`, `Outer shell: ${shells.at(-1)}`] };
    },
    formula(r) {
        const { pick } = kit(r);
        const [m, mc] = pick([['Na', 1], ['K', 1], ['Mg', 2], ['Ca', 2], ['Al', 3], ['Fe', 3], ['Zn', 2]]);
        const [x, xc] = pick([['Cl', 1], ['O', 2], ['OH', 1], ['SO4', 2], ['NO3', 1], ['CO3', 2]]);
        const l = mc * xc / gcd(mc, xc);
        const ion = (k, s) => (k === 1 ? s : `${k}${s}`);
        return { ask: `An ionic compound is made of ${m}^{${ion(mc, '+')}} and ${sub(x)}^{${ion(xc, '−')}} ions. How many of each are in its formula?`, fields: [m, sub(x)], answer: [l / mc, l / xc], hints: ['The charges must add up to zero.', `The smallest number that ${mc} and ${xc} both go into is ${l}.`], steps: [`${l / mc} × ${mc} = ${l} positive, ${l / xc} × ${xc} = ${l} negative`, `Formula: ${m}${l / mc > 1 ? `_${l / mc}` : ''}${l / xc > 1 ? (x.length > 2 || x === 'OH' ? `(${sub(x)})_${l / xc}` : `${sub(x)}_${l / xc}`) : sub(x)}`] };
    },
    'percent-mass'(r) {
        const [f, e] = kit(r).pick([['NH4NO3', 'N'], ['CaCO3', 'Ca'], ['H2O', 'O'], ['CO2', 'C'], ['MgO', 'Mg'], ['CuSO4', 'Cu'], ['NH3', 'N'], ['CO(NH2)2', 'N']]);
        const part = count(f)[e] * AR[e];
        return { ask: `What percentage of the mass of ${sub(f)} is ${e}? (${Object.keys(count(f)).map((x) => `${x} = ${AR[x]}`).join(', ')})`, answer: part / mass(f) * 100, unit: '%', hints: ['Find the relative formula mass first.', `How much of it comes from ${e}?`], steps: [`M_{r} = ${mass(f)}`, `${e}: ${count(f)[e]} × ${AR[e]} = ${part}`, `${part} ÷ ${mass(f)} × 100 = ${n(part / mass(f) * 100, 1)}%`] };
    },
    rate(r) {
        const { int } = kit(r);
        const [v, t] = [int(2, 12) * 12, int(2, 6) * 10];
        return { ask: `A reaction gives ${v} cm³ of gas in ${t} s. What is its average rate?`, answer: v / t, unit: 'cm³/s', hints: ['How much gas is made in one second?', 'rate = frac{volume}{time}'], steps: [`${v} ÷ ${t} = ${n(v / t, 2)} cm³/s`] };
    },
    homologous(r) {
        const { pick, int, mix } = kit(r);
        const stems = ['meth', 'eth', 'prop', 'but', 'pent', 'hex'];
        const k = int(2, 6);
        const cn = (x, t) => `C${x > 1 ? `_${x}` : ''}${t}`;
        const S = { alkane: [(x) => cn(x, `H_${2 * x + 2}`), (x) => `${stems[x - 1]}ane`], alkene: [(x) => cn(x, `H_${2 * x}`), (x) => `${stems[x - 1]}ene`], alkanol: [(x) => cn(x, `H_${2 * x + 1}OH`), (x) => `${stems[x - 1]}anol`], 'alkanoic acid': [(x) => (x === 2 ? 'CH_3COOH' : `${cn(x - 1, `H_${2 * x - 1}`)}COOH`), (x) => `${stems[x - 1]}anoic acid`] };
        const t = pick(Object.keys(S));
        const wrong = Object.keys(S).filter((o) => o !== t).map((o) => S[o][1](k));
        const right = S[t][1](k);
        return { ask: `What is ${S[t][0](k)} called?`, options: mix([right, ...wrong]), answer: right, hints: [`Count the carbon atoms: ${k}.`, 'Which ending belongs to this family?'], steps: [`${k} carbon atoms: “${stems[k - 1]}-”`, `${S[t][0](k)} belongs to the ${t}s, so it is ${right}.`] };
    },

    /* ---------- Agriculture and biology ---------- */
    'farm-area'(r) {
        const { int, pick } = kit(r);
        const [ha, bags] = [pick([0.4, 0.5, 1, 1.5, 2, 2.5]), pick([2, 3, 4])];
        if (r() < 0.5) return { ask: `A farmer needs ${bags} bags of fertiliser for each hectare. How many bags are needed for ${ha} hectare${ha > 1 ? 's' : ''}?`, answer: bags * ha, unit: 'bags', hints: ['Is the field larger or smaller than one hectare?', 'bags for one hectare × number of hectares'], steps: [`${bags} × ${ha} = ${n(bags * ha)} bags`] };
        const [row, gap] = [pick([0.75, 0.9]), 0.25];
        const [l, w] = [int(2, 6) * 10, row * int(10, 30)];
        return { ask: `Maize is planted on a plot ${l} m by ${n(w)} m, with rows ${row} m apart and one plant every ${gap} m. About how many plants are there? (area of the plot ÷ area for one plant)`, answer: l * w / (row * gap), unit: 'plants', hints: ['How much ground does one plant get?', `One plant: ${row} m × ${gap} m`], steps: [`One plant: ${row} × ${gap} = ${n(row * gap, 4)} m²`, `Plot: ${l} × ${n(w)} = ${n(l * w)} m²`, `${n(l * w)} ÷ ${n(row * gap, 4)} = ${n(l * w / (row * gap))} plants`] };
    },
    'farm-profit'(r) {
        const { int } = kit(r);
        const [bags, price, seed, fert, labour] = [int(10, 40), int(20, 45) * 1000, int(10, 30) * 1000, int(5, 15) * 10000, int(4, 15) * 10000 / 2];
        const cost = seed + fert + labour;
        return { ask: `A farmer sells ${bags} bags of maize at K${n(price)} each. Seed cost K${n(seed)}, fertiliser K${n(fert)} and labour K${n(labour)}. What is the gross margin, in kwacha?`, answer: bags * price - cost, unit: 'kwacha', hints: ['How much money comes in?', 'Add up the variable costs.', 'gross margin = income − variable costs'], steps: [`Income: ${bags} × ${n(price)} = K${n(bags * price)}`, `Costs: K${n(cost)}`, `Gross margin: K${n(bags * price - cost)}`] };
    },
    punnett(r) {
        const { pick } = kit(r);
        const [trait, T, other] = pick([['tall', 'T', 'short'], ['round-seeded', 'R', 'wrinkled'], ['purple-flowered', 'P', 'white']]);
        const s = T.toLowerCase();
        const [a, b, dom] = pick([[T + s, T + s, 75], [T + s, s + s, 50], [T + T, s + s, 100], [T + T, T + s, 100]]);
        const wantDom = r() < 0.5;
        const grid = [...a].flatMap((x) => [...b].map((y) => [x, y].sort().join('')));
        return { ask: `${T} (${trait}) is dominant over ${s} (${other}). A plant ${a} is crossed with a plant ${b}. What percentage of the offspring is likely to be ${wantDom ? trait : other}?`, answer: wantDom ? dom : 100 - dom, unit: '%', tol: 0, hints: ['Draw a Punnett square with the gametes of each parent.', `A plant is ${other} only when it is ${s}${s}.`], steps: [`Offspring: ${grid.join(', ')}`, `${wantDom ? `With at least one ${T}` : `${s}${s}`}: ${(wantDom ? dom : 100 - dom) / 25} of 4 = ${wantDom ? dom : 100 - dom}%`] };
    },
    magnification(r) {
        const { int, pick } = kit(r);
        const [real, k] = [pick([0.05, 0.1, 0.2, 0.5]), int(2, 10) * 50];
        return { ask: `A cell ${real} mm wide is drawn ${n(real * k)} mm wide. What is the magnification?`, answer: k, hints: ['How many times larger is the drawing?', 'magnification = frac{size of the drawing}{real size}'], steps: [`${n(real * k)} ÷ ${real} = ${n(k)}, written × ${n(k)}`] };
    },
    population(r) {
        const { int } = kit(r);
        if (r() < 0.5) { const [start, b, d, i] = [int(10, 60) * 10, int(10, 60), int(5, 30), int(0, 15)]; return { ask: `A herd of ${start} impala has ${b} births and ${d} deaths in a year, and ${i} animals come from elsewhere. How many are there at the end of the year?`, answer: start + b - d + i, tol: 0, hints: ['Which numbers make the herd grow?', 'start + births + arrivals − deaths'], steps: [`${start} + ${b} + ${i} − ${d} = ${start + b - d + i}`] }; }
        const [per, area] = [int(3, 14), int(2, 20) * 50];
        return { ask: `In ten squares of 1 m² there are ${per * 10} blackjack plants altogether. About how many grow in a field of ${n(area)} m²?`, answer: per * area, tol: 0, hints: ['How many are there in one square, on average?', 'average for 1 m² × area'], steps: [`${per * 10} ÷ 10 = ${per} plants for each m²`, `${per} × ${n(area)} = ${n(per * area)}`] };
    },
};

/* ---------- Formulae ---------- */

const AR = { H: 1, C: 12, N: 14, O: 16, Na: 23, Mg: 24, Al: 27, S: 32, Cl: 35.5, K: 39, Ca: 40, Fe: 56, Cu: 64, Zn: 65 };
/** "Ca(OH)2" → { Ca: 1, O: 2, H: 2 } */
export function count(f) {
    const out = {};
    f.replace(/\(([^)]+)\)(\d*)|([A-Z][a-z]?)(\d*)/g, (_, group, k, a, m) => {
        if (group) Object.entries(count(group)).forEach(([x, c]) => { out[x] = (out[x] ?? 0) + c * Number(k || 1); });
        else out[a] = (out[a] ?? 0) + Number(m || 1);
    });
    return out;
}
const mass = (f) => Object.entries(count(f)).reduce((s, [a, k]) => s + AR[a] * k, 0);
const sub = (f) => f.replace(/([A-Za-z)])(\d+)/g, '$1_$2');
/** The atoms of some formulae with their numbers in front. */
export function atoms(list, c) {
    const out = {};
    list.forEach((f, i) => Object.entries(count(f)).forEach(([a, k]) => { out[a] = (out[a] ?? 0) + k * c[i]; }));
    return out;
}
export const EQUATIONS = [
    [['H2', 'O2'], ['H2O'], [2, 1, 2]], [['Mg', 'O2'], ['MgO'], [2, 1, 2]], [['N2', 'H2'], ['NH3'], [1, 3, 2]], [['Na', 'Cl2'], ['NaCl'], [2, 1, 2]], [['Fe', 'Cl2'], ['FeCl3'], [2, 3, 2]],
    [['CH4', 'O2'], ['CO2', 'H2O'], [1, 2, 1, 2]], [['C3H8', 'O2'], ['CO2', 'H2O'], [1, 5, 3, 4]], [['C2H4', 'O2'], ['CO2', 'H2O'], [1, 3, 2, 2]], [['C2H5OH', 'O2'], ['CO2', 'H2O'], [1, 3, 2, 3]],
    [['Zn', 'HCl'], ['ZnCl2', 'H2'], [1, 2, 1, 1]], [['Na', 'H2O'], ['NaOH', 'H2'], [2, 2, 2, 1]], [['CaCO3', 'HCl'], ['CaCl2', 'H2O', 'CO2'], [1, 2, 1, 1, 1]], [['NaOH', 'H2SO4'], ['Na2SO4', 'H2O'], [2, 1, 1, 2]],
    [['Al', 'O2'], ['Al2O3'], [4, 3, 2]], [['Fe2O3', 'CO'], ['Fe', 'CO2'], [1, 3, 2, 3]], [['KClO3'], ['KCl', 'O2'], [2, 2, 3]], [['H2O2'], ['H2O', 'O2'], [2, 2, 1]], [['C6H12O6', 'O2'], ['CO2', 'H2O'], [1, 6, 6, 6]],
    [['Mg', 'HCl'], ['MgCl2', 'H2'], [1, 2, 1, 1]], [['Ca', 'H2O'], ['Ca(OH)2', 'H2'], [1, 2, 1, 1]],
].map(([left, right, c]) => ({ left, right, c }));

/** A new question, or null when there is no such maker. */
export const make = (key, r = Math.random) => (Object.hasOwn(DRILLS, key) ? DRILLS[key](r) : null);
