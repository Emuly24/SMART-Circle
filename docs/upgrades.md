# Feature flags and upgrades

SMART Circle runs on InfinityFree. A feature that needs more than InfinityFree gives is built in full, put behind a flag in
`config/features.php`, and has a fallback that works today. Nothing here is required.

Turn a flag on or off in `/secrets.php` on the server (never in the repository):

```php
'features' => ['turnstile' => true],
```

`tools/e2e-all.sh` runs every suite with `FEATURES=default`, `on` and `off`; CI runs all three on every push.

## `ink_webgl`

**What:** the board draws pen ink with the device's graphics chip (`ink-gl.js`), so a page with hundreds of strokes scrolls and zooms
smoothly. **Default:** on. **Needs:** nothing on the server.

**Fallback:** the plain canvas, with the same result. It takes over by itself on devices without WebGL2 or with only slow, simulated
graphics, and when the chip lets go of the page. Turn the flag off only if a device shows wrong ink: `'features' => ['ink_webgl' => false],`.

## `student_canvas`

**What:** students draw answers, working in the entry quiz and questions about a lesson on a canvas with the tools of the lesson board
(`/sketch`), and the tutor writes on a layer over the drawing. **Default:** on. **Needs:** nothing beyond InfinityFree. A drawing is one
request of at most about 1 MB (usually under 300 KB), and the pictures are files in `storage/drawings/`.

**Fallback:** students add a photo of their work on paper, and the tutor answers in words. Drawings already sent stay visible, with the
tutor's writing. Turn it off if `storage/` runs out of space: `'features' => ['student_canvas' => false],`.

## `student_canvas_vector`

**What:** the strokes of each drawing are kept in the database beside its picture, so that it can be opened again and every line changed.
**Default:** on. **Needs:** up to about 500 KB of database space for a very full drawing (most need 20 to 60 KB).

**Fallback:** only the picture is kept. Opening a drawing again means drawing on top of it. Turn it off if the database comes near the
host's limit: `'features' => ['student_canvas_vector' => false],`.

## `english_corpus_edge`

**What:** the files of the English word lists (`/english/{topic}/data/{n}`, 100 words each) may be kept by a shared cache, so that the
playground loads from a server near the student and costs the site no hits. **Default:** off. **Needs:** a domain of your own behind a
CDN that obeys `Cache-Control`, for example the free plan of Cloudflare.

**Fallback:** PHP sends the files with an `ETag`. A device keeps what it has loaded and only asks whether it changed (an answer of a few
bytes). Each round of practice needs at most six files.

**Turning it on:** add `'features' => ['english_corpus_edge' => true],` to `/secrets.php`, and let the CDN cache the path
`/english/*/data/*`. A correction to a word then reaches everybody within an hour on devices, and at once when you purge the CDN
(otherwise within a week).

## `booklet_metadata`

**What:** objectives, a dedication and the authors of a booklet, and the checklist before notes are published (*Studio > Notes > Booklet*).
**Default:** on. **Needs:** nothing beyond InfinityFree.

**Fallback:** objectives are made from the headings, the author is the person who made the notes, and nothing is asked before
publishing. What was saved before is kept for the day the flag is on again.

## `booklet_qr`

**What:** the QR code on the second page of each booklet. The site makes it itself (`Support/QrCode.php`); no service sees it.
**Default:** on. **Needs:** nothing. **Fallback:** the address of the site in words, which is there in any case.

## `pdf_booklets`

**What:** *Download PDF* for notes in the free library, and for students who have finished their notes. PHP writes the file itself and
keeps it in `storage/cache/booklets/` until something in the booklet changes. **Default:** on. **Needs:** nothing beyond InfinityFree:
the PHP extensions dom, zlib and gd, up to about a second for a new booklet, and 50 to 500 KB for each file. At most 15 new booklets in
15 minutes for one connection and 120 in an hour for the whole site; a file that exists already does not count.

