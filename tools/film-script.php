<?php

declare(strict_types=1);

/*
 * Everything the film needs from the story, as JSON: the scenes and their words, looks, colours, screens and cards.
 * Used by tools/build-videos.mjs; developers only.
 *   php tools/film-script.php https://the-address-on-the-last-card
 */

require dirname(__DIR__) . '/config/bootstrap.php';

use SmartCircle\Application\Story\Cast;
use SmartCircle\Application\Story\Play;
use SmartCircle\Application\Story\Scenes;
use SmartCircle\Presentation\Story\Panels;
use SmartCircle\Presentation\Story\Stage;
use SmartCircle\Support\QrCode;

$css = file_get_contents(dirname(__DIR__) . '/public/assets/css/app.css') . file_get_contents(dirname(__DIR__) . '/public/assets/css/story.css');
preg_match_all('/--([a-z0-9-]+):\s*(#[0-9A-Fa-f]{3,8}|rgba?\([^)]*\))/', $css, $m, PREG_SET_ORDER);
$colours = [];
foreach ($m as [, $name, $value]) {
    $colours[$name] ??= $value; // the first one is the light theme
}
$site = rtrim($argv[1] ?? 'https://example.org', '/');
$screens = [];
foreach (array_unique(array_column(Scenes::ALL, 'panel')) as $name) {
    $screens[$name] = Panels::draw($name);
}

echo json_encode([
    'scenes' => Scenes::ALL, 'chapters' => Scenes::CHAPTERS, 'values' => Scenes::VALUES, 'hello' => Scenes::HELLO, 'promise' => Scenes::PROMISE, 'opening' => Scenes::OPENING, 'reel' => Scenes::REEL, 'facts' => Scenes::FACTS,
    'looks' => array_map(static fn (array $p): array => $p['look'], Cast::PEOPLE), 'jobs' => array_map(static fn (array $p): array => $p['job'], Cast::PEOPLE), 'names' => array_map(static fn (array $p): string => $p['name'], Cast::PEOPLE), 'full' => array_map(static fn (array $p): string => $p['full'] ?? $p['name'], Cast::PEOPLE),
    'play' => ['scenes' => Play::SCENES, 'people' => Play::PEOPLE, 'looks' => Play::LOOKS],
    'colours' => $colours, 'screens' => $screens, 'cards' => array_combine(array_keys(Scenes::CARDS), array_map(Stage::cardPicture(...), array_keys(Scenes::CARDS))),
    'qr' => QrCode::matrix($site . '/join'), 'site' => (string) preg_replace('#^https?://#', '', $site),
], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
