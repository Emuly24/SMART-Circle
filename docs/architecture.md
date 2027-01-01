# Architecture

```
 phone or computer                          web server (InfinityFree: PHP, MySQL, nothing else)
┌───────────────────────────┐   HTTPS   ┌──────────────────────────────────────────────────────┐
│ pages (HTML, CSS, small JS)│ ───────► │ public/index.php                                      │
│ service worker: copies     │           │   Presentation  routes, middleware, controllers,      │
│ outbox: waits to send      │           │                 templates, /api/v1                    │
│ IndexedDB: saved lessons   │ ◄─────── │   Application   rules and use-cases                   │
└───────────────────────────┘           │   Data          repositories, lesson files            │
 apps (after a host move) ── /api/v1 ──► │   Support       config, phone numbers, PDF, QR, JWT   │
                                         └────────┬──────────────┬──────────────────────────────┘
                                              MySQL          storage/ (lessons, pictures, logs)
                                                                 │ queue, a few at a time
                                                             Zoho SMTP (email)
```

## One request

1. `.htaccess` sends everything into `public/`. `index.php` starts `App`, which opens one database connection.
2. Middleware checks the login, the role, agreements and the form token.
3. A controller reads the `Request`, calls a service and renders a template, or answers JSON.
4. After the answer, small waiting jobs run (`JobRunner`, the mail queue): InfinityFree has no cron.

Presentation never runs SQL, Application never reads `$_POST` or prints HTML, and Data has no rules. CLAUDE.md has the full table.

## Where decisions are made

| Question | One place |
|---|---|
| May this student open the topic? (the honesty rule) | `AccessService` |
| Which subjects exist, and who takes them? | `Support/Subjects` |
| May this team tutor or teacher touch the subject? | `SubjectGuard` |
| May this alumnus advise? | `AlumniBridgeService::voice` |
| What is switched on? | `config/features.php`, `Support/Features`, [upgrades.md](upgrades.md) |
| Which pages may stay on a device, and how long? | `Home/OfflineRules`, [offline.md](offline.md) |
| What can an app call? | `Presentation/Api/ApiRoutes`, [api.md](api.md) |

## Lessons

A lesson is a recording of pen strokes, events and sound (`.scl`), not a video: an hour takes a few MB. It is uploaded in pieces of 1 MB, stored in
parts under 10 MB and drawn again in the player by the same engine that the board uses (`public/assets/js/board`).

## Safety

Prepared statements everywhere; every value through `e()`; a strict Content-Security-Policy without inline code; form tokens on every POST; limits per person and
address in the database; passwords hashed by PHP; files served only through access checks; secrets only in `/secrets.php`; the audit log is never changed by the site.
