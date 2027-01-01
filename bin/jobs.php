<?php

declare(strict_types=1);

/*
 * The site's waiting work (emails, seat checks, the Monday digest, push messages), started by the server's own timer instead of by visits.
 * Only for a host with cron, and with the flag background_jobs (docs/upgrades.md):
 *
 *     * * * * * php /path/to/site/bin/jobs.php
 */

use SmartCircle\Presentation\App;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$config = require dirname(__DIR__) . '/config/bootstrap.php';
exit((new App($config))->runJobs() ? 0 : 1);
