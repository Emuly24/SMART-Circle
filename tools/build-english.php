<?php

declare(strict_types=1);

/*
 * Builds the English word lists of the site (database/english) from the tutor's files and from database/seeds/english.
 * Run on a computer, never on the server; commit what it writes.
 *
 *   php tools/build-english.php <folder with the tutor's files>     everything
 *   php tools/build-english.php                                     only the topics kept in database/seeds/english
 *
 * Each topic gets index.json (how many, the groups, the "start here" sets), guide.txt (the six parts) and numbered files of
 * 100 entries, so that a page never loads a whole list. An entry keeps its number (i): students' devices, and the tutor's
 * corrections in the database, refer to it. Never renumber: add new words at the end of a source file.
 *
 * Entry: i number, t words, m meaning, x example with the words in ** **, g group (index), n note, o wrong answers for the
 * gap, k what it shares with others (for "Find the shared word"), f the five forms of a verb, h 1 = held back for the tutor.
 */

const CHUNK = 100;
/** Not for the youngest students until the tutor says so: nudity, swearing, affairs, hurtful names. */
const HELD = [
    'verb-forms' => [3946],
    'phrasal-verbs' => [3649],
    'prepositions' => [3171],
    'idioms' => [551, 878, 1611, 1817, 2158, 2842, 3489, 3637, 4735, 5118, 5443, 5512, 5910, 6117, 7328, 8746, 8801, 8983],
];

$root = dirname(__DIR__);
$seeds = $root . '/database/seeds/english';
$out = $root . '/database/english';
$from = $argv[1] ?? '';

function fail(string $why): never
{
    fwrite(STDERR, $why . "\n");
    exit(1);
}

/** @return list<list<string>> */
function csv(string $folder, string $name): array
{
    $file = glob(rtrim($folder, '/') . '/*' . $name . '.csv')[0] ?? fail("No $name.csv in $folder");
    $h = fopen($file, 'r');
    $rows = [];
    while (($r = fgetcsv($h, null, ',', '"', '')) !== false) {
        $rows[] = array_map('trim', $r);
    }
    array_shift($rows);
    foreach ($rows as $n => $r) {
        if ((int) $r[0] !== $n + 1) {
            fail("$name: row " . ($n + 1) . ' has number ' . $r[0]);
        }
    }

    return $rows;
}

function md(string $folder, string $name): string
{
    return (string) file_get_contents(glob(rtrim($folder, '/') . '/*' . $name . '.md')[0] ?? fail("No $name.md in $folder"));
}

/** Rows of the tables in a part of a document: list of cells. @return list<list<string>> */
function tableRows(string $md): array
{
    preg_match_all('/^\|(.+)\|\s*$/m', $md, $m);

    return array_values(array_map(static fn (string $l): array => array_map('trim', explode('|', $l)), array_filter($m[1], static fn (string $l): bool => !preg_match('/^[\s|:-]+$/', $l))));
}

/** The five parts of the learner's guide, and "how to learn" as the sixth. */
function guide(string $md): string
{
    $a = substr($md, (int) strpos($md, '## 1. Topic Explanation'));
    $partB = (int) strpos($a, '# Part B');
    $b = substr($a, $partB);
    $a = substr($a, 0, $partB);
    $extra = '';
    if (preg_match('/^### Practice\n(.*?)(?=^### |\z)/ms', $a, $m)) {
        $extra = "\n### Practice\n" . $m[1];
        $a = str_replace($m[0], '', $a);
    }
    $a = (string) preg_replace('/^### How to Use the Database\n.*\z/ms', '', $a);
    $learn = preg_match('/^(?:###|\*\*)\s*How to learn\**\n(.*?)(?=^#|\z)/ms', $b, $m) ? trim($m[1])
        : "1. Choose **one field** that you like or need.\n2. Learn **five words a day**, not fifty.\n3. Read the meaning, then read the example.\n4. Cover the example and write **your own sentence**.\n5. Test yourself again after one day, one week and one month.";
    $a = (string) preg_replace_callback('/^## (\d\. )(.+)$/m', static fn (array $m): string => '## ' . $m[1] . ucfirst(strtolower($m[2])), trim($a));

    return trim($a) . "\n\n## 6. How to learn and practise\n\n" . $learn . "\n" . $extra;
}

