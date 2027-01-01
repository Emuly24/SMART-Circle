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

## `character_system`

**What:** Alice, Tadala, Osman and the others, drawn by PHP from one list (Application/Story/Cast), appear in the tour, the short film and on empty pages. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** The same pages with only the screens and the cards.

## `character_empty_states`

**What:** A person from the story keeps an empty page or an error page company, never scolding. **Default:** on. **Needs:** Nothing beyond InfinityFree; needs character_system.

**Fallback:** The words alone.

## `tour_page`

**What:** The tour at /tour: the whole story from applying to the alumni, in English and Chichewa, and a map of one page to print. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** “How it works” opens the About page.

## `tour_cartoon`

**What:** The tour moves while you scroll, and plays as a film. **Default:** on. **Needs:** Nothing beyond InfinityFree. People who chose less movement see still pictures.

**Fallback:** The same pictures, still.

## `join_page`

**What:** The page for new students and parents at /join: a film of five minutes about two students who are stuck, why we exist, how to join and what stays open to everyone, and the facts for parents. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** The application page and the About page.

## `join_cartoon`

**What:** The film on /join plays. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** Its scenes stand below each other, still.

## `cartoon_video_files`

**What:** The animated films with voices, made from the story: they play on /tour and /join and can be shared on WhatsApp, when they are in public/media. **Default:** on. **Needs:** Nothing beyond InfinityFree: each file stays under 10 MB, so the tour comes in parts.

**Fallback:** The films play on the pages, without files.

## `cartoon_video_export`

**What:** tools/build_videos.sh may write new video files of the tour and the short film. **Default:** off. **Needs:** A computer with PHP, Chromium (Playwright) and FFmpeg. It never runs on the website.

**Fallback:** The files made earlier, and the films on the pages.

## `youth_cast`

**What:** “Try as” practice accounts carry the names of the story (Alice, Tadala, Maupo …), with sample work to look at. **Default:** on. **Needs:** Nothing beyond InfinityFree.

**Fallback:** Practice accounts with plain names such as “Practice Student (Form 1)”.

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

## `shape_library`

**What:** more than 200 ready-made drawings for every subject, in the *Draw* menu of the lesson board. **Default:** on. **Needs:** nothing.

**Fallback:** pen, lines, boxes and circles, the maths and science objects, and pictures from the device. Lessons that used the drawings still play.

## `full_text_search`

**What:** while recording, the search for notes looks through every word of every note. With the flag on, the database answers from a full-text
index instead of reading all notes. **Default:** off. **Needs:** permission to make such an index (InnoDB, MySQL 5.6 or MariaDB 10.0 and newer).

**Turning it on:** `'features' => ['full_text_search' => true],`. The first search makes the index (a second for a thousand notes). It is not in
a migration, so that a host without it can never stop an update. **Fallback:** the same search without the index; it also runs for words of one or two letters.

## `analytics_pipeline`

**What:** once a day the site adds up yesterday's visits (pages, different visitors and members, time) in the table `visit_days`. The activity
report then shows *Month by month*, for as many years as the site runs. **Default:** on. **Needs:** nothing. No visitor can be recognised in the sums, and nothing leaves the site.

**Fallback:** the report shows at most 180 days, because single visits are deleted after that.

## `edge_cache`

**What:** public pages (home, library, tour, English lists ...) say `Cache-Control: public, s-maxage=300` to visitors without a cookie of ours, and carry
no cookie. A CDN then answers for the site. **Default:** off. **Needs:** your own domain behind a CDN, for example the free plan of Cloudflare.

**Turning it on, in this order:** 1. In Cloudflare make a Cache Rule: *eligible for cache* when the request has no cookie (`not http.cookie contains "smartcircle="
and not http.cookie contains "sc_v="`), and *bypass* for everything else. 2. Add `'features' => ['edge_cache' => true],`. 3. Open the site signed in
and check that you see your own name. Changes reach visitors within 5 minutes. Pages with a form, and pages of people who signed in, are never shared. First visits are then not
in our visit counts; the CDN counts them.

**Fallback:** PHP makes each page; a browser that has it gets a few bytes when nothing changed (`ETag`).

## `background_jobs`

**What:** the server's timer runs `bin/jobs.php`: emails, messages to phones, seat checks, the Monday digest, daily sums. **Default:** off.
**Needs:** a host with cron and PHP on the command line.

**Turning it on:** add `'features' => ['background_jobs' => true],` and this line to cron: `* * * * * php /path/to/site/bin/jobs.php`.

**Fallback:** the work runs after ordinary page visits. It also takes over by itself when the timer has not run for 10 minutes, so nothing waits when cron breaks.

## `realtime_push`

**What:** people switch on *Messages on this device* in their profile and then hear about news while the site is closed (Web Push). The message holds the title only and is encrypted
for that device; logging out ends it. **Default:** off. **Needs:** `offline_app`, https, PHP with openssl and curl, and a host that lets PHP call
`fcm.googleapis.com`, `updates.push.services.mozilla.com`, `*.push.apple.com` and `*.notify.windows.com`.

**Turning it on:** run `php bin/push-keys.php` on your own computer, put what it prints into `/secrets.php`, and add `'features' => ['realtime_push' => true],`.
Keep the keys: with new ones everybody has to switch it on again. iPhones need the site on the home screen first.

**Fallback:** the bell on the site, and email for those who gave an address.

## Asked for, and answered in another way

- **WebSockets** (`websockets`): news travels only from the site to the person, and `realtime_stream` does that over ordinary HTTP. A WebSocket server would be a second program to keep running and would add nothing today.
- **Handwriting with a trained model** (`ink_ml`): shapes are read on the device by comparing points; see [roadmap.md](roadmap.md).
- **Native video** (`native_video`): lessons are recordings of strokes and sound, about a hundredth of the data of a film. The only films are those of the tour (`cartoon_video_files`).
- **Writing studio** (`writing_studio`): built and always on ([writing.md](writing.md)); it needs nothing that InfinityFree lacks, so there is nothing to switch.
- **Flags with another name:** `recaptcha_turnstile` is `turnstile`; `tour_video_export` and `join_video_export` are `cartoon_video_export`.
