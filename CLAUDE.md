# CLAUDE.md — SMART Circle v2 project rules

These rules apply to every change, by humans or AI assistants.

## 1. What SMART Circle is

A free, **replay-based** support programme for Form 1–4 students in Malawi (by default **24**: 3 girls and
3 boys per form; the admin can raise the seats per form and gender) in **Mathematics, Physics, Chemistry, Biology, Agriculture and English grammar**.
Students request topics their school has covered; the tutor records lessons on an iPad board;
every lesson answers "why does this matter / where is it used in real life?".
Admitted students get everything; the public gets free PDF handouts from each lesson and every public set of notes as a booklet (PDF and print).

- Forms 1–2: all six subjects. Forms 3–4 science track (Physics **and** Chemistry): all six.
  Forms 3–4 humanities track: Mathematics, Biology, Agriculture, English grammar. The list lives in `Support/Subjects.php`.
- Day scholars, boarders, self-boarders and evening-class students are all welcome.
- **Guardians** need not be present when a student applies. After admission the tutor sends a ready-made message in
  the guardian's language (`GuardianMessages`: Chichewa or English); the guardian confirms with their `/g/{token}` link
  (or the tutor records a call). It never blocks the student.
- **Encouraging marking:** answers are "Got it", "Partly there" or "Not yet" (never a red cross), with what went
  well, where it went off track and the next step. Students may ask for a re-check within 7 days; keep every decision.
- No live streaming. No attendance or discipline features.
- **Honesty rule:** a topic, its lessons, requests and (later) exercises open to a student only when
  their own school has taught it (`AccessService`). Never bypass it; early access is a tutor decision.