/** @param list<array<string, mixed>> $entries @param list<string> $groups @param list<array{name: string, ids: list<int>}> $sets */
function save(string $topic, array $entries, array $groups, array $sets, string $guide): void
{
    global $out;
    $dir = $out . '/' . $topic;
    is_dir($dir) || mkdir($dir, 0755, true);
    array_map('unlink', glob($dir . '/*') ?: []);
    $counts = array_count_values(array_column($entries, 'g'));
    $list = [];
    $from = 1;
    foreach ($groups as $g => $name) {
        $n = $counts[$g] ?? 0;
        for ($i = $from; $i < $from + $n; $i++) {
            $entries[$i - 1]['g'] === $g || fail("$topic: entry $i is not in its group ($name)");
        }
        $list[] = ['name' => $name, 'from' => $from, 'count' => $n];
        $from += $n;
    }
    foreach ($entries as $n => $e) {
        $e['i'] === $n + 1 || fail("$topic: number {$e['i']} in place " . ($n + 1));
        if ($e['t'] === '' || $e['m'] === '') {
            fail("$topic: entry {$e['i']} is not complete");
        }
        if (isset($e['o']) && preg_match('/\*\*(.+?)\*\*/', $e['x'], $m) && in_array(mb_strtolower($m[1]), array_map('mb_strtolower', $e['o']), true)) {
            fail("$topic: entry {$e['i']} has its answer among the wrong ones");
        }
        if (in_array($e['i'], HELD[$topic] ?? [], true)) {
            $entries[$n]['h'] = 1;
        }
    }
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
    foreach (array_chunk($entries, CHUNK) as $n => $some) {
        file_put_contents(sprintf('%s/%03d.json', $dir, $n + 1), "[\n" . implode(",\n", array_map(static fn (array $e): string => json_encode($e, $flags), $some)) . "\n]\n");
    }
    file_put_contents($dir . '/index.json', json_encode(['count' => count($entries), 'groups' => $list, 'sets' => $sets, 'held' => HELD[$topic] ?? []], $flags) . "\n");
    file_put_contents($dir . '/guide.txt', rtrim($guide) . "\n");
    printf("%-18s %5d entries, %2d groups, %2d sets, %d with a gap\n", $topic, count($entries), count($groups), count($sets), count(array_filter($entries, static fn (array $e): bool => str_contains($e['x'] ?? '', '**'))));
}

/** Gives an idiom the word it shares with others (heart, hand, water ...), when that word is in the bold part of its example. */
function sharedWords(array $entries): array
{
    $small = array_flip(explode(' ', 'about above after again against all and any are around away back be before behind being but by can come could did do does down each else ever every for from get give go going good got had has have her him his how if in into is it its just keep know let like long make more much my never new no not now of off on one or other our out over own put same she should so some someone something take than that the their them then there they thing things this through to too two under up us very was way we well were what when where who will with without would yes you your'));
    $words = static fn (string $s): array => array_unique(array_filter(preg_split("/[^a-z'-]+/", strtolower($s)) ?: [], static fn (string $w): bool => strlen($w) > 2 && !isset($small[$w]) && !str_contains($w, "'")));
    $count = [];
    foreach ($entries as $e) {
        foreach ($words($e['t']) as $w) {
            $count[$w] = ($count[$w] ?? 0) + 1;
        }
    }
    foreach ($entries as $n => $e) {
        preg_match_all('/\*\*(.+?)\*\*/', $e['x'], $m);
        $best = '';
        foreach (array_intersect($words($e['t']), $words(implode(' ', $m[1]))) as $w) {
            if ($count[$w] >= 6 && $count[$w] > ($count[$best] ?? 0)) {
                $best = $w;
            }
        }
        if ($best !== '') {
            $entries[$n]['k'] = $best;
        }
    }

    return $entries;
}

