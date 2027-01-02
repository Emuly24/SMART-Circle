<?php
/**
 * One ready-made set as the tutor checks it: text, pictures, and every question with its answer.
 * @var array<string, mixed> $set
 * @var array<string, string> $names
 * @var bool $mayAdd
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Presentation\View\NoteMarkup;
?>
<section class="section section--tight">
    <div class="container reader">
        <p class="crumbs"><a href="/studio/notes/ready">Ready-made notes</a></p>
        <p><span class="badge badge--<?= e($set['subject']) ?>"><?= e($names[$set['subject']]) ?></span> <span class="muted">Form <?= e($set['form']) ?> · <?= e($set['topic']) ?></span></p>
        <h1><?= e($set['title']) ?></h1>
        <p class="lead"><?= e($set['summary']) ?></p>
        <?php if ($set['note_id'] !== null): ?>
            <p><a class="btn btn--small" href="/studio/notes/<?= e($set['note_id']) ?>">Added: open your notes</a></p>
            <?php if ($set['newer'] && $mayAdd): ?>
                <form method="post" action="/studio/notes/ready/renew"><?= $csrf->field() ?><input type="hidden" name="key" value="<?= e($set['key']) ?>"><p>This is a newer version than the one you added. Your old text is kept as a draft.</p><button type="submit" class="btn btn--green">Change to the new version</button></form>
            <?php endif; ?>
        <?php elseif ($mayAdd): ?>
            <form method="post" action="/studio/notes/ready"><?= $csrf->field() ?><input type="hidden" name="key" value="<?= e($set['key']) ?>"><button type="submit" class="btn btn--green">Add and open to everyone</button></form>
        <?php endif; ?>
        <?php foreach ($set['parts'] as $p): ?>
            <?php if ($p['type'] === 'text'): ?>
                <div class="note-prose"><?= NoteMarkup::render($p['body']) ?></div>
            <?php elseif ($p['type'] === 'picture'): ?>
                <?= $view->partial('note_figure', ['b' => $p, 'src' => '/studio/notes/ready/pictures/' . $p['name'], 'id' => null]) ?>
            <?php else: ?>
                <div class="card checkpoint checkpoint--active">
                    <p class="checkpoint__title"><?= $p['final'] ? '🏁 End exercise' : '✏️ Exercise' ?> <span class="muted">(only for admitted students)</span></p>
                    <?= $view->partial('ready_questions', ['questions' => $p['questions'], 'set' => $set]) ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($set['work'] !== []): ?>
            <h2 id="work">For marks</h2>
            <p>These are not part of the notes, and students do not see them here. Make a draft, change what you like, set the dates and publish it. It opens only to students whose school has taught the topic. You can make one again for another class.</p>
        <?php endif; ?>
        <?php foreach ($set['work'] as $key => $w): ?>
            <div class="card">
                <h3><?= e($w['name']) ?> <span class="muted"><?= e(count($w['questions'])) ?> questions, <?= e(array_sum(array_column($w['questions'], 'marks'))) ?> marks</span></h3>
                <?php if ($w['instructions'] !== ''): ?><div class="note-prose"><?= NoteMarkup::render($w['instructions']) ?></div><?php endif; ?>
                <?php if ($mayAdd): ?>
                    <form method="post" action="/studio/notes/ready/<?= e($set['key']) ?>/draft"><?= $csrf->field() ?><input type="hidden" name="work" value="<?= e($key) ?>"><button type="submit" class="btn btn--small">Make a draft of it</button></form>
                <?php endif; ?>
                <details><summary>Questions, answers and how to mark them</summary>
                    <?= $view->partial('ready_questions', ['questions' => $w['questions'], 'set' => $set]) ?>
                </details>
            </div>
        <?php endforeach; ?>
    </div>
</section>
