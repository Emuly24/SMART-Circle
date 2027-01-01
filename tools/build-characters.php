<?php

declare(strict_types=1);

/*
 * Checks the story and writes the pages to look at it: brand/characters/index.html (everyone, in colour and in grey) and
 * brand/characters/chain.html (every scene with its cards and what it covers). Needs no website and no database.
 *   php tools/build-characters.php [--check]     --check: writes nothing; fails when something is missing or out of date
 */

require dirname(__DIR__) . '/config/bootstrap.php';

use SmartCircle\Application\Story\Cast;
use SmartCircle\Application\Story\Coverage;
use SmartCircle\Application\Story\Scenes;
use SmartCircle\Presentation\Story\Figures;
use SmartCircle\Presentation\Story\Stage;

$check = in_array('--check', $argv, true);
$errors = array_map(static fn (string $k): string => 'No scene shows: ' . Coverage::MUST_SHOW[$k], Scenes::missing());
$given = array_column(Scenes::ALL, 'out');
foreach (Scenes::ALL as $key => $s) {
    foreach (array_filter([$s['in'], $s['also'] ?? null]) as $card) {
        in_array($card, $given, true) || $errors[] = "Scene $key takes \"$card\", which no scene hands on.";
    }
    foreach ($s['covers'] as $c) {
        isset(Coverage::MUST_SHOW[$c]) || $errors[] = "Scene $key covers \"$c\", which is not in the list.";
    }
    str_contains(Stage::draw($s, $key), '</svg>') || $errors[] = "Scene $key cannot be drawn.";
}

$page = static fn (string $title, string $body): string => "<!doctype html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"><title>$title</title>\n"
    . '<link rel="stylesheet" href="../../public/assets/css/app.css"><link rel="stylesheet" href="../../public/assets/css/story.css"><link rel="stylesheet" href="sheet.css"></head><body><main class="container">' . "\n<h1>$title</h1>\n$body</main></body></html>\n";
$people = '<p>The same people everywhere: the tour, the film, empty pages. Each is drawn by <code>Figures</code> from one line in <code>Cast</code>. Below each: the same in grey, for prints.</p><div class="sheet">';
foreach (Cast::PEOPLE as $key => $p) {
    $people .= '<section class="card"><h2 class="h3">' . e($p['name']) . '</h2><p class="muted">' . e($p['role']) . '</p>' . Figures::picture($key) . '<div class="grey">' . Figures::picture($key) . '</div><p>' . e($p['about']) . "</p></section>\n";
}
$people .= '</div><h2>Poses</h2><div class="sheet sheet--small">';
foreach (Cast::POSES as $pose => $label) {
    $people .= '<figure>' . Figures::picture('alice', $pose) . '<figcaption>' . e($label) . "</figcaption></figure>\n";
}
$people .= '</div><h2>Faces</h2><div class="sheet sheet--small">';
foreach (Cast::MOODS as $mood => $label) {
    $people .= '<figure>' . Figures::picture('osman', 'rest', $mood) . '<figcaption>' . e($label) . "</figcaption></figure>\n";
}
$people .= '</div><h2>The cards</h2><p>Every card is something that exists on the site.</p><div class="sheet sheet--small">';
foreach (array_keys(Scenes::CARDS) as $card) {
    $people .= Stage::cardPicture($card) . "\n";
}
$chain = '<p>Each scene takes the card on the left from an earlier scene and hands on the card on the right. Under each scene: what it covers.</p>';
foreach (Scenes::byChapter() as $key => $scenes) {
    $chain .= '<h2>' . e(Scenes::CHAPTERS[$key][2] . '. ' . Scenes::CHAPTERS[$key][0]) . '</h2><div class="chain">';
    foreach ($scenes as $k => $s) {
        $chain .= '<section>' . Stage::draw($s, $s['en'][0]) . '<h3>' . e($k) . '</h3><p>' . e($s['en'][0]) . '</p><p lang="ny" class="muted">' . e($s['ny'][0]) . '</p><p class="covers">' . implode(' ', array_map(static fn (string $c): string => '<span class="tag">' . e(Coverage::MUST_SHOW[$c]) . '</span>', $s['covers'])) . "</p></section>\n";
    }
    $chain .= '</div>';
}

$dir = dirname(__DIR__) . '/brand/characters';
foreach (['index.html' => $page('The people of SMART Circle', $people . '</div>'), 'chain.html' => $page('The chain of the story', $chain)] as $name => $html) {
    if ($check) {
        is_file("$dir/$name") && file_get_contents("$dir/$name") === $html || $errors[] = "brand/characters/$name is out of date: run php tools/build-characters.php";
    } else {
        is_dir($dir) || mkdir($dir, 0755, true);
        file_put_contents("$dir/$name", $html);
    }
}
if ($errors !== []) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}
echo count(Scenes::ALL), ' scenes, ', count(Coverage::MUST_SHOW), " things to show: complete.\n";
