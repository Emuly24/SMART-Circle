<?php
/** @var array<string, mixed> $g */
use SmartCircle\Presentation\View\PieceText;

$plain = static fn (string $t): string => str_replace(['{SUBJECT}', '{subject}', '{site}', '{whatsapp}'], ['(THE SUBJECT)', '(the subject)', '(the address of the site)', '(the tutor’s WhatsApp link)'], $t);
?>
<section class="section section--tight">
    <div class="container reader">
        <?= $view->partial('writing_head', ['g' => $g, 'tab' => 'learn']) ?>
        <p class="lead"><?= e($g['intro']) ?></p>
        <p><a class="btn btn--green" href="/english/writing/<?= e($g['kind']) ?>/write">Write one now</a></p>

        <h2>Its parts, in order</h2>
        <ol class="writing-parts">
            <?php foreach ($g['parts'] as $p): ?>
                <li><strong><?= e($p['label']) ?></strong><p><?= e($p['help']) ?></p></li>
            <?php endforeach; ?>
        </ol>
        <p class="note">Write <?= e($g['min']) ?> to <?= e($g['max']) ?> words<?= in_array('address', array_keys($g['parts']), true) ? ', without the addresses and the close' : '' ?>.</p>

        <h2 id="example">An example that explains itself</h2>
        <p><strong>The task:</strong> <?= e($g['model']['task']) ?></p>
        <p><button type="button" class="btn btn--small btn--ghost js-why" aria-pressed="true" hidden>Hide the reasons</button></p>
        <div class="sheet sheet--model" id="model">
            <?php foreach ($g['model']['parts'] as $key => $m): ?>
                <section class="sheet__step">
                    <?= PieceText::html($plain($m['text']), $key) ?>
                    <p class="sheet__why"><span><?= e($g['parts'][$key]['label']) ?></span> <?= e($m['why']) ?></p>
                </section>
            <?php endforeach; ?>
        </div>

        <div class="writing-two">
            <div><h2>How it should sound</h2><ul><?php foreach ($g['tone'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul></div>
            <div><h2>What often goes wrong</h2><ul><?php foreach ($g['mistakes'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul></div>
        </div>

        <h2>Now you</h2>
        <ul class="writing-prompts">
            <?php foreach ($g['prompts'] as $i => $p): ?>
                <li><a href="/english/writing/<?= e($g['kind']) ?>/write#task=<?= e($i) ?>"><?= e($p) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <p><button type="button" class="btn btn--small btn--ghost offline-save js-offline-save" hidden data-offline-title="<?= e($g['name']) ?>: how to write one"><span class="js-offline-label">Save for offline</span></button></p>
    </div>
</section>
<script type="module" src="<?= e($asset('js/writing/list.js')) ?>"></script>
<script src="<?= e($asset('js/offline.js')) ?>" defer></script>