/** @return array{list<string>, array<string, int>} */
function letters(array $entries): array
{
    $l = array_values(array_unique($entries));

    return [$l, array_flip($l)];
}

/* ---------- The tutor's files ---------- */

if ($from !== '') {
    // Idioms and phrasal verbs: the table has the numbers, the document has the words in bold.
    foreach (['idioms' => 'English_Idioms_Master_Database', 'phrasal-verbs' => 'English_Phrasal_Verbs_Master_Database'] as $topic => $name) {
        $rows = csv($from, $name);
        $md = md($from, $name);
        $bold = [];
        foreach (tableRows(substr($md, (int) strpos($md, '# Part C'))) as $r) {
            $bold[$r[0]] = $r[2] ?? '';
        }
        [$groups, $at] = letters(array_column($rows, 1));
        $entries = [];
        $ids = [];
        foreach ($rows as [$id, $letter, $term, $meaning, $example]) {
            $x = $bold[$term] ?? '';
            if (str_replace('**', '', $x) !== $example) {
                fail("$topic $id: the document and the table differ: $x / $example");
            }
            $e = ['i' => (int) $id, 't' => $term, 'm' => $meaning, 'x' => $x, 'g' => $at[$letter]];
            if ($topic === 'phrasal-verbs') {
                $e['k'] = substr($term, (int) strpos($term, ' ') + 1);
            }
            $entries[] = $e;
            $ids[$term] = (int) $id;
        }
        $sets = [];
        if ($topic === 'idioms') {
            foreach (preg_split('/^# (?=Unit \d)/m', md($from, 'Idioms_Student_Edition')) as $n => $unit) {
                if ($n === 0) {
                    continue;
                }
                $title = preg_replace('/^Unit \d+: /', '', strtok($unit, "\n"));
                $words = array_map(static fn (array $r): string => str_replace('**', '', $r[0]), tableRows(explode('###', $unit)[0]));
                $sets[] = ['name' => $title, 'ids' => array_values(array_filter(array_map(static fn (string $w): int => $ids[$w] ?? 0, $words)))];
            }
        } else {
            preg_match('/### Where to begin(.*?)^# /ms', $md, $m);
            $sets[] = ['name' => 'The first twenty', 'ids' => array_values(array_filter(array_map(static fn (array $r): int => $ids[$r[0]] ?? 0, tableRows($m[1]))))];
        }
        if ($topic === 'idioms') {
            $entries = sharedWords($entries);
        }
        save($topic, $entries, $groups, $sets, guide($md));
    }

    // Verb forms. Irregular verbs are those whose past is not made with -ed.
    $entries = [];
    $rows = csv($from, 'English_Verb_Forms_Master_Database');
    [$groups, $at] = letters(array_map(static fn (array $r): string => strtoupper($r[1][0]), $rows));
    $md = md($from, 'English_Verb_Forms_Master_Database');
    $irregular = [];
    foreach (tableRows(substr($md, (int) strpos($md, '# Part C'))) as $r) {
        if (str_contains($r[2] ?? '', '**')) {
            $irregular[] = str_replace('**', '', $r[0]);
        }
    }
    foreach ($rows as [$id, $base, $s, $past, $pp, $ing, $meaning]) {
        $e = ['i' => (int) $id, 't' => $base, 'm' => $meaning, 'f' => [$s, $past, $pp, $ing], 'g' => $at[strtoupper($base[0])]];
        if (in_array($base, $irregular, true)) {
            $e['n'] = 'irregular';
        }
        $entries[] = $e;
    }
    $common = ['be', 'have', 'do', 'go', 'come', 'see', 'say', 'take', 'give', 'get', 'make', 'know', 'think', 'tell', 'write', 'read', 'eat', 'drink', 'run', 'speak', 'buy', 'bring', 'teach', 'catch', 'break', 'choose', 'sing', 'swim', 'begin', 'fall', 'grow', 'throw', 'draw', 'drive', 'ride', 'sell', 'sleep', 'sit', 'stand', 'win'];
    $ids = array_column($entries, 'i', 't');
    $sets = [['name' => 'Forty irregular verbs to know first', 'ids' => array_values(array_filter(array_map(static fn (string $w): int => $ids[$w] ?? 0, $common)))]];
    $irr = array_column(array_filter($entries, static fn (array $e): bool => isset($e['n'])), 'i');
    foreach (array_chunk($irr, 50) as $n => $some) {
        $sets[] = ['name' => 'Irregular verbs: ' . $entries[$some[0] - 1]['t'] . ' to ' . $entries[end($some) - 1]['t'], 'ids' => $some];
    }
    save('verb-forms', $entries, $groups, $sets, guide($md));

    // Prepositions first, by letter; then the verbs, by letter.
    $kinds = ['PREP-1' => 'one word', 'PREP-2' => 'two words', 'PREP-3+' => 'three or more words', 'PV' => 'verb + preposition', 'PV-OBJ' => 'verb + someone or something + preposition'];
    $entries = [];
    $names = [];
    $missing = 0;
    foreach (csv($from, 'English_Prepositions_and_Prepositional_Verbs_Database') as [$id, $term, $tag, $sense, $meaning, $example]) {
        $prep = str_starts_with($tag, 'PREP');
        $names[] = $prep ? 'Prepositions' : 'Verbs ' . strtoupper($term[0]);
        $word = $prep ? $term : $sense;
        // The preposition in the example: after the verb, so the last one; a preposition alone, the first.
        $x = $example;
        if (preg_match_all('/(?<![\w-])' . preg_quote($word, '/') . '(?![\w-])/i', $example, $m, PREG_OFFSET_CAPTURE)) {
            [$found, $pos] = $m[0][0];
            $x = substr($example, 0, $pos) . '**' . $found . '**' . substr($example, $pos + strlen($found));
        } else {
            $missing++;
        }
        $entries[] = ['i' => (int) $id, 't' => $term, 'm' => $meaning, 'x' => $x, 'g' => 0, 'n' => $prep ? $sense . ', ' . $kinds[$tag] : $kinds[$tag], 'k' => strtolower($word)];
    }
    $groups = array_values(array_unique($names));
    foreach ($entries as $n => $e) {
        $entries[$n]['g'] = array_search($names[$n], $groups, true);
    }
    // "Start here": the student edition, by its units. Its tables come from the printed book, so words are matched by example.
    $sets = [];
    $book = glob(rtrim($from, '/') . '/*Prepositions_Student_Edition.pdf')[0] ?? null;
    if ($book !== null && is_string($text = shell_exec('pdftotext -layout ' . escapeshellarg($book) . ' - 2>/dev/null')) && $text !== '') {
        foreach (array_slice(preg_split('/^\f?(?=Unit \d+: [^.\n]+$)/m', $text), 1) as $unit) {
            $plain = (string) preg_replace('/\s+/', ' ', explode('Exercise ', $unit)[0]);
            $in = [];
            foreach ($entries as $e) {
                if (strlen($e['x']) > 12 && str_contains($plain, str_replace('**', '', $e['x']))) {
                    $in[] = $e['i'];
                }
            }
            $sets[] = ['name' => trim((string) preg_replace('/^\f?Unit \d+: /', '', strtok($unit, "\n"))), 'ids' => $in];
        }
        $sets = array_values(array_filter($sets, static fn (array $s): bool => count($s['ids']) >= 5));
    }
    echo "  ($missing prepositions not found in their example)\n";
    save('prepositions', $entries, $groups, $sets, (string) file_get_contents($seeds . '/guide_prepositions.txt'));

    // Registers: fifty fields.
    $md = md($from, 'English_Registers_Master_Database');
    $entries = [];
    $groups = [];
    foreach (array_slice(preg_split('/^## \d+\. /m', substr($md, (int) strpos($md, '# Part B'))), 1) as $g => $field) {
        $groups[] = $name = trim((string) strtok($field, "\n"));
        foreach (array_slice(tableRows($field), 1) as [$term, $meaning, $example]) {
            $entries[] = ['i' => count($entries) + 1, 't' => $term, 'm' => $meaning, 'x' => $example, 'g' => $g, 'k' => $name];
        }
    }
    save('registers', $entries, $groups, [], guide($md));
}