**Fallback:** the same booklet as a page to print (`/library/notes/{id}/print`), which every browser can also save as a PDF. Turn the
flag off if `storage/` runs out of space: `'features' => ['pdf_booklets' => false],`. The files in `storage/cache/booklets/` can be
deleted at any time.

## `pdf_booklets_edge`

**What:** the PDF booklets of the free library may be kept by a shared cache, so that a popular booklet costs the site one hit a day.
Booklets for students are never shared this way. **Default:** off. **Needs:** a domain of your own behind a CDN that obeys
`Cache-Control`, for example the free plan of Cloudflare.

**Fallback:** PHP sends the files with an `ETag`, and a device that has one only asks whether it changed.

**Turning it on:** add `'features' => ['pdf_booklets_edge' => true],` to `/secrets.php`, and let the CDN cache the path
`/library/notes/*/booklet.pdf`. A change to the notes then reaches everybody within a day, or at once when you purge the CDN. Notes taken
out of the library also stay in the CDN until then, so purge it after taking something out.

## `partner_topic_ticks`

**What:** partner teachers add their classes (*My classes*) and tick what each class has covered, with the day. A tick opens the topic for
the students of that class only; taking it back needs a reason, closes the topic from then on and is kept in `coverage_log`. What a class
says goes before the school-wide ticks. Students choose their class once; the tutor can correct it. **Default:** on. **Needs:** nothing
beyond InfinityFree.

**Fallback:** the school-wide ticks (*Topics taught*) alone decide. Classes and their ticks are kept for the day the flag is on again.

## `partner_syllabus`

**What:** Partner teachers see the whole topic list of their subjects, suggest changes (title, code, term, description, order, reference) or archiving, and ask for lessons; the tutor accepts each one. **Default:** on. **Needs:** nothing beyond InfinityFree.

**Fallback:** Teachers suggest a missing topic on the Contribute page only. What was kept stays for the day the flag is on again.

## `partner_note_review`

**What:** Comments in threads between partner teachers and tutors on notes that are being checked, with @mentions. **Default:** on. **Needs:** nothing beyond InfinityFree.

**Fallback:** Teachers approve or ask for changes with one comment, as before. What was kept stays for the day the flag is on again.

## `partner_guest_presenter`

**What:** The tutor invites a partner teacher to present one lesson until a chosen day; the teacher agrees to the guest presenter agreement before the first recording. **Default:** on. **Needs:** nothing beyond InfinityFree.

**Fallback:** The tutor switches guest teaching on and off by hand on the teacher's page. What was kept stays for the day the flag is on again.

## `head_teacher_view`

**What:** Head teachers sign in and see their whole school as numbers, what SMART Circle needs from the staff, and a summary to print or save as PDF. They change nothing. **Default:** on. **Needs:** nothing beyond InfinityFree.

**Fallback:** The tutor opens the same summary on the school's page and prints it or sends the PDF.

## `alumni_bridge`

**What:** Alumni are helped step by step with their own applications first. Once settled in, they answer students' questions, write guides that are checked, and tell their stories. Public page /alumni-bridge. **Default:** on. **Needs:** nothing beyond InfinityFree.

**Fallback:** The alumni page, the community board and the tutor's list of alumni, as before.

## `tutor_action_email`

**What:** The tutor gets an email about work that cannot wait: urgent things at once, the rest together after 10 minutes, each thing once. **Default:** on. **Needs:** Zoho SMTP, which the site already uses.

**Fallback:** The bell and the dashboard show the same work.

## `tutor_action_email_edge`

