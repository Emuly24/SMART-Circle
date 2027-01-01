<?php
/**
 * A practical: what to do, and the student's own table and conclusion, kept on the device.
 * @var array<string, mixed> $p
 * @var string $ref a name for what the student writes
 */
use SmartCircle\Presentation\View\NoteMarkup;

?>
<article class="ppractical card" data-practical="<?= e($ref) ?>">
    <h3><?= e($p['title']) ?></h3>
    <div class="note-prose">
        <?php foreach (['aim' => 'Aim', 'safety' => 'Safety', 'apparatus' => 'What you need', 'method' => 'Method'] as $k => $label): if (($p[$k] ?? '') === '') { continue; } ?>
            <div class="ppractical__<?= e($k) ?>"><h4><?= e($label) ?></h4><?= NoteMarkup::render($p[$k]) ?></div>
        <?php endforeach; ?>
    </div>
    <?php if ($p['observations'] !== []): ?>
        <h4>Your observations</h4>
        <div class="table-wrap"><table class="table ppractical__table">
            <thead><tr><?php foreach ($p['observations'] as $h): ?><th scope="col"><?= NoteMarkup::inline($h) ?></th><?php endforeach; ?></tr></thead>
            <tbody><?php for ($r = 0; $r < 5; $r++): ?><tr><?php foreach ($p['observations'] as $h): ?><td><input type="text" maxlength="80" aria-label="<?= e($h) ?>, row <?= $r + 1 ?>" autocomplete="off"></td><?php endforeach; ?></tr><?php endfor; ?></tbody>
        </table></div>
    <?php endif; ?>
    <label class="field"><span class="field__label">Your conclusion</span>
        <textarea rows="4" maxlength="3000"></textarea></label>
    <?php if (($p['conclusion'] ?? '') !== ''): ?><details class="pitem__more"><summary>How to write the conclusion</summary><div class="note-prose"><?= NoteMarkup::render($p['conclusion']) ?></div></details><?php endif; ?>
    <p class="note"><span class="js-kept" role="status">What you write stays on this device.</span> <button type="button" class="btn btn--small btn--ghost js-print-practical" hidden>Print</button></p>
</article>