/* ---------- Topics kept with the site ---------- */

/** @return list<array{0: string, 1: list<string>}> group, cells */
function seed(string $name): array
{
    global $seeds;
    $group = '';
    $rows = [];
    foreach (file("$seeds/$name.txt", FILE_IGNORE_NEW_LINES) ?: fail("No $name.txt") as $line) {
        if (str_starts_with($line, '## ')) {
            $group = substr($line, 3);
        } elseif ($line !== '' && $line[0] !== '#') {
            $rows[] = [$group, array_map('trim', explode('|', $line))];
        }
    }

    return $rows;
}
$words = static fn (string $list): array => array_values(array_filter(array_map('trim', explode(',', $list)), static fn (string $w): bool => $w !== ''));
$text = static fn (string $topic): string => (string) file_get_contents("$seeds/guide_$topic.txt");

foreach (['collocations', 'confusables' => 'confusable-words'] as $file => $topic) {
    $entries = [];
    $groups = [];
    foreach (seed(is_int($file) ? $topic : $file) as [$group, $c]) {
        in_array($group, $groups, true) || $groups[] = $group;
        $e = ['i' => count($entries) + 1, 't' => $c[0], 'm' => $c[1], 'x' => $c[2], 'g' => (int) array_search($group, $groups, true), 'o' => $words($c[3])];
        if ($topic === 'collocations') {
            $e['k'] = preg_match('/\*\*(.+?)\*\*/', $c[2], $m) ? strtolower(explode(' ', $c[0])[in_array(explode(' ', $c[0])[0], ['a', 'the'], true) ? 1 : 0]) : '';
        } else {
            $e['n'] = $c[4];
        }
        $entries[] = $e;
    }
    save($topic, $entries, $groups, [], $text($topic));
}