**What:** A timer outside the site (a free Cloudflare Worker) starts the check every few minutes, so emails go out even when nobody visits. **Default:** off. **Needs:** A host that lets a Worker call the site (InfinityFree's visitor check does not), a free Cloudflare account, and security.timer_key in secrets.php.

**Fallback:** The check runs after ordinary page visits.

**Turning it on**

1. Make a long random key: `php -r "echo bin2hex(random_bytes(24));"`.
2. In `/secrets.php`: `'features' => ['tutor_action_email_edge' => true], 'security' => ['timer_key' => 'that key'],`
3. Deploy the timer: `npx wrangler deploy --config tools/cloudflare/wrangler-timer.toml`, then
   `npx wrangler secret put TIMER_KEY --config tools/cloudflare/wrangler-timer.toml` and paste the same key.

The timer sends the time and a signature of it, nothing else. The site answers with how many things it emailed.

## `action_queue_admin`

**What:** The card “Waiting for you” on the tutor's dashboard and the page /studio/actions: mark done, pause a kind for 24 hours, choose what is urgent, see the emails. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** The tutor finds waiting work on each page, as before.

## `greeting_pool`

**What:** Dashboards greet people for the time of day, in English, Chichewa or both, without repeating the last five; students also see a word from the tutor, the lesson they left half-way and a re-check on its way. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** The dashboard shows a plain “Hello” and one fixed line.

## `dashboard_adaptive`

**What:** Dashboard cards remember on the device what a person uses: recently used ones come first, and cards can be pinned, moved or hidden. Nothing is sent to the site. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** All cards stay in their usual order.

## `explore_popup`

**What:** A small Explore button opens a window with links that fit the page. It stays away from logging in, forms, tests, private talks and recording. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** The links at the foot of every page.

## `offline_app`

**What:** The site works as an app: scripts and fonts are read from the device, pages opened lately open without internet for as long as a login lasts (public pages: a month), a strip shows what waits to be sent, and the site can be put on the home screen. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** Only lessons and notes saved with “Save for offline” open without internet.

## `api_v1`

**What:** The interface for apps (/api/v1): signing in with tokens, sync, and everything a member may see or do, by the same rules as the site. **Default:** on. **Needs:** Works on InfinityFree for the site itself. Phone apps need a host without InfinityFree’s browser check, which answers programs with a page of its own.

**Fallback:** The website does everything without it.

## `realtime_stream`

**What:** New notifications reach an open app at once (server-sent events, 25 seconds at a time). **Default:** off. **Needs:** A host that allows long answers and many PHP processes at the same time.

**Fallback:** Apps ask for new notifications when they are opened and with each sync.

## `practice_generators`

**What:** “Try one like it” in the practice library and the playground: 65 makers build new questions of the same kind, with new
numbers, hints and worked steps (`public/assets/js/practice/drills.js`). **Default:** on. **Needs:** nothing. They run on the student's
device, so they cost the site no hits and work without internet.

**Fallback:** students practise only the questions that tutors wrote. Turn it off if a maker asks something wrong, until it is put right:
`'features' => ['practice_generators' => false],`.

## `turnstile`

**What:** Cloudflare Turnstile checks that a person, not a program, is filling in a public form. **Default:** off.

**Fallback (always running, also when the flag is on):** a hidden field only robots fill in, a time trap for forms sent
impossibly fast, and limits per connection kept in the database (`rate_limits`). The limits are generous because students share
phone networks and school connections; raise them all with `'guard' => ['per_ip' => 2],` in `/secrets.php` if a whole school applies at once.

**Turning it on**

1. In a free Cloudflare account choose *Turnstile > Add site*, enter the site's domain, and copy the two keys.
2. Add to `/secrets.php`:
   ```php
   'features'  => ['turnstile' => true],
   'turnstile' => ['site_key' => '...', 'secret_key' => '...'],
   ```
3. Nothing else changes. While the flag is on **and** both keys are set, the pages that show the check (and only those) send
   this Content-Security-Policy difference: `script-src` and `frame-src` also allow `https://challenges.cloudflare.com`.

If Cloudflare cannot be reached from the server, the form is accepted on the built-in checks and the problem is written to
`storage/logs`: a student is never locked out by someone else's outage.
