# How the site feels

Alive, but never loud: the site breathes like a sky, nothing pops up by itself, and nobody is made to feel guilty. Everything below works from
320 px, with the keyboard, in every theme, and as plain links without scripts. "Less movement" in the theme menu, or the device's own
setting, turns all movement off.

## Greetings (`greeting_pool`)

- Words live in `Application/Home/Greetings.php`: greetings for morning, afternoon, evening and night, and a line for each role, in English
  and Chichewa. On the morning of a school day students get a line about school. Keep at least six in each list: a test checks it.
- The time is Malawi's (the site's time zone). A greeting stays for that part of the day; none of the last five comes back (`greeting_state`).
- People choose English, Chichewa or both in their profile. **The Chichewa lines are drafts for a fluent speaker to check.**
- Students also see, when there is one: a word from the tutor (*Studio > Settings*, with a last day), the lesson they left half-way, and a
  re-check on its way. The lesson is asked of `AccessService` each time, so a topic that is closed is never offered.

## Cards that remember (`dashboard_adaptive`)

- A card's id is the address it opens. Every page notes which card it belongs to (`home/track.js`), on this device only. Nothing is sent.
- Order (`home/cards.js`, pure and tested): pinned cards in the person's own order; then a blend of how lately, how often and the usual
  place. The usual place counts most for a card nobody uses, so the page stays familiar. The order changes when the dashboard opens, never while reading.
- The ⋯ menu says why a card is where it is, and pins, moves or hides it. Pinned cards can also be dragged. *Reset my cards* forgets everything.
- To give a page such cards: put `data-cards` on the element around the links and load `js/home/dashboard.js`.

## Explore (`explore_popup`)

- `ExploreService` chooses the links: what goes well with the page, then places for the person's role. The page adds its own headings.
- The tutor adds links in *Studio > Settings*, one on each line: `/page | /address | Title | One line`. Only addresses on this site are taken.
- It never opens by itself. Someone who reads to the end sees one quiet question, and not again on that page for 24 hours.
- It is absent where attention matters (`ExploreService::QUIET`): logging in, applying, tests, private talks, recording and editing.

## Marks, mistakes and questions

The passage on */philosophy* is the measure for these pages.

- **My grades** opens with what a grade is not, and the next step (`JourneyService::next`), before any letter or number.
- **My journey** (`/journey`, `JourneyService`) is a student's own page: what they wrote when they applied, each subject then (entry quiz)
  and now (the last five marked pieces), what they have done, and first steps with their dates. Words only, no percentages, no comparison
  with others, and nothing that has not been released yet.
- **"I think something is wrong here"** stands under every lesson and all notes (`CorrectionService`, table `content_corrections`). The honesty
  rule applies, ten a day. The tutor, or a team tutor of the subject, answers in *Students' questions > Something may be wrong*, always with a reason. If the
  student was right, the page shows the correction to everyone, thanking a student without a name. Otherwise only that student sees the answer.
- **Empty question boxes invite**: "No question is too small", never just "No questions yet".

## Small movements

Cards lift by 2 px and press in slightly, appear one after another (40 ms, five at most) and glide to a new place. Numbers on a dashboard count
up once, in half a second. Bars fill once.

A form that is sent says "Sending…" on its button, and a second tap does nothing (`site.js`, every POST form without extra work). The button comes
back after 30 seconds (3 minutes with a file) or with the browser's Back button. Pages that send by themselves call `preventDefault()` and are left alone.

## The living site

The walk from night to morning, first made for the passage on the philosophy page, runs through every page (`alive.js`, "The living site" in `app.css`):

- **Skies** behind the hero, the vision, the footer and the greeting: stars twinkle and the first light grows. The greeting has the sky outside in
  Malawi: dawn 5–8, day 8–16, dusk 16–18, night. Pages without a hero have a faint morning glow at the top. Inside a sky the colour roles change,
  so use the roles there too. A sky stops when it is out of sight, and on devices that save data.
- **Paths:** `data-walk=".item"` on a list lights its items as they are reached and sets `--walked` (0 to 1) for the line; the class `walk` draws the line.
  **Words:** `<span data-read>` lights up as it is read. **Headings** draw a short line once.
- **Cards** have a light under the pointer; on a phone the card in the middle of the screen wakes up. A tap leaves a ring of light.
  A right answer ("Got it") gives sparks: `dispatchEvent(new CustomEvent('sc:right', { bubbles: true }))`. Other answers stay quiet and kind.
- **Not during a test, a quiz or a lesson:** cards do not react and there is no glow behind the questions. Add such a page to `calm` in `alive.js`.
- Everything is complete without scripts, in print, and with "Less movement".
