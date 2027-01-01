<?php
/** A sent piece on paper, with the teacher's notes beside the parts. @var array<string, mixed> $p */
use SmartCircle\Presentation\View\PieceText;
?>
<div class="sheet">
    <?php foreach ($p['guide']['parts'] as $k => $part): if (($p['parts'][$k] ?? '') === '') { continue; } ?>
        <?= PieceText::html((string) $p['parts'][$k], $k) ?>
        <?php if (!empty($p['part_notes'][$k])): ?><p class="sheet__note"><strong>Your teacher:</strong> <?= nl2br(e($p['part_notes'][$k])) ?></p><?php endif; ?>
    <?php endforeach; ?>
</div>
