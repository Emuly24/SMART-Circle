<?php

declare(strict_types=1);

/*
 * SMART Circle — server secrets.
 *
 * 1. Copy this file to secrets.php in the same folder.
 * 2. Fill in the real values.
 * 3. Upload secrets.php to the server ONCE (InfinityFree file manager / FTP).
 *    It is git-ignored and never deployed by GitHub Actions.
 *
 * Any key here overrides the same key in config/app.php.
 */

return [
    'app' => [
        'url'   => 'https://your-site.example',
        'debug' => false,
        // Optional: the Cloudflare share Worker (tools/cloudflare). Easier: Dashboard > Settings > "Share link address".
        // 'share_url' => 'https://smart-circle.yourname.workers.dev',
    ],

    // InfinityFree control panel -> MySQL Databases
    'db' => [
        'host'     => 'sqlXXX.infinityfree.com',
        'name'     => 'if0_XXXXXXXX_smartcircle',
        'user'     => 'if0_XXXXXXXX',
        'password' => 'change-me',
    ],

    'security' => [
        // A long random string. Needed once to run /install, then you can remove it.
        // Generate: php -r "echo bin2hex(random_bytes(24));"
        'install_token' => 'replace-with-a-long-random-string',
        // Only with the feature tutor_action_email_edge (docs/upgrades.md): the key our own timer signs with.
        // 'timer_key' => 'another-long-random-string',
    ],

    // Where emails about waiting work go (new applications, re-checks, reports ...). Empty: the address under 'mail'.
    // 'tutor_action_email' => 'smartcircle@zohomail.com',

    // Only with the feature realtime_push (docs/upgrades.md): what `php bin/push-keys.php` prints.
    // 'push' => ['public_key' => '', 'private_key' => ''],

    // Zoho Mail SMTP: the address the site sends from (and that letters show for replies). See docs/email.md.
    'mail' => [
        'username' => 'smartcircle@zohomail.com',
        'password' => 'your-zoho-password-or-app-password',
    ],
];
