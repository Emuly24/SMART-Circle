<?php /** The way to the "remove a member" page. @var int $id @var string $name */ ?>
<div class="card section-card member-removal">
    <h2 class="h3">Remove from SMART Circle</h2>
    <p class="muted">Closes the account and hides the name everywhere. You see exactly what happens before you confirm, and you can undo it.</p>
    <a class="btn btn--small btn--ghost" href="/studio/members/<?= e($id) ?>/remove">Remove <?= e($name) ?>…</a>
</div>
