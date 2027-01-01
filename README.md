# SMART Circle

Free lessons, notes and practice for Form 1–4 students in Malawi, made for weak internet and shared phones. Students ask for topics their school has taught; tutors
record lessons on a board; every lesson says where it is used in everyday life. **Understand it. Apply it.**

See the story on the site at `/tour`, or open `brand/characters/chain.html`.

## Run it on your computer

Needs PHP 8.1 or newer (`pdo_mysql`, `gd`, `mbstring`) and MySQL or MariaDB.

```
composer install                                  # only for the tests
cp secrets.example.php secrets.php                # database, app.url, install token
php -S 127.0.0.1:8100 -t public tools/dev-router.php
```

Open the site: the installer creates the tables and the first tutor.

## Test it

```
composer lint && composer test       # syntax, unit tests, the board's own tests
tools/e2e-all.sh                     # every end-to-end suite, in parallel, on test databases
FEATURES=on tools/e2e-all.sh         # the same with every feature switched on (or off)
```

## Put it online

A push to `main` runs all checks and uploads the site to InfinityFree by FTP. Then open the dashboard and press **Update database** if it asks. Settings that must
stay secret live only in `/secrets.php` on the server.

## Folders

| Folder | What is in it |
|---|---|
| `public/` | The only folder the web sees: `index.php`, styles, scripts, fonts, films |
| `src/Presentation`, `Application`, `Data`, `Support` | The layers ([architecture](docs/architecture.md)) |
| `config/` | Defaults and feature flags |
| `database/` | Migrations, the whole schema, English word lists, practice drafts |
| `tools/` | Builders, end-to-end tests, the video maker |
| `brand/` | Logo, colours, characters |
| `docs/` | The guides below |

## Guides

| For | Read |
|---|---|
| Teaching: notes, quiz, board, booklets | [authoring](docs/authoring.md), [practice](docs/practice.md), [english](docs/english.md), [writing](docs/writing.md) |
| People | [alumni](docs/alumni.md), [email](docs/email.md) |
| Pages that feel alive, and the story | [ux](docs/ux.md), [story](docs/story.md) |
| Without internet: what works where | [offline](docs/offline.md) |
| Programs | [architecture](docs/architecture.md), [api](docs/api.md), [database](docs/database.md) |
| What can be switched on, and on which host | [upgrades](docs/upgrades.md) |
| Plan and decisions | [roadmap](docs/roadmap.md) |
| Rules for every change | [CLAUDE.md](CLAUDE.md) |
