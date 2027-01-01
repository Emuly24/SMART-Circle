# The English section

Public pages under `/english`: ten topics, each with its words, a guide in six parts and a playground. Nobody needs an account.

| Topic | Entries | Where they come from |
|---|---|---|
| Prepositions and prepositional verbs | 5,064 | The tutor's files |
| Phrasal verbs | 5,138 | The tutor's files |
| Idioms and figurative expressions | 9,216 | The tutor's files |
| Verb forms | 5,987 | The tutor's files |
| Registers (50 fields) | 5,001 | The tutor's files |
| Collocations | 234 | `database/seeds/english/collocations.txt` |
| Confusable words | 162 | `database/seeds/english/confusables.txt` |
| Tenses | 780 | Made from `activities.txt` (60 activities in 13 tenses) |
| Question tags | 627 | `tags.txt` (87 special ones), and the everyday pattern made from `activities.txt` |
| Order of adjectives | 300 | Made from `adjectives.txt` (50 things) |

The guides of the first five come from the tutor's files too; the other five are `database/seeds/english/guide_*.txt`. The last five
topics were drafted for SMART Circle and should be read through by an English teacher.

## The files

`database/english/{topic}/` holds `index.json` (how many, the groups, the "start here" lists, the entries held back), `guide.txt`, and
`001.json`, `002.json` ... with 100 entries each. They are files and not database rows, so they cost the database nothing, and no page
loads a whole list. `tools/build-english.php` writes them and says what an entry looks like.

To add collocations or confusable words, add lines at the very end of their file, in a new group (`## Name`), and run
`php tools/build-english.php`. The three topics that are made from patterns would be renumbered by new lines, so give them new entries only
by a new pattern after the last one. Entries keep their numbers for ever, because students' devices and the tutor's corrections refer to them. The first five are rebuilt
only from the original files: `php tools/build-english.php <folder>`.

## Corrections

The tutor, and team tutors of English, choose *Correct* under any word, or open *Dashboard > English words*. A correction is a row in
`english_fixes` and is applied whenever the entry is read. "Put back as it was" removes it.

Twenty-one entries are held back (nudity, swearing, affairs, hurtful names; `HELD` in the build tool). Students never receive them, also not
in the files for the playground, until the tutor shows them.

## What counts as read, and the playground

An entry counts as read after it has been open for four seconds, or with "I know this". Scrolling past does not count. What was read is
kept on the device (`sc-english:...` in localStorage, one bit for each entry). The playground asks only about entries that were read:

- **Mastery** brings a missed question back until it was right twice.
- **Find the shared word** shows three sentences that miss the same word (or share a tense, a tag or a field).
- **Match** joins phrases and meanings. **Explore** shows cards without marks, by letter, field or theme.
- **Exam sprint** mixes everything against the clock and shows the answers at the end.

Marking is "Got it", "Partly there" (a near miss, or right at the second try) or "Not yet", always with the reason. What was missed comes
first next time. After 20 entries a card offers the playground; "Later" hides it for 20 minutes.

Results stay on the device. A signed-in student may choose "Save to my progress", which sends totals only (`english_progress`); it waits in
the outbox without internet. A round loads at most six files and keeps a copy, so it works offline afterwards.

`public/assets/js/english/`: `store.js` (the device's memory), `questions.js` (makes and marks questions; no page needed, tested in
`tests/js/english.test.mjs`), `words.js` (lists), `playground.js` (the screens).

These are general English, not school topics, so the honesty rule does not apply to them. Lessons, notes and exercises on English grammar keep it.
