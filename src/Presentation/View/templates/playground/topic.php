<?php
/**
 * One topic: learn by doing, its words, its practicals and the playground. Everything is in the page, so that
 * "Save for offline" keeps all of it.
 * @var array<string, mixed> $page
 * @var array<string, string> $names
 * @var bool $drills
 * @var bool $canSave
 * @var bool $teacher
 */
$topic = $page['topic'];
$has = ['items' => false, 'words' => false, 'practicals' => false];
foreach ($page['parts'] as $p) {
    $has['items'] = $has['items'] || $p['items'] !== [];
    $has['words'] = $has['words'] || $p['words'] !== [] || $p['orders'] !== [];
    $has['practicals'] = $has['practicals'] || $p['practicals'] !== [];
}
$with = ['topic' => $topic, 'parts' => $page['parts'], 'drills' => $drills, 'canvasOn' => $canvasOn];
$js = array_map(static fn (string $f): string => "/assets/js/$f.js", ['play-ui', 'outbox', 'english/store', 'english/questions', 'practice/item', 'practice/mark', 'practice/markup', 'practice/drills', 'practice/play', 'sketchpad']);
?>
<section class="section section--tight">
    <div class="container reader practice-page" data-practice="<?= e($topic['id']) ?>" data-can-save="<?= $canSave ? '1' : '0' ?>">
        <p class="crumbs"><a href="/playground">Playground</a> / <a href="/playground?subject=<?= e($topic['subject']) ?>"><?= e($names[$topic['subject']]) ?></a></p>
        <div class="title-row"><h1><?= e($topic['title']) ?></h1><?php if ($teacher): ?><div class="title-row__actions"><a class="btn btn--small btn--ghost" href="/studio/playground/<?= e($topic['id']) ?>">Edit</a></div><?php endif; ?></div>
        <p class="lead">Form <?= e($topic['form']) ?> <?= e($names[$topic['subject']]) ?>. Try, take a hint when you need one, and compare. Nobody sees what you answer here.</p>
        <nav class="tabs" aria-label="On this page">
            <?php foreach (['learn' => ['Learn by doing', $has['items']], 'words' => ['Words and order', $has['words']], 'practical' => ['Practical', $has['practicals']], 'play' => ['Playground', $has['items'] || $has['words']]] as $id => [$label, $on]): if (!$on) { continue; } ?>
                <a class="tabs__subject--<?= e($topic['subject']) ?>" href="#<?= e($id) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <p><button type="button" class="btn btn--small btn--ghost offline-save js-offline-save" hidden data-offline-title="Practise: <?= e($topic['title']) ?>" data-offline-extra="<?= e(implode(' ', $js)) ?>"><span class="js-offline-label">Save for offline</span></button></p>

        <?php if ($has['items']): ?><section id="learn" class="practice-block"><h2>Learn by doing</h2><?= $view->partial('practice_parts', $with + ['show' => 'questions']) ?></section><?php endif; ?>
        <?php if ($has['words']): ?><section id="words" class="practice-block"><h2>Words and order</h2><?= $view->partial('practice_parts', $with + ['show' => 'words']) ?></section><?php endif; ?>
        <?php if ($has['practicals']): ?>
            <section id="practical" class="practice-block"><h2>Practical</h2>
                <p class="note">Do practicals with your teacher, or with an adult who knows what you are doing.</p>
                <?php foreach ($page['parts'] as $i => $p): foreach ($p['practicals'] as $n => $x): ?><?= $view->partial('practice_practical', ['p' => $x, 'ref' => $topic['id'] . ':' . substr(sha1((string) $x['title']), 0, 8)]) ?><?php endforeach; endforeach; ?>
            </section>
        <?php endif; ?>
        <?php if ($has['items'] || $has['words']): ?>
            <section id="play" class="practice-block"><h2>Playground</h2>
                <div class="playground js-play"><p class="card js-start">The playground needs JavaScript, which is switched off in this browser. You can still try the questions above and open the answers.</p></div>
            </section>
        <?php endif; ?>
        <p class="note">Words of this topic that you cannot place? <a href="/topics/<?= e($topic['id']) ?>">Open the topic</a> for its lessons and notes, or <a href="/playground?subject=<?= e($topic['subject']) ?>">practise another one</a>.</p>
    </div>
    <?= $view->partial('practice_offer', []) ?>
</section>
<script type="module" src="<?= e($asset('js/practice/topic.js')) ?>"></script>
<script src="<?= e($asset('js/offline.js')) ?>" defer></script>
