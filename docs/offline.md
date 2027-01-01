# Without internet

Many students have little data and weak signals. The site therefore keeps on the device what it may keep, sends what it can, and says plainly
what still waits. One helper does it: `public/sw.js`, started by `public/assets/js/pwa.js` (flag `offline_app`).

## What works

| | Without internet | How |
|---|---|---|
| Lessons and notes saved with "Save for offline" | open and play | `offline.js`, kept until logging out |
| Lessons, notes and topics lists opened lately | can be read | kept as long as a login lasts (8 hours) |
| Public pages opened lately: library, English, playground | can be read | a month; signed in: 8 hours |
| English and practice playgrounds | work if the page was saved or opened lately | results stay on the device |
| Writing studio | write on; sent later | `writing/store.js`, see [writing.md](writing.md) |
| Questions, drawings, the place in a lesson | wait, then go by themselves | `outbox.js` |
| Scripts, styles, fonts | from the device, also with internet | one store for each version of the site |
| Dashboard, messages, marks, private rooms, profile | not kept: the offline page comes | private |
| Timed tests, logging in, applying | need internet | decided by the site |
| Studio (tutor and team) | needs internet; the recording board works alone | see [authoring.md](authoring.md) |

## The rules

- **The site decides, not the device.** A page is kept only when the site says so, with the header `X-Offline-Copy: <seconds>`
  (`OfflineRules`). "Your school has taught this" is never kept longer than a login. When the site answers "closed" (403) or "gone" (404),
  every copy is deleted, saved ones and lesson files too.
- **One person, one device copy.** Logging out removes pages, saved lessons and what waits. When somebody else signs in, the copies of the person
  before are removed first. "Try as" keeps and removes nothing.
- **Versions never mix.** Each page carries `X-Build`, a fingerprint of all files in `public/assets` (`AssetBuild`, looked at once a minute).
  When it changes, the helper empties its store before showing the page, and refreshes the scripts of saved lessons.
- **Nothing is sent twice.** Everything in the outbox has a key made on the device (UUID version 7). Tries are spaced further and further apart, with some
  chance in them so that not all phones try together. The strip at the bottom shows what is pending.
- **Two versions of the same thing:** a student's own text: the later one wins, and the other is kept as a copy. Access, marks and decisions: always the site.
- Visitors who are not signed in also get an `ETag`: an unchanged page answers "304" and uses almost no data.

## On the home screen

The page foot offers "Put SMART Circle on my phone" (Android and desktop: the browser's own window; iPhone: how to do it). The app
starts on the dashboard. Moving between pages fades gently where the browser can (`@view-transition`), and not with "Less movement".

## Known limits

- InfinityFree checks each new visitor with a small script page. The helper never keeps that page as if it were ours.
- What waits is sent when a page of the site is open. Sending it with the site closed needs the phone apps.
- A device may clear its storage when it is full. "Save for offline" says when it could not save.
