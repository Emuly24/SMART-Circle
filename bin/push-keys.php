<?php

declare(strict_types=1);

/* Makes the keys for messages to phones (flag realtime_push). Put what it prints into secrets.php; never into the repository. */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/config/bootstrap.php';
$k = SmartCircle\Support\WebPush::newKeys();
echo "'push' => [\n    'public_key'  => '{$k['public']}',\n    'private_key' => '{$k['private']}',\n],\n";