/* The forms of the verbs in the sentences come from the list of verb forms. */
$forms = [];
foreach (glob($out . '/verb-forms/0*.json') ?: [] as $f) {
    foreach (json_decode((string) file_get_contents($f), true) as $e) {
        $forms[$e['t']] = array_map(static fn (string $w): string => explode('/', $w)[0], $e['f']);
    }
}
$who = [['I', 'I'], ['She', 'she'], ['They', 'they'], ['Tamanda', 'she'], ['We', 'we'], ['My brother', 'he'], ['The students', 'they'], ['You', 'you'], ['Mr Banda', 'he'], ['Mary and John', 'they'], ['Chisomo', 'she'], ['My parents', 'they'], ['He', 'he']];
$third = static fn (string $p): bool => in_array($p, ['he', 'she', 'it'], true);
$be = static fn (string $p): string => $p === 'I' ? 'am' : ($third($p) ? 'is' : 'are');
$was = static fn (string $p): string => $p === 'I' || $third($p) ? 'was' : 'were';
$has = static fn (string $p): string => $third($p) ? 'has' : 'have';
$does = static fn (string $p): string => $third($p) ? 'does' : 'do';
$acts = array_column(seed('activities'), 1);

/* Tenses: thirteen, each with every activity. [name, use, often|once, time words, verb, wrong verbs, helper, rest] */
$tenses = [
    'Present simple' => ['a habit, or something that is always true', 1, 'every Saturday', static fn ($p, $b, $f) => [$third($p) ? $f[0] : $b, [$third($p) ? $b : $f[0], $f[3], ($p === 'I' ? 'am' : $be($p)) . ' ' . $b], $does($p), $b]],
    'Present continuous' => ['it is happening now', 1, 'at the moment', static fn ($p, $b, $f) => [$be($p) . ' ' . $f[3], [$f[3], $f[1], $be($p) . ' ' . $b], $be($p), $f[3]]],
    'Present perfect' => ['it is finished, and the result matters now', 2, 'already', static fn ($p, $b, $f) => [$has($p) . ' ' . $f[2], [($third($p) ? 'have' : 'has') . ' ' . $f[2], $has($p) . ' ' . $f[3], 'will ' . $b], $has($p), $f[2]]],
    'Present perfect continuous' => ['it began in the past and is still going on', 1, 'for an hour now', static fn ($p, $b, $f) => [$has($p) . ' been ' . $f[3], [$be($p) . ' ' . $f[3], $third($p) ? $f[0] : $b, $has($p) . ' ' . $f[3]], $has($p), 'been ' . $f[3]]],
    'Past simple' => ['it happened at a finished time in the past', 2, 'yesterday', static fn ($p, $b, $f) => [$f[1], [$has($p) . ' ' . $f[2], 'will ' . $b, $be($p) . ' ' . $f[3]], 'did', $b]],
    'Past continuous' => ['it was going on when something else happened', 1, 'when the bell rang', static fn ($p, $b, $f) => [$was($p) . ' ' . $f[3], [$be($p) . ' ' . $f[3], $has($p) . ' ' . $f[2], 'will ' . $b], $was($p), $f[3]]],
    'Past perfect' => ['it was finished before another time in the past', 2, 'before the bell rang', static fn ($p, $b, $f) => ['had ' . $f[2], [$has($p) . ' ' . $f[2], 'will ' . $b, 'had ' . $f[3]], 'had', $f[2]]],
    'Past perfect continuous' => ['it had been going on for some time before another time in the past', 1, 'for an hour before the bell rang', static fn ($p, $b, $f) => ['had been ' . $f[3], [$has($p) . ' been ' . $f[3], $be($p) . ' ' . $f[3], 'will ' . $b], 'had', 'been ' . $f[3]]],
    'Future simple' => ['it will happen later', 2, 'tomorrow', static fn ($p, $b, $f) => ['will ' . $b, [$f[1] === $b ? 'did ' . $b : $f[1], $has($p) . ' ' . $f[2], $was($p) . ' ' . $f[3]], 'will', $b]],
    'Future continuous' => ['it will be going on at a time in the future', 1, 'at this time tomorrow', static fn ($p, $b, $f) => ['will be ' . $f[3], [$was($p) . ' ' . $f[3], $has($p) . ' ' . $f[2], 'will been ' . $f[3]], 'will', 'be ' . $f[3]]],
    'Future perfect' => ['it will be finished before a time in the future', 2, 'by this time tomorrow', static fn ($p, $b, $f) => ['will have ' . $f[2], [$has($p) . ' ' . $f[2], $was($p) . ' ' . $f[3], 'will has ' . $f[2]], 'will', 'have ' . $f[2]]],
    'Future perfect continuous' => ['it will have been going on for some time', 1, 'for an hour by noon tomorrow', static fn ($p, $b, $f) => ['will have been ' . $f[3], [$was($p) . ' ' . $f[3], $has($p) . ' ' . $f[2], 'will have be ' . $f[3]], 'will', 'have been ' . $f[3]]],
    'Going to' => ['a plan, or something we can see is coming', 2, 'this afternoon', static fn ($p, $b, $f) => [$be($p) . ' going to ' . $b, ['going to ' . $b, $be($p) . ' going to ' . $f[3], $be($p) . ' go to ' . $b], $be($p), 'going to ' . $b]],
];
$entries = [];
$g = 0;
foreach ($tenses as $name => [$use, $object, $time, $make]) {
    foreach ($acts as $n => $a) {
        [$subject, $p] = $who[($n + $g * 5) % count($who)];
        $f = $forms[$a[0]] ?? fail('No forms of ' . $a[0]);
        [$verb, $wrong, $help, $rest] = $make($p, $a[0], $f);
        $end = ' ' . $a[$object] . ' ' . $time;
        $small = in_array($subject, ['She', 'They', 'We', 'You', 'He'], true) || str_starts_with($subject, 'My ') || str_starts_with($subject, 'The ') ? lcfirst($subject) : $subject;
        $entries[] = ['i' => count($entries) + 1, 't' => "$subject $verb$end.", 'm' => "$name: $use.", 'x' => "$subject **$verb**$end.", 'g' => $g,
            'n' => "Negative: $subject $help not $rest$end. Question: " . ucfirst($help) . " $small $rest$end?", 'o' => array_values(array_unique($wrong)), 'k' => $name];
    }
    $g++;
}
save('tenses', $entries, array_keys($tenses), [], $text('tenses'));

