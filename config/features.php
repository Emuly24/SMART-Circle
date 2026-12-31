<?php

declare(strict_types=1);

/*
 * Feature flags: every feature that needs a stronger host than InfinityFree, or a decision by the tutor.
 *
 * A flag is listed here only once the feature is built. Each one works in both positions: off means the
 * fallback runs, never that something breaks. To change one on the server, add to secrets.php:
 *
 *     'features' => ['turnstile' => true],
 *
 * docs/upgrades.md explains what each flag needs and what to change with it (a unit test checks the two agree).
 */

return [
    'flags' => [
        'ink_webgl' => [
            'default'  => true,
            'what'     => 'The lesson board draws ink with the graphics chip of the device, so that full pages scroll and zoom smoothly.',
            'needs'    => 'Nothing on the server: a phone, tablet or computer with WebGL2. Slow or old devices are noticed and use the fallback.',
            'fallback' => 'The same ink on a plain canvas.',
        ],
        'turnstile' => [
            'default'  => false,
            'what'     => 'Cloudflare Turnstile check on public forms, on top of the built-in spam protection.',
            'needs'    => 'A free Cloudflare account, a site key and secret key in secrets.php, and a host that allows outgoing HTTPS.',
            'fallback' => 'Honeypot, time trap and per-address limits kept in the database.',
        ],
    ],
];
