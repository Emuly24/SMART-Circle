/**
 * The live checklist of the writing studio. It finds only what a rule can find, says where, and never gives a mark: whether a
 * text is good is for a reader to say. No page needed.
 */

const WORD = /[\p{L}\p{N}]+(?:['’.,-][\p{L}\p{N}]+)*/gu;
export const words = (text) => (String(text).match(WORD) ?? []).length;
export const paragraphs = (text) => String(text).split(/\n\s*\n|\n/).map((p) => p.trim()).filter(Boolean);
const sentences = (text) => paragraphs(text).flatMap((p) => p.split(/(?<=[.!?…]["”’)]*)\s+/)).map((s) => s.trim()).filter((s) => words(s) > 0);
const short = (s, n = 40) => (s.length > n ? s.slice(0, n).trimEnd() + '…' : s);

const TEXTING = /(?<![\p{L}'’.-])(u|ur|r|pls|plz|thx|tnx|coz|cuz|bcoz|bcz|gonna|wanna|gotta|lol|btw|omg|idk|gud|2day|2moro|b4|gr8|wat|dat|dis|msg)(?![\p{L}'’])/iu;
const SHORT_FORM = /\b(?:\p{L}+n['’]t|(?:I|you|he|she|it|we|they|that|there|who|what|here|let)['’](?:m|re|s|ve|ll|d))\b/iu;
/** Written as one word by mistake, or with the wrong small word: nearly always wrong. */
const SLIPS = [
    [/\balot\b/i, 'a lot'], [/\binfact\b/i, 'in fact'], [/\beventhough\b/i, 'even though'], [/\baswell\b/i, 'as well'], [/\batleast\b/i, 'at least'],
    [/\blook(?:ing)? forward to (?:hear|see|meet|receive|read)\b/i, 'look forward to hearing (seeing, meeting …)'], [/\bdiscuss(?:ed|ing)? about\b/i, 'discuss (without “about”)'],
    [/\b(?:could|should|would|must) of\b/i, 'could have (should have …)'], [/\bcope up with\b/i, 'cope with'], [/\binformations\b/i, 'information'], [/\badvices\b/i, 'advice'],
    [/\bhomeworks\b/i, 'homework'], [/\bfurnitures\b/i, 'furniture'], [/\bequipments\b/i, 'equipment'], [/\brecieve/i, 'receive'], [/\bseperate/i, 'separate'],
    [/\bdefinately\b/i, 'definitely'], [/\buntill\b/i, 'until'], [/\bwich\b/i, 'which'], [/\btommorow\b|\btommorrow\b|\btomorow\b/i, 'tomorrow'], [/\boccured\b/i, 'occurred'],
];

/**
 * @param {{min: number, max: number, register: string, checks: string[], parts: {key: string, label: string, body: boolean}[]}} guide
 * @param {Record<string, string>} text part => words
 * @returns {{id: string, label: string, ok: boolean|null, tip: string, part: string}[]} ok: null = nothing to look at yet
 */
export function check(guide, text) {
    const t = (k) => (text[k] ?? '').trim();
    const body = guide.parts.filter((p) => p.body);
    const all = body.map((p) => t(p.key)).filter(Boolean).join('\n');
    const begun = words(all) >= 20;
    const out = [];
    const add = (id, label, ok, tip = '', part = '') => out.push({ id, label, ok, tip: ok === false ? tip : '', part: ok === false ? part : '' });
    /** Looks for something in the parts; the first place found is the tip. */
    const find = (id, label, parts, look) => {
        let where = null;
        for (const p of parts) {
            const tip = t(p.key) && look(t(p.key), p);
            if (tip) { where = [tip, p.key]; break; }
        }
        add(id, label, where ? false : begun ? true : null, where?.[0], where?.[1]);
    };

    const missing = guide.parts.filter((p) => !t(p.key));
    add('parts', 'Every part is there', missing.length === guide.parts.length ? null : missing.length === 0, `Still empty: ${missing.map((p) => p.label.toLowerCase()).join('; ')}.`, missing[0]?.key);
    const n = words(all);
    add('length', `${guide.min} to ${guide.max} words`, n === 0 ? null : n >= guide.min && n <= guide.max, n < guide.min ? `${guide.min - n} more to go. Add a detail or an example.` : `${n - guide.max} too many. Which sentence can go?`);
    const speakers = guide.checks.includes('speaker_lines');
    if (!speakers) {
        const count = paragraphs(all).length;
        add('paragraphs', 'At least three paragraphs', n < guide.min / 2 ? null : count >= 3, 'Begin a new line for each new idea.', body.find((p) => p.long)?.key);
    }
    find('capitals', 'Sentences begin with a capital letter', speakers ? [] : body, (s) => {
        const wrong = paragraphs(s).flatMap(sentences).find((x, i, a) => /^["“‘(]?\p{Ll}/u.test(x) && !/["”]$|\b(?:Mr|Mrs|Ms|Dr|St|No|e\.g|i\.e|etc|[ap]\.m)\.$|\d\.$/.test(a[i - 1] ?? ''));
        return wrong && `“${short(wrong)}”`;
    });
    find('i', 'The word “I” is a capital', guide.parts, (s) => { const m = s.match(/(?:^|[\s"“(])i(?=[\s,'’]).{0,25}/u); return m && `“${short(m[0].trim())}”`; });
    find('stops', 'Every paragraph ends with a full stop, ? or !', body, (s, p) => {
        const wrong = paragraphs(s).find((x) => !/[.!?…:,]["”’)]*$/.test(x));
        return wrong && !(guide.checks.includes('speaker_lines') && p.key === 'scene') && `“… ${wrong.slice(-30)}”`;
    });
    find('texting', 'Whole words, as in a book', guide.parts, (s) => { const m = s.match(TEXTING); return m && `“${m[0]}” belongs in a text message.`; });
    find('slips', 'No common slips', guide.parts, (s) => {
        for (const [wrong, right] of SLIPS) { const m = s.match(wrong); if (m) return `“${m[0]}”: write ${right}.`; }
        const twice = s.match(/(?<![\p{L}'’])(\p{L}+) \1(?![\p{L}'’])/iu);
        return twice && !['had', 'that'].includes(twice[1].toLowerCase()) ? `“${twice[0]}”: the same word twice.` : '';
    });
    if (guide.register === 'formal') {
        find('short-forms', 'No short forms (I am, not I’m)', guide.parts, (s) => { const m = s.match(SHORT_FORM); return m && `“${m[0]}”: write both words.`; });
        if (!guide.checks.includes('address_listeners')) find('calm', 'No exclamation marks', guide.parts, (s) => (s.includes('!') ? 'A formal text stays calm.' : ''));
    }
    if (!speakers) {
        find('starts', 'Sentences begin in different ways', body, (s) => {
            const first = sentences(s).map((x) => (x.match(/\p{L}+/u)?.[0] ?? '').toLowerCase());
            const i = first.findIndex((w, k) => w && w === first[k + 1] && w === first[k + 2]);
            return i >= 0 && `Three sentences in a row begin with “${first[i][0].toUpperCase() + first[i].slice(1)}”.`;
        });
        const most = guide.checks.includes('address_listeners') ? 32 : 42;
        find('long', 'No sentence is too long to read in one breath', body, (s) => { const x = sentences(s).find((y) => words(y) > most); return x && `“${short(x)}” has ${words(x)} words. Cut it in two.`; });
    }

    const own = {
        title: () => add('title', 'The title is short, without a full stop', t('title') ? words(t('title')) <= 14 && !/[.,]$/.test(t('title')) : null, 'A title is a few words, not a sentence.', 'title'),
        friendly_close: () => add('close', 'It ends as a friend would', t('close') ? !/faithfully|sincerely/i.test(t('close')) : null, '“Yours faithfully” is for offices. Try “Your friend,” or “With love,”.', 'close'),
        formal_close: () => {
            const named = !/dear (?:sir|madam)/i.test(t('greeting'));
            const close = t('close');
            add('close', 'The greeting and the close belong together', t('greeting') && close ? (named ? /^yours sincerely,?$/im : /^yours faithfully,?$/im).test(close) : null,
                named ? 'After a name, write “Yours sincerely,”.' : 'After “Dear Sir or Madam,”, write “Yours faithfully,”.', 'close');
        },
        subject_line: () => add('subject', 'The subject line is in capitals, without a full stop', t('subject') ? t('subject') === t('subject').toUpperCase() && !t('subject').endsWith('.') : null, 'For example: APPLICATION FOR HOLIDAY WORK', 'subject'),
        address_listeners: () => add('listeners', 'It speaks to the listeners', begun ? /\b(?:you|your|we|our|us)\b/i.test(all) : null, 'Use “you”, “we” and “our”.'),
        thanks: () => add('thanks', 'It ends with thanks', t('ending') ? /thank/i.test(t('ending')) : null, 'Thank them in the last lines.', 'ending'),
        own_words: () => {
            const left = [[/your address|today['’]s date/i, 'address'], [/the teacher['’]s name|^the school$/im, 'their_address'], [/surname|mr or mrs/i, 'greeting'], [/until the last person in the class has understood/i, 'why'], [/your full name/i, 'close']].find(([r, k]) => r.test(t(k)));
            add('own', 'The names and “Why this teacher” are your own', t('why') ? !left : null, 'This still stands as in the ready letter.', left?.[1]);
        },
        byline: () => add('byline', 'It is signed: By, and your name', t('byline') ? /^by \p{Lu}/iu.test(t('byline')) : null, 'For example: By Mercy Gondwe', 'byline'),
        no_i: () => add('no-i', 'It reports facts, without “I”', begun ? !/\b(?:I|my|me)\b/.test(all) : null, 'Write “Sixty students were asked”, not “I asked sixty students”.'),
        side: () => add('side', 'The motion and your side are clear at once', t('greeting') || t('opening') ? /\b(?:support|oppose|propose|for|against)\b/i.test(t('greeting') + ' ' + t('opening')) : null, 'Say “I stand here to support” or “to oppose the motion”.', 'greeting'),
        other_side: () => add('other', 'It answers the other side', t('answer') ? /\b(?:opponents?|other side|they|some people|true that|however|but)\b/i.test(t('answer')) : null, 'Say what they think, and then why it is not enough.', 'answer'),
        speech_marks: () => add('speech', 'Somebody speaks', n >= guide.min ? /["“][^"”]{2,}["”]/.test(all) : null, 'A few spoken words, in speech marks, bring people to life.', 'middle'),
        speaker_lines: () => {
            const lines = paragraphs(all);
            const bad = lines.find((l) => !/^[\p{L}][\p{L} .'’-]{0,30}:/u.test(l) && !/^\(.*\)$/.test(l));
            add('speakers', 'Each line begins with the speaker’s name and a colon', lines.length ? !bad : null, `“${short(bad ?? '')}”: who says this?`, 'middle');
            add('turns', 'Two or more people speak', lines.length > 1 ? new Set(lines.map((l) => l.split(':')[0].trim().toUpperCase())).size > 1 : null, 'Let the other person answer.', 'opening');
            add('marks', 'No speech marks: the names show who speaks', begun ? !/["“”]/.test(all) : null, 'Take out the speech marks.', 'middle');
        },
    };
    guide.checks.forEach((c) => own[c]?.());

    return out;
}
