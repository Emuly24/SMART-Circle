/**
 * Marking on the device. It gives the same marks as Application\Assessments\Marker in PHP: tests/fixtures/marking.json is
 * read by both tests. Returns 'got_it', 'partly' (right number, unit missing or wrong; or right at the second try) or 'not_yet'.
 */
export function normaliseText(s) {
    return s.trim().toLowerCase().replace(/[\u2018\u2019]/g, "'").replace(/\s+/gu, ' ').replace(/[ .!?,;:]+$/, '');
}

export function normaliseUnit(unit) {
    const u = unit.trim().replaceAll('²', '2').replaceAll('³', '3').replaceAll('·', '').replaceAll('−', '-').replace(/[\^ *]/g, '');
    return ['ohm', 'ohms', 'Ω'].includes(u) ? 'Ω' : u;
}

/** "2.5", "2,500", "-0.75 m/s", "3.2e4 J", "1/2" @returns {[number, string]|null} */
export function parseNumber(answer) {
    const a = answer.replaceAll('\u2212', '-').replaceAll('\u00d7', 'x').trim();
    let m = a.match(/^(-?\d+)\s*\/\s*(\d+)\s*(.*)$/su);
    if (m && Number(m[2]) !== 0) return [Number(m[1]) / Number(m[2]), m[3].trim()];
    m = a.match(/^(-?(?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d+)?(?:\s*(?:e|x\s*10\^?)\s*-?\d+)?)\s*(.*)$/isu);
    if (!m) return null;
    const n = Number(m[1].replace(/[, ]/g, '').replace(/x10\^?/i, 'e'));
    return Number.isFinite(n) ? [n, m[2].trim()] : null;
}

export function numeric(data, answer) {
    const parsed = parseNumber(answer);
    if (!parsed || !Number.isFinite(data.answer)) return 'not_yet';
    const near = Math.max(Math.abs(data.answer) * Math.max(0, data.tolerance_pct ?? 1) / 100, 1e-9);
    if (Math.abs(parsed[0] - data.answer) > near) return 'not_yet';
    const want = normaliseUnit(data.unit ?? '');
    return data.unit_required && want !== '' && normaliseUnit(parsed[1]) !== want ? 'partly' : 'got_it';
}

/** @returns {'got_it'|'partly'|'not_yet'|null} null: the student compares it with the model answer */
export function check(type, data, answer) {
    const a = String(answer).trim();
    if (type === 'short_text' || type === 'drawing') return null;
    if (a === '') return 'not_yet';
    if (type === 'mcq') return a === String(data.correct) ? 'got_it' : 'not_yet';
    if (type === 'grammar_fill') return (data.accepted ?? []).some((x) => normaliseText(x) === normaliseText(a)) ? 'got_it' : 'not_yet';
    if (type === 'numeric') return numeric(data, a);
    if (type === 'fields') return a.split(',').every((v, i) => Number(v) === data.answer[i]) ? 'got_it' : 'not_yet';
    return 'not_yet';
}