/* Question tags: the special ones by hand, then the everyday pattern with every activity. */
$entries = [];
$groups = [];
foreach (seed('tags') as [$group, $c]) {
    in_array($group, $groups, true) || $groups[] = $group;
    $entries[] = ['i' => count($entries) + 1, 't' => $c[0], 'm' => $c[3], 'x' => $c[0] . ', **' . $c[1] . '**?', 'g' => count($groups) - 1, 'o' => $words($c[2]), 'k' => $c[1]];
}
$not = ['do' => "don't", 'does' => "doesn't", 'did' => "didn't", 'am' => "aren't", 'is' => "isn't", 'are' => "aren't", 'was' => "wasn't", 'were' => "weren't", 'has' => "hasn't", 'have' => "haven't", 'had' => "hadn't", 'will' => "won't", 'can' => "can't", 'could' => "couldn't", 'should' => "shouldn't", 'must' => "mustn't", 'would' => "wouldn't"];
$patterns = [
    'Everyday: present and past simple' => [
        static fn ($p, $b, $f) => [$does($p), $third($p) ? $f[0] : $b, $does($p) . ' not ' . $b, 1, 'every week', 'There is no helping verb and the time is present, so the tag uses "' . $does($p) . '".'],
        static fn ($p, $b, $f) => ['did', $f[1], 'did not ' . $b, 2, 'yesterday', 'There is no helping verb and the time is past, so the tag uses "did".'],
    ],
    'Everyday: with is, was, has and had' => [
        static fn ($p, $b, $f) => [$be($p), $be($p) . ' ' . $f[3], $be($p) . ' not ' . $f[3], 1, 'now', 'Use the helping verb again: "' . $be($p) . '".'],
        static fn ($p, $b, $f) => [$was($p), $was($p) . ' ' . $f[3], $was($p) . ' not ' . $f[3], 1, 'at noon', 'Use the helping verb again: "' . $was($p) . '".'],
        static fn ($p, $b, $f) => [$has($p), $has($p) . ' ' . $f[2], $has($p) . ' not ' . $f[2], 2, 'today', 'Use the helping verb again: "' . $has($p) . '".'],
    ],
    'Everyday: with will, can, should and must' => array_map(static fn (string $m): Closure => static fn ($p, $b, $f) => [$m, "$m $b", $m === 'can' ? "cannot $b" : "$m not $b", 2, 'tomorrow', 'Use the helping verb again: "' . $m . '".'], ['will', 'can', 'should', 'must']),
];
foreach ($patterns as $name => $makes) {
    $groups[] = $name;
    foreach ($makes as $m => $make) {
        foreach ($acts as $n => $a) {
            $i = ($n + $m * 4) % count($who);
            if ($who[$i][0] === 'I') {
                $i++;
            }
            [$subject, $p] = $who[$i];
            [$help, $yes, $no, $object, $time, $why] = $make($p, $a[0], $forms[$a[0]]);
            $positive = ($n + $m) % 2 === 0;
            $sentence = $subject . ' ' . ($positive ? $yes : $no) . ' ' . $a[$object] . ' ' . $time;
            $tag = ($positive ? $not[$help] : $help) . ' ' . $p;
            $wrong = [($positive ? $help : $not[$help]) . ' ' . $p, "isn't it", ($positive ? $not : array_combine(array_keys($not), array_keys($not)))[in_array($help, ['do', 'does', 'did'], true) ? $be($p) : ($help === 'will' ? $does($p) : 'did')] . ' ' . $p];
            $entries[] = ['i' => count($entries) + 1, 't' => $sentence, 'm' => $why . ($positive ? ' The sentence is positive, so the tag is negative.' : ' The sentence is negative, so the tag is positive.')
                . (in_array(lcfirst($subject), ['she', 'they', 'we', 'you', 'he'], true) ? '' : " \"$subject\" becomes \"$p\"."),
                'x' => "$sentence, **$tag**?", 'g' => count($groups) - 1, 'o' => $wrong, 'k' => $tag];
        }
    }
}
save('question-tags', $entries, $groups, [], $text('question-tags'));

