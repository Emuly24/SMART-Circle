<?php
/** The formatting guide on its own page (it can stay open beside the editor). */
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/notes">Notes &amp; slides</a></p>
        <h1>Formatting guide</h1>
        <p class="lead">Type what is on the left and it looks like what is on the right, in notes, slides, handouts and on the board.</p>
        <div class="card"><?= $view->partial('formatting_guide') ?></div>
    </div>
</section>
<script src="<?= e($asset('js/notes-insert.js')) ?>" defer></script>
