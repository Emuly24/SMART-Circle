<?php
/**
 * A tick for each topic of a form and subject: for a whole school or one class.
 * @var list<array<string, mixed>> $tree topics with coverage (and taught_on)
 * @var string $subject
 * @var array<string, string> $statuses
 * @var array<string, mixed>|null $posted choices to show again after an error
 */
$row = static function (array $t, bool $sub) use ($statuses, $posted): string {
    $id = (int) $t['id'];
    $now = is_string($posted[$id] ?? null) ? $posted[$id] : $t['coverage'];
    $html = '<li class="cov-row' . ($sub ? ' cov-row--sub' : '') . '"><span class="cov-row__title">'
        . ($t['unit'] && !$sub ? '<small>' . e($t['unit']) . '</small> ' : '') . e($t['title'])
        . (!empty($t['taught_on']) ? ' <span class="cov-row__day">' . e(date('j M Y', (int) strtotime((string) $t['taught_on']))) . '</span>' : '')
        . '</span><span class="cov-row__choices" role="radiogroup" aria-label="' . e($t['title']) . '">';
    foreach (['' => 'Not yet'] + $statuses as $value => $label) {
        $html .= '<label class="cov-choice cov-choice--' . e($value === '' ? 'none' : $value) . '"><input type="radio" name="status[' . $id . ']" value="' . e($value) . '"'
            . ($now === $value ? ' checked' : '') . '> ' . e($label) . '</label>';
    }

    return $html . '</span></li>';
};
?>
<?php foreach ($tree as $t): ?>
    <ul class="cov-group topic-item--<?= e($subject) ?>">
        <?= $row($t, false) ?>
        <?php foreach ($t['children'] as $c): ?><?= $row($c, true) ?><?php endforeach; ?>
    </ul>
<?php endforeach; ?>
