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
