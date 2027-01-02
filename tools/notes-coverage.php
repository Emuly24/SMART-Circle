<?php

declare(strict_types=1);

// Which topics have ready-made notes, work for marks and practicals, and which still wait:
//   php tools/notes-coverage.php [form] [subject]

require __DIR__ . '/../config/bootstrap.php';

use SmartCircle\Application\Notes\ReadyNotesText;

$have = [];
foreach (glob(__DIR__ . '/../database/notes/*.txt') ?: [] as $f) {
    [$form, $subject] = explode('-', basename($f));
    $text = (string) file_get_contents($f);
    $n = ReadyNotesText::parse($text);
    $have["$form-$subject"][mb_strtolower($n['topic'])] = ($n['work'] !== [] ? 'kit  ' : 'notes') . (str_contains($text, "\n# Practical: ") ? ' +practical' : '');
}
$sum = ['all' => 0, 'kit' => 0, 'notes' => 0];
foreach (glob(__DIR__ . '/../database/practice/[1-4]-*.txt') ?: [] as $f) {
    $key = basename($f, '.txt');
    [$form, $subject] = explode('-', $key);
    preg_match_all('/^# (.+)$/m', (string) file_get_contents($f), $m);
    $show = (!isset($argv[1]) || $argv[1] === $form) && (!isset($argv[2]) || $argv[2] === $subject);
    $done = 0;
    $lines = '';
    foreach ($m[1] as $topic) {
        $state = $have[$key][mb_strtolower(trim($topic))] ?? '';
        $sum['all']++;
        $sum['kit'] += str_starts_with($state, 'kit') ? 1 : 0;
        $sum['notes'] += str_starts_with($state, 'notes') ? 1 : 0;
        $done += str_starts_with($state, 'kit') ? 1 : 0;
        $lines .= '  ' . str_pad($state ?: '-', 16) . ' ' . trim($topic) . "\n";
    }
    if ($show) {
        echo str_pad($key, 16), $done, ' of ', count($m[1]), isset($argv[1]) ? "\n" . $lines : "\n";
    }
}
echo "Topics: {$sum['all']}; complete: {$sum['kit']}; notes without work for marks: {$sum['notes']}; waiting: ", $sum['all'] - $sum['kit'] - $sum['notes'], "\n";
