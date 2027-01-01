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
