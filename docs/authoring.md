# Writing notes

For the tutor, volunteer tutors and partner teachers, and for developers who touch how notes look.

## For writers

- **Notes & slides → New notes or slides** starts from nothing. **Send me your notes** turns a Word document
  (`.docx`; Google Docs and Pages can save as Word) or a text file into a draft. Nothing is published by itself.
- The **Formatting guide** (its own page, and at the bottom of every editor) shows each thing you can type, what it
  looks like, and a Copy button. **👁 Preview** shows your text before you save it.
- Notes are made of parts. One text part is **one page on the lesson board**, so start each part with `# A heading`.
- **＋ Add here** puts a new part between two others. Drag a part by its ⠿ handle, or use ↑ and ↓.
- `#` and `##` headings make the list **In these notes** that students tap to jump.
- A box (`> Real life: …`) goes on until an **empty line**. Numbering goes on after a paragraph; a heading or `---`
  lets it start at 1 again.
- More boxes: **Imagine** and **Think of** (a picture in the mind before the rule), **New word**, and **Stop and think**, where the line after `Answer:`
  stays closed until the student taps it. On paper and on the lesson board it stands open.
- Say **what each picture shows** in a few words. Students who cannot see it, or whose connection is slow, read that.
- Links: `[words](note:12)`, `(lesson:3)`, `(topic:7)`, `(table:gasTests)` or a full `https://` address. The **🔗 Link**
  button types them. A link never opens anything early: the honesty rule decides when the reader arrives.

### What comes over from Word

Headings, bold, italics, small letters above and below, lists (1. a) i) and bullets), tables, web links, JPG and PNG
pictures, simple equations (fractions, powers, roots). "Figure 1: …" under a picture becomes its caption, and a short
line all in bold becomes a heading. Left out: colours, fonts, text boxes, drawings made in Word. PDF is not accepted.

## Ready-made notes

**Notes & slides → Ready-made notes** offers sets that come with the site: at least one for each subject in each form. Open one to read
it with its exercises and answers, then add it, or add all with one button. They become ordinary notes: everyone reads the text and
pictures in the free library; admitted students also get the exercises. Changing or deleting yours never touches the file it came from.

When a better version comes with an update of the site, the page says so. **Change to the new version** keeps the same page and links, leaves it as
open as it was, and puts the old text, with what students answered, into a draft called "(old version)".

### How ready-made notes are written

For the learner who finds the subject hard and has nobody to ask. Nothing is taken as known, nothing is only summed up.

1. **Why this matters to you** comes first: scenes from the student's own day, before any rule.
2. **Before we start**: what the topic is in one plain paragraph, what is needed from before (explained again), the objectives (`[objectives]`),
   the words they will meet, and the road from section to section.
3. **Numbered sections**, one small step each. In each: something to see in the mind (`> Imagine:`, `> Think of:`), the idea in everyday words, the
   picture, the new word, one example with *every* step and its reason, a `> Stop and think:` with its answer, the mistake that waits there, then the exercise.
4. **Mistakes to watch for**: wrong, right, and why people fall into it.
5. **Where you will meet it**: home, farm, clinic, shop, work.
6. **In short**, then the end exercise, from easy to exam level.

Short sentences. One idea in each. A word is explained the first time it is used. Numbers come from Malawian life. A picture stands exactly where
the words get hard, and its caption says what to look at. Writing in red is always bold, in pictures
(the drawing kit does it by itself), on pages and in the PDF. `ReadyNotesTest` checks the parts that can be counted.

### Work for marks

After the end exercise a set holds work that is **not** in the notes: `[quiz]` (marked at once), `[assignment]` and, if there is a practical,
`[practical questions]`. Each begins with `Instructions:`. On the page of the set, **Make a draft of it** puts a copy among Exams & quizzes: change it, set
the dates, publish it. It opens only to students whose school has taught the topic. Press it again for another class.

- The quiz asks other questions than the notes, 10 or more, each with a `Why:`.
- The assignment has 5 or more questions and 20 marks or more, with the marks at the end of each: `[4]`. The answer after `A:` tells how to mark it, one
  point for each mark: `(1)`. `Paper: blank`, `grid` or `lines` on its own line lets the student draw. At least one question asks for something from
  the student's own home, farm or village.

### Practicals

A section `# Practical: …` is a guide that a student can follow alone. It always has these parts: **What you want to find out, Keep safe, What you need** (with a line
`**No laboratory?**` that names things from home), **What you do, What you write down** (a table), **What it tells you, What can go wrong**. Its
questions for marks are like those of the examination: plan it, read the instrument, fill in the table, draw the graph, conclude, name the mistake.