/* The order of adjectives: two, three and four before each noun. */
$kinds = ['opinion', 'size', 'age', 'shape', 'colour', 'origin', 'material', 'purpose'];
$made = [2 => [], 3 => [], 4 => []];
foreach (seed('adjectives') as $row => [, $c]) {
    $has8 = [];
    foreach ($kinds as $k => $kind) {
        $w = $words($c[$k + 2] ?? '');
        if ($w !== []) {
            $has8[$k] = $w;
        }
    }
    $keys = array_keys($has8);
    foreach ([2, 2, 3, 3, 3, 4] as $n => $size) {
        if (count($keys) < $size) {
            continue;
        }
        // A different choice each time, always in the right order.
        $pick = [];
        for ($i = 0; count($pick) < $size; $i++) {
            $pick[$keys[($row + $n * 2 + $i * ($size === 2 ? 3 : 1)) % count($keys)] ?? $keys[0]] = true;
            if ($i > 20) {
                foreach ($keys as $k) {
                    count($pick) < $size && $pick[$k] = true;
                }
            }
        }
        $pick = array_keys($pick);
        sort($pick);
        $chosen = array_map(static fn (int $k): string => $has8[$k][($n + $row) % count($has8[$k])], $pick);
        $plural = $c[0] === 'shoes';
        $phrase = static fn (array $w): string => ($plural ? '' : (preg_match('/^(?!use|Eur)[aeiou]/i', $w[0]) ? 'an ' : 'a ')) . implode(' ', $w) . ' ' . $c[0];
        $right = $phrase($chosen);
        $wrong = [];
        $r = $chosen;
        for ($i = 0; $i < 12 && count($wrong) < 3; $i++) {
            $a = $i % count($r);
            $b = ($i * 2 + 1) % count($r);
            [$r[$a], $r[$b]] = [$r[$b], $r[$a]];
            $w = $phrase($r);
            if ($w !== $right && !in_array($w, $wrong, true)) {
                $wrong[] = $w;
            }
        }
        if (isset($made[$size][$right]) || $wrong === []) {
            continue;
        }
        $made[$size][$right] = ['t' => $right, 'm' => implode(', ', array_map(static fn (int $k, string $w): string => "$w ($kinds[$k])", $pick, $chosen)), 'x' => ucfirst(str_replace('{}', "**$right**", $c[1])), 'o' => $wrong,
            'n' => 'The order is: ' . implode(', then ', array_map(static fn (int $k): string => $kinds[$k], $pick)) . '.'];
    }
}
$entries = [];
foreach (array_values($made) as $g => $some) {
    foreach ($some as $e) {
        $entries[] = ['i' => count($entries) + 1] + $e + ['g' => $g];
    }
}
save('adjective-order', $entries, ['Two adjectives', 'Three adjectives', 'Four adjectives'], [], $text('adjective-order'));
