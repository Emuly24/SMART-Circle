<?php
/**
 * "Add another question", always in reach under a list of questions.
 * @var string $to the query for the new question: form, subject, assessment, section
 */
?>
<div class="form-actions form-actions--sticky add-bar">
    <a class="btn btn--small" href="/studio/questions/new?<?= e($to) ?>">＋ Add another question</a>
    <a class="btn btn--small btn--ghost" href="/studio/questions/section?<?= e($to) ?>">Add many at once</a>
</div>