`php tools/notes-coverage.php` lists the topics that still wait for notes or for work for marks.

## Exercises in notes: try, then go on

The next part opens only when **every** question has a try. A wrong answer is a try; an empty one, "?" or "I don't know" is not. What
the student wrote so far is kept. After handing in, they see each answer and **why**, so give every question a `Why:`.

## Booklets

Every set of notes is also a booklet: **Download PDF** and **Print** on its page, for the public library and for students.

- On the notes' page in the studio, **Booklet details** holds the short description for the cover, the objectives, a dedication and the names.
  Objectives are proposed from your headings until you save your own.
- **Publish** shows a short checklist first. Anything can be skipped, except that notes for everyone need a title, a topic, a short
  description and objectives.
- A new PDF is made by itself when the notes, the details or the booklet's design change. **Make the PDF again** is there for when you want to be sure.
- Exercises never go into a booklet. Students get it when they have finished the notes, and it says "For SMART Circle students".

## For developers

| File | Job |
|---|---|
| `Application/Notes/NoteParser` | The only reader of the markup: text → blocks |
| `Application/Notes/NoteWriter` | Blocks → text; `parse(write(parse(x))) == parse(x)` is tested |
| `Presentation/View/NoteMarkup` | Blocks → safe HTML: notes, slides, handouts, reviews, questions |
| `Support/NoteLink` | Which link targets are allowed; `/go/{type}/{id}` sends each role to its own page |
| `Application/Notes/DocxReader`, `NoteImport` | "Send me your notes" |

- **Booklets:** `templates/booklet/booklet.php` is the only template. The browser prints it with `booklet.css`; `BookletPdf` reads the same
  HTML and sets it with `Support/Pdf` (no library, no outside program). A new `bk-` class needs a style in both; `BookletTest` checks that,
  the colours, and that everything can be read in grey. Raise `BookletPdf::VERSION` when the PDF code changes.
  Fonts are cut down by `tools/build-fonts.py`. Files are kept in `storage/cache/booklets`, listed in `generated_booklets`.
- **Ready-made notes** are `database/notes/{form}-{subject}-{words}.txt`, read by `ReadyNotesText` and added by `ReadyNotes`. The head has
  `Title:`, `Topic:` (exactly as in the topic list), `Summary:` and `Objectives:` (one a line), then `===`. `[objectives]` in the text puts them there. Every line that starts with
  `# ` begins a section; `[picture: name | caption | what it shows]` takes `database/notes/pictures/name.png`; `[exercise]` … `[/exercise]` and
  `[end exercise]` … `[/exercise]` hold questions as in "Add many at once". Only kinds that are marked at once, each with a `Why:`.
  `ReadyNotesTest` checks all of this for every file. Pictures are drawn by `tools/build-note-pictures.mjs` from `tools/note-pictures/`.
  `notes.ready_key` remembers which set a note came from, so nothing is added twice, and `notes.ready_version` which text, so that a changed file is offered again.
- What counts as a try is decided in `Application/Assessments/Attempt`.
- Notes are stored as the text the writer typed, never as HTML. Never add a second parser or renderer.
- `note_blocks.sort_order` is the position. A new order is one POST to `/studio/notes/{id}/order` with every part's id;
  it is refused when the parts changed meanwhile.
- Heading anchors are `s{block id}-h{n}`, so they stay the same when parts move.

## Questions

- **Question bank → Add many at once** (also on every exam page): choose the topic and section, type `Q:` and `A:`
  blocks (and `Why:` for the reason students read afterwards), look at the preview, set the marks, save. All are saved together, or none.
- A **section** has a number, a title and instructions. It belongs to the bank and goes along into every exam.
- `QuestionBatch` reads the text, `QuestionForm` checks each question, `QuestionSectionService::commit` saves in one
  transaction. A text that changed after the preview is shown again before it can be saved.

## Lessons: chapters, captions and questions

- **Chapters** make themselves: one begins whenever another part of the notes comes onto the board (`chaptersOf` in `chapters.js`). They travel
  in the header of the lesson file and are stored in `lesson_chapters`. Rename or add them on the lesson's page in the studio.
- **Captions** are typed there too (a time and a line), or come from an `.srt` or `.vtt` file.
- **Voice levels** (one digit for each quarter of a second) are measured while recording. They light the speaker's bubble in the replay, and
  the ring on the record button shows that the microphone hears you.
- **"Ask about this"** (`ask.js`, `note-ask.js`, `AskService`): a question keeps the words, the moment and the section it is about. It appears in
  the discussion there, on the tutor's page *Students' questions* and beside the topic's requests. The honesty rule is checked when it arrives.
