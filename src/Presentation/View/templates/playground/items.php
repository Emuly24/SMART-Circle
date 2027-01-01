<?php /** @var array<string, mixed> $page @var bool $drills */ ?>
<div data-title="<?= e($page['topic']['title']) ?>">
<?= $view->partial('practice_parts', ['parts' => $page['parts'], 'topic' => $page['topic'], 'drills' => $drills, 'canvasOn' => $canvasOn, 'show' => 'questions']) ?>
<?= $view->partial('practice_parts', ['parts' => $page['parts'], 'topic' => $page['topic'], 'drills' => $drills, 'canvasOn' => $canvasOn, 'show' => 'words']) ?>
</div>
