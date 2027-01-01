<?php

declare(strict_types=1);

/* Writes the list of addresses in docs/api.md from ApiRoutes. Run it after changing ApiRoutes (a unit test checks). */

require dirname(__DIR__) . '/config/bootstrap.php';

use SmartCircle\Presentation\Api\ApiRoutes;

$file = dirname(__DIR__) . '/docs/api.md';
$doc = (string) file_get_contents($file);
$new = preg_replace_callback('/(<!-- routes -->\n).*?(<!-- \/routes -->)/s', static fn (array $m): string => $m[1] . ApiRoutes::table() . $m[2], $doc);
file_put_contents($argv[1] ?? $file, (string) $new);