- **Outbox** (`outbox.js`): questions and the place where a student stopped wait on the device when there is no internet. Each has a key, so
  sending twice stores once. Another person on the same phone can not send them, and logging out removes them.

## The board tidies what you draw

Rest the pen for a moment after drawing a shape or a maths sign and the board offers a tidy one: "Make a circle?", "Write ∫ ?".
Nothing changes until you tap the offer. Undo, or **My drawing** on the chosen shape, brings your own ink back.

- **Shapes:** straight line, circle, oval, triangles (right-angled and equilateral too), square, rectangle, box with round corners, parallelogram,
  rhombus, trapezium, regular polygons, arc, angle with its size, arrows, axes, number line, grid and the long-division bracket.
  Shapes of several strokes work when the strokes follow each other within a second or so.
- **Signs:** Greek letters, comparison signs, sets, logic and calculus. Ordinary letters and digits are not offered while you write;
  choose them with **Choose** and press **Tidy**.
- **Your handwriting:** when you correct a sign in Tidy, the board remembers how you write it, on this device only. "Forget my handwriting" clears it.
- **Settings** (page menu): turn the offers off, or let simple shapes tidy themselves.

For developers: `shapes.js` (geometry) and `symbols.js` ($P point clouds) are pure and run in a worker (`recogniser.js`); `suggest.js` is the
screen part. A sign is added with one line in `DRAWN`. Nothing is downloaded and no drawing leaves the device.

## Notes and slides are one text

Every set of notes can be read as **notes** or shown as **slides**. There is no copy: the slides are worked out from the notes each time.

- **See and edit the slides** (on the page of the notes) shows them with the words behind each one. Saving a slide saves the notes.
- A heading (`#` or `##`) starts a slide, and so does a line with `---`. What does not fit goes on to the next slide; nothing is left out.
- A long paragraph is shown sentence by sentence. A picture placed left or right stands beside the words before it; other pictures get a slide of their own.
- **Open as slides first** only changes what students see first. They can always switch.
- While presenting: arrows or space for the next point, F for full screen, tap a picture to see it large.
- On the lesson board choose **Slides, one point at a time**. **Next point** (or Enter) writes the next point under the last, also under what you drew.
- After "Send me your notes" the page opens **How to use these on the board**: a few tips that fit those notes.

Students get slides only as far as they may read: nothing after an unfinished exercise is sent. The rules are in `Application/Notes/NoteSlides.php`.

## Questions answered with a drawing

- Choose the type **Drawing (you mark it)**, or tick **Students may add a drawing or a photo of their paper** on any other type. Choose plain, graph
  or lined paper and the tools students may use. The pen, eraser and undo are always there.
- Students draw on the page, or send a photo of their paper. Without internet the drawing waits on their device and is sent later.
- While marking, **Write on it** puts your writing on a layer of its own; the student's drawing never changes. **Words** has short, kind
  words ready to place. The student can show or hide your writing once results are out.
- Homework can be changed until you mark it. After that a new drawing is kept beside the marked one as a new try (up to 5).
- In a timed exam, a drawing that arrives after the end is kept apart and labelled. You decide whether it counts.
- In the entry quiz, tick **Room to draw or show their working** on a question. You see it with their answers; it does not change the score.

## Maths and science objects, and practicals

**Shapes > Maths and science objects** has drawings that know what they show. Fill in the values, watch the preview and put it on the board.
Choose it later and press **Change** to give it other values; it stays where you moved it. Undo brings the old one back.

- **Working step by step:** long division, polynomial division, square roots, quadratics and lines of working can start empty. **Next step** adds
  one line each time, so you can explain it while you record.
- **Equations:** type `Fe2O3 + CO` and `Fe + CO2`. The note says which atoms do not match; − and + change the numbers, or let the board balance it.
  Write ions with `^`: `SO4^2-`, `Fe^3+`.
- **Formula:** `frac{a}{b}`, `sqrt{x}`, `x^2`, `a_1`, `lim_{x->0}`, `sum_{i=1}^{n}`, `int_{0}^{1}`, `matrix{1,2;3,4}`, `cases{x, x > 0; -x, x <= 0}`.
- **Practical:** what to prepare, steps to tick off, safety and what to look for, with the diagram. Search by the name of the topic. Check the
  steps against what your school has before a lesson.

For developers: `objects.js` explains how to add one. `kit.js` draws, `formula.js` lays out mathematics, `chemistry.js` balances,
`practicals.js` holds the checklists. All are pure and tested; the lesson file keeps the finished lines, so the player needs none of them.
