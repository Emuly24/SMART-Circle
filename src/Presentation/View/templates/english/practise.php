<?php
/**
 * @var string $slug
 * @var array<string, mixed> $topic
 * @var array<string, mixed> $index
 * @var bool $canSave
 */
$data = ['slug' => $slug, 'name' => $topic['name'], 'many' => $topic['many'], 'asks' => $topic['asks'], 'group' => $topic['group'], 'groups' => $index['groups'], 'sets' => $index['sets'], 'canSave' => $canSave];
?>
<section class="section section--tight">
    <div class="container reader">
        <?= $view->partial('english_head', ['slug' => $slug, 'topic' => $topic, 'tab' => 'practise']) ?>
        <div id="playground" class="playground" data-topic="<?= e((string) json_encode($data, JSON_UNESCAPED_UNICODE)) ?>">
            <p class="card js-start">The playground asks only about what you have read. It needs JavaScript, which is switched off in this browser. You can still <a href="/english/<?= e($slug) ?>">read the <?= e($topic['many']) ?></a>, cover the meaning and test yourself.</p>
        </div>
        <p><button type="button" class="btn btn--small btn--ghost offline-save js-offline-save" hidden data-offline-title="Practise: <?= e($topic['name']) ?>" data-offline-extra="/assets/js/play-ui.js /assets/js/english/store.js /assets/js/english/questions.js /assets/js/outbox.js"><span class="js-offline-label">Save for offline</span></button></p>
    </div>
</section>
<script type="module" src="<?= e($asset('js/english/playground.js')) ?>"></script>
<script src="<?= e($asset('js/offline.js')) ?>" defer></script>
