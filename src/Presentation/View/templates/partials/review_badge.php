<?php
/**
 * "Checked by a qualified teacher", with the teacher's signature.
 * @var array<string, mixed>|null $approval
 * @var string|null $sigBase where signatures of this kind are served (default: notes)
 */
if ($approval === null) {
    return;
}
?>
<aside class="review-badge">
    <p class="review-badge__title">✓ Checked by a qualified teacher</p>
    <p><strong><?= e($approval['reviewer_name']) ?></strong><?= $approval['school_name'] ? ', ' . e($approval['school_name']) : '' ?>
        <span class="muted">· <?= e(date('j F Y', (int) strtotime((string) $approval['created_at']))) ?></span></p>
    <?php if ($approval['signature_path'] !== null): ?>
        <div class="letter__signed">
            <img class="signature-img" src="<?= e(($sigBase ?? '/reviews/') . $approval['id']) ?>/signature" alt="Signature of <?= e($approval['reviewer_name']) ?>">
            <?= $view->partial('digital_seal', ['name' => (string) $approval['reviewer_name'], 'role' => 'Teacher', 'date' => date('j F Y', (int) strtotime((string) $approval['created_at'])), 'code' => null]) ?>
        </div>
    <?php endif; ?>
</aside>
