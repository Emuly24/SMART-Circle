<?php
/**
 * One ready-made set as the tutor checks it: text, pictures, and every question with its answer.
 * @var array<string, mixed> $set
 * @var array<string, string> $names
 * @var bool $mayAdd
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
use SmartCircle\Application\Assessments\AssessmentService;
use SmartCircle\Application\Assessments\QuestionForm;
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
                    <ol>
                        <?php foreach ($p['questions'] as $q): $clean = QuestionForm::validate($q + ['form' => $set['form'], 'subject' => $set['subject']])['clean']; ?>
                            <li><div class="note-prose"><?= NoteMarkup::render($q['prompt']) ?></div>
                                <?php if ($clean['type'] === 'mcq'): ?><p><?= implode(' · ', array_map([NoteMarkup::class, 'inline'], $clean['data']['options'])) ?></p><?php endif; ?>
                                <p class="ready-answer">✓ <?= NoteMarkup::inline(AssessmentService::rightAnswer($clean)) ?></p>
                                <?php if ($q['explain'] !== ''): ?><div class="muted"><?= NoteMarkup::render($q['explain']) ?></div><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</section>
