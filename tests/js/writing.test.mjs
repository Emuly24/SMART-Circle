// The writing studio: every model passes its own checklist, common slips are found, and no words are lost between devices.
import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { check, paragraphs, words } from '../../public/assets/js/writing/checks.js';
import { copyName, merge } from '../../public/assets/js/writing/store.js';

const root = fileURLToPath(new URL('../../', import.meta.url));
const guides = JSON.parse(execFileSync('php', ['-r', 'require $argv[1] . "/src/Data/WritingGuides.php"; echo json_encode((new SmartCircle\\Data\\WritingGuides($argv[1] . "/database/writing"))->all());', root], { maxBuffer: 1e8 }));
for (const g of Object.values(guides)) g.parts = Object.values(g.parts);
const model = (g) => Object.fromEntries(Object.entries(g.model.parts).map(([k, p]) => [k, p.text.replaceAll('{subject}', 'Physics').replaceAll('{SUBJECT}', 'PHYSICS')]));
const of = (g, text, id) => check(g, text).find((c) => c.id === id);

test('every model passes the checklist of its kind', () => {
    assert.equal(Object.keys(guides).length, 10);
    for (const [kind, g] of Object.entries(guides)) {
        const list = check(g, model(g));
        assert.ok(list.length >= 9, kind);
        assert.deepEqual(list.filter((c) => c.ok !== true && c.id !== 'own').map((c) => [kind, c.id, c.tip]), []);
    }
});

test('the ready letter asks for the writer’s own names', () => {
    const g = guides['letter-to-a-teacher'];
    assert.equal(of(g, model(g), 'own').part, 'address');
    const own = { address: 'Box 1, Zomba\n3 May 2026', their_address: 'Mrs G. Banda\nMulunguzi', greeting: 'Dear Mrs Banda,', why: 'You stayed after class to help me.', close: 'Yours sincerely,\nT. Phiri' };
    assert.equal(of(g, { ...model(g), ...own }, 'own').ok, true);
});

test('an empty page is not a mistake', () => {
    for (const g of Object.values(guides)) assert.ok(check(g, {}).every((c) => c.ok === null));
});

test('what is wrong is found, with the place', () => {
    const g = guides['business-letter'];
    const m = model(g);
    const wrong = (change, id) => { const c = of(g, { ...m, ...change }, id); assert.equal(c.ok, false, id); return c; };
    assert.match(wrong({ close: 'Yours sincerely,\nL. Mwale' }, 'close').tip, /faithfully/);
    assert.equal(of(g, { ...m, greeting: 'Dear Mrs Banda,', close: 'Yours sincerely,\nL. Mwale' }, 'close').ok, true);
    wrong({ subject: 'Application for work.' }, 'subject');
    assert.match(wrong({ opening: "I'm writing to ask for work." }, 'short-forms').tip, /I'm/);
    wrong({ opening: 'I am writing to you!' }, 'calm');
    assert.match(wrong({ ending: 'I look forward to hear from you.' }, 'slips').tip, /hearing/);
    assert.match(wrong({ ending: 'Please tell me the the time.' }, 'slips').tip, /twice/);
    assert.match(wrong({ ending: 'Can u tell me?' }, 'texting').tip, /u/);
    assert.match(wrong({ opening: 'I am here. please help me.' }, 'capitals').tip, /please/);
    wrong({ opening: 'Yesterday i came to your shop.' }, 'i');
    wrong({ opening: 'I am writing to ask for work' }, 'stops');
    assert.equal(wrong({ their_address: '' }, 'parts').part, 'their_address');
    assert.match(wrong({ middle: 'I can read. I can write. I can count. Then I rest.' }, 'starts').tip, /“I”/);
    assert.match(of(g, { ...m, middle: 'Yes.' }, 'length').tip, /more to go/);
});

test('good English is left alone', () => {
    const g = guides['short-story'];
    const body = (middle) => ({ title: 'A Night', opening: 'It was late at night, and the whole village had been asleep for hours when the rain began to fall on us all.', middle });
    for (const fine of ['"Wait," she said. "Is it 5 p.m. already?" he asked.', 'Mr. Banda had had enough. He left at 3.30 p.m. and went home.', '“Where are you?” asked the boy.', 'The cost is K2.50 each.']) {
        for (const id of ['capitals', 'slips', 'texting', 'stops']) assert.equal(of(g, body(fine), id).ok, true, `${id}: ${fine} ${of(g, body(fine), id).tip}`);
    }
});

test('dialogue: names, turns and no speech marks', () => {
    const g = guides.dialogue;
    assert.equal(of(g, { opening: 'TADALA: Hello.\nHe smiled at her.' }, 'speakers').ok, false);
    assert.equal(of(g, { opening: 'TADALA: Hello.\nTADALA: Anyone?' }, 'turns').ok, false);
    assert.equal(words("It's 2.5 km, isn't it?"), 5);
    assert.equal(paragraphs('a\n\nb\nc').length, 3);
});

const A = '01900000-0000-7000-8000-00000000000a', B = '01900000-0000-7000-8000-00000000000b', D1 = '01911111-1111-7111-8111-111111111111', D2 = '01922222-2222-7222-8222-222222222222';
const local = (o) => ({ uid: A, kind: 'speech', title: '', prompt: '', parts: { opening: 'mine' }, edited: 100, sent: 100, rev: 1, ...o });
const site = (o) => ({ uid: A, copy_of: null, device: D1, rev: 1, kind: 'speech', title: '', prompt: '', parts: { opening: 'theirs' }, edited_at: 100, ...o });

test('two devices: nothing is lost', () => {
    const here = (d) => ({ drafts: { [d.uid]: d }, gone: [] });
    // changed on the other device only
    assert.equal(merge(here(local()), [site({ device: D2, rev: 2, edited_at: 200 })], D1).drafts[A].parts.opening, 'theirs');
    // changed here only, or on both: ours stays and will be sent
    assert.equal(merge(here(local({ edited: 300 })), [site({ device: D2, rev: 2, edited_at: 200 })], D1).drafts[A].parts.opening, 'mine');
    // the site gave our version a name of its own, and another page heard the answer
    const copy = copyName(A, D1);
    const m = merge(here(local({ edited: 300 })), [site({ device: D2, rev: 2 }), site({ uid: copy, copy_of: A, device: D1, rev: 1, edited_at: 300, parts: { opening: 'mine' } })], D1);
    assert.equal(m.drafts[copy].parts.opening, 'mine');
    assert.equal(m.drafts[copy].sent, 300);
    assert.equal(m.drafts[A].parts.opening, 'theirs');
    // sent from another page: no longer waiting
    assert.equal(merge(here(local({ edited: 300 })), [site({ rev: 2, edited_at: 300 })], D1).drafts[A].sent, 300);
    // new from the other device; deleted there; written here without internet
    assert.ok(merge({ drafts: {}, gone: [] }, [site()], D1).drafts[A]);
    assert.equal(merge(here(local()), [], D1).drafts[A], undefined);
    assert.ok(merge(here(local({ uid: B, sent: 0 })), [], D1).drafts[B]);
    // deleted here, while the site has not heard it yet
    assert.deepEqual(merge({ drafts: {}, gone: [A] }, [site()], D1), { drafts: {}, gone: [A] });
});

test('the copy has the same name here and on the site', () => {
    const php = execFileSync('php', ['-r', 'require $argv[1] . "/src/Application/Writing/WritingService.php"; echo SmartCircle\\Application\\Writing\\WritingService::copyName($argv[2], $argv[3]);', root, A, D1]).toString();
    assert.equal(copyName(A, D1), php);
});