- **Roles:** `tutor` (the admin), `team` (volunteer tutors: only their own subjects, enforced by `SubjectGuard`;
  they agree to `TeamAgreement` first), `student`, `partner` (school teachers), `head_teacher` (reads their school's numbers, changes nothing), `alumni`. Pages and menus follow the
  signed-in role. Practice accounts (`users.is_practice`) exist only for the admin's "Try as" test mode.
- **Alumni Bridge:** alumni are helped with their own applications first; until the tutor or coordinator marks them as settled in, they
  give no advice in their own words (`AlumniBridgeService::voice`, `docs/alumni.md`).
- Brand: logo, colours and typography in `brand/README.md` — use them everywhere. The people of the story are fixed: `brand/characters.md`.

## 2. Layout and layers

```
public/            Web root: index.php (front controller), assets/ (css, js, fonts, brand)
src/Presentation/  HTTP in, HTML/JSON out: App, Http/, Middleware/, Controllers/, View/templates/, Api/ (docs/api.md), Story/ (docs/story.md)
src/Application/   Use-cases and rules, grouped by domain (Auth, Install, ...)
src/Data/          Database, session handler, migrator, Repositories/
src/Support/       Cross-cutting helpers (Config, Logger, PhoneNumber, e())
config/            app.php (defaults), bootstrap.php (autoload + config)
bin/               Command line only, for a stronger host: jobs.php (cron), push-keys.php (docs/upgrades.md)
database/migrations/  NNNN_name.sql, applied in order by the web installer / admin page
database/english/     Word lists of the English section, written by tools/build-english.php (docs/english.md)
database/practice/    Practice drafts for every topic; a tutor publishes them (docs/practice.md)
database/notes/       Ready-made notes with exercises and pictures; the tutor adds them with one button (docs/authoring.md)
database/writing/     What each kind of writing is made of, with examples (docs/writing.md)
storage/           logs, uploads, cache, sessions (pre-install) — never web-reachable
tests/             PHPUnit (dev only, never deployed)
brand/             Logo sources, PNG exports, brand guide
```

The root `.htaccess` sends every request into `public/`; nothing else is reachable.

| Layer | May use | Must NOT |
|---|---|---|
| Presentation | Application, Support | Run SQL; contain business rules; print unescaped data |
| Application | Data (repositories), Support | Read `$_GET`/`$_POST`/`$_SESSION`/`$_SERVER`; output HTML |
| Data | Support | Contain business rules; build SQL from unbound values; output anything |

Only `Request::fromGlobals()` reads superglobals; only `Session` touches `$_SESSION`.

## 3. Coding standards

- `declare(strict_types=1);` in every PHP file except templates. PSR-12. PSR-4 (`SmartCircle\` → `src/`).
- Type every parameter, return and property; prefer `final` classes and `readonly` properties.
- **Database:** PDO through `SmartCircle\Data\Database`; prepared statements for every value. No mysqli.
- **Output:** every value in templates goes through `e()`. No inline `<script>` or `style=""`
  (the Content-Security-Policy blocks them): put CSS in `public/assets/css`, JS in `public/assets/js`.
- **Forms:** every POST route has the `VerifyCsrf` middleware and the form prints `$csrf->field()`.
  Never change data on GET.
- **Access:** protect routes with `RequireRole` (any login, or specific roles).
- **Errors:** never show stack traces to users; `Logger` writes to `storage/logs`.
- **Secrets:** only in `/secrets.php` on the server (template: `secrets.example.php`). Never committed.
- **Assets:** self-hosted only (no CDNs, no external APIs). Link with `$asset('path')` for cache-busting.
- **Screens and themes:** every page must work from 320 px phones to wide desktops with no sideways scrolling,
  and in all themes (Light, Eye comfort, Dark, Auto). Use the colour roles in `app.css` (`--surface`, `--ink`,
  `--link`, `--on-brand`, `--btn-blue`, …), never raw hex colours in components. Lesson boards and printed
  letters stay light (`data-theme-fixed`).
- Phone numbers are stored as `+265XXXXXXXXX` (`PhoneNumber::normalize`).

## 4. InfinityFree constraints

| Constraint | Rule |
|---|---|
| No `mail()` | Email goes out through Zoho SMTP (smartcircle@zohomail.com, set in secrets.php) from a queue. Replies arrive in Zoho, not the site. |
| No cron | Scheduled work runs lazily on normal requests or from an admin button. |
| No shell / long scripts | No `exec`/`shell_exec`/`proc_open`, no `sleep()`, keep requests short. |
| ~50,000 hits/day | Avoid polling; replays and static files only. |
| 10 MB per file, ~30,000 files | Lessons upload in 1 MB pieces and are stored as ≤ 9 MB part files (`LessonStorage`); unfinished uploads are cleaned after 7 days. |
| Few DB connections | One PDO connection per request (`Database` is created once in `App`). |
| No env-var panel | Settings live in `secrets.php`, uploaded once. |

## 5. Workflow

- Work on a branch (`v2/...`); never commit to `main` directly.
- Before committing: `composer lint`, `composer test` (PHPUnit) and, when a database is available, `tools/e2e-all.sh` (test databases
  only). It installs once and runs every `tools/e2e-*.sh` suite in parallel, each on its own copy; name suites to run only those
  (`tools/e2e-all.sh e2e-notes`), and use `FEATURES=on` or `off` to switch every feature flag. A new area gets its own `tools/e2e-<area>.sh`,
  which must create its own data. CI runs all of them. Ideally also try Apache, which honours the .htaccess files.
- Anything InfinityFree cannot run goes behind a flag in `config/features.php`, with a working fallback and an entry in `docs/upgrades.md`.
  The plan and decisions are in `docs/roadmap.md`.
- After adding a migration, run `php tools/build-schema.php` to refresh `database/schema.sql`
  (a unit test fails if it is out of date). See `docs/database.md`.
- New tables arrive as migrations; on the live site the tutor applies them with the dashboard's "Update database" button.
- Schema changes: a new numbered file in `database/migrations/` — never edit an applied migration.
- Keep each change focused; describe it clearly in the commit message.
