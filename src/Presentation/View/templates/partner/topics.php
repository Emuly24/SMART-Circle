<?php
/**
 * The syllabus topics of a teacher's subjects, and their suggestions.
 * @var int $form
 * @var string $subject
 * @var array<string, string> $names the teacher's subjects
 * @var list<array<string, mixed>> $tree
 * @var array<int, string> $pending topic id => edit | archive
 * @var list<array<string, mixed>> $mainTopics
 * @var list<array<string, mixed>> $suggestions
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
$row = static fn (array $t): string => '<a href="/partner/topics/' . e($t['id']) . '">' . ($t['code'] ? '<span class="muted">' . e($t['code']) . '</span> ' : '') . e($t['title']) . '</a>'
    . ($t['term'] ? ' <span class="muted">· Term ' . e($t['term']) . '</span>' : '')
    . (isset($pending[(int) $t['id']]) ? ' <span class="chip chip--open">' . ($pending[(int) $t['id']] === 'archive' ? 'Archive suggested' : 'Change suggested') . '</span>' : '');
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
        <h1>Syllabus topics</h1>
        <p class="lead">This is the list every SMART Circle lesson follows. Open a topic to correct it, suggest archiving it, or ask for a lesson. The tutor looks at each suggestion before the list changes.</p>
        <nav class="tabs" aria-label="Form"><?php for ($f = 1; $f <= 4; $f++): ?><a href="/partner/topics?form=<?= $f ?>&amp;subject=<?= e($subject) ?>" <?= $f === $form ? 'aria-current="page"' : '' ?>>Form <?= $f ?></a><?php endfor; ?></nav>
        <nav class="tabs" aria-label="Subject"><?php foreach ($names as $s => $l): ?><a class="tabs__subject tabs__subject--<?= e($s) ?>" href="/partner/topics?form=<?= e($form) ?>&amp;subject=<?= e($s) ?>" <?= $s === $subject ? 'aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>
        <div class="card section-card">
            <?php if ($tree === []): ?><p>No topics for this form and subject yet. Add the first one below.</p><?php endif; ?>
            <ul class="syllabus-list"><?php foreach ($tree as $t): ?>
                <li><?= $row($t) ?><?php if ($t['children'] !== []): ?><ul><?php foreach ($t['children'] as $c): ?><li><?= $row($c) ?></li><?php endforeach; ?></ul><?php endif; ?></li>
            <?php endforeach; ?></ul>
        </div>

        <details class="card section-card" id="add" <?= $errors !== [] ? 'open' : '' ?>><summary><strong>Suggest a missing topic</strong></summary>
            <form method="post" action="/partner/topics" class="form"><?= $csrf->field() ?>
                <input type="hidden" name="form" value="<?= e($form) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>">
                <label class="field"><span class="field__label">Title, as in the syllabus</span><input type="text" name="title" maxlength="200" required value="<?= e($old['title'] ?? '') ?>"><?= $err('title') ?></label>
                <label class="field"><span class="field__label">Part of</span>
                    <select name="parent_id"><option value="">Nothing: it is a main topic</option><?php foreach ($mainTopics as $m): ?><option value="<?= e($m['id']) ?>" <?= (string) ($old['parent_id'] ?? '') === (string) $m['id'] ? 'selected' : '' ?>><?= e($m['label']) ?></option><?php endforeach; ?></select><?= $err('parent_id') ?></label>
                <?= $view->partial('topic_details', ['t' => $old, 'err' => $err]) ?>
                <label class="field"><span class="field__label">Anything the tutor should know <span class="muted">(optional)</span></span><input type="text" name="note" maxlength="1000" value="<?= e($old['note'] ?? '') ?>"></label>
                <div class="form-actions"><button type="submit" class="btn btn--small">Suggest this topic</button></div>
            </form></details>

        <?php if ($suggestions !== []): ?>
            <h2 class="h3">Suggestions from your school</h2>
            <?php $states = ['pending' => ['Waiting for the tutor', 'chip--open'], 'added' => ['Accepted', 'chip--recorded'], 'declined' => ['Not accepted', 'chip--closed']]; ?>
            <ul class="timeline"><?php foreach ($suggestions as $g): [$label, $chip] = $states[$g['status']]; ?>
                <li><strong><?= e(['add' => 'New: ', 'edit' => 'Change: ', 'archive' => 'Archive: '][$g['kind']] . $g['title']) ?></strong> <span class="chip <?= $chip ?>"><?= e($label) ?></span> <span class="muted">by <?= e($g['full_name'] ?? 'a former teacher') ?>, <?= e(date('j M Y', (int) strtotime((string) $g['created_at']))) ?></span>
                    <?php if ($g['kind'] === 'edit'): ?><?= $view->partial('topic_changes', ['changes' => $g['details']]) ?><?php endif; ?>
                    <?php if ($g['decision_note']): ?><br>“<?= e($g['decision_note']) ?>”<?php endif; ?></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    </div>
</section>
