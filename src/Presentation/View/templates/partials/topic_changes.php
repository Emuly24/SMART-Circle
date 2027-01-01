<?php
/**
 * What a change does to a topic, field by field.
 * @var array<string, array{from: mixed, to: mixed}> $changes
 */
$labels = \SmartCircle\Application\Topics\TopicService::DETAILS + ['unit' => 'Unit', 'objectives' => 'Learning objectives', 'is_active' => 'Shown to students'];
$say = static fn (string $f, mixed $v): string => $f === 'is_active' ? ((int) $v === 1 ? 'yes' : 'no') : ((string) ($v ?? '') === '' ? 'empty' : (string) $v);
?>
<ul class="topic-changes"><?php foreach ($changes as $f => $c): ?>
    <li><strong><?= e($labels[$f] ?? $f) ?>:</strong> <del><?= e($say($f, $c['from'] ?? null)) ?></del> → <ins><?= e($say($f, $c['to'] ?? null)) ?></ins></li>
<?php endforeach; ?></ul>
