<?php
/**
 * Students' questions about lessons and notes, answered here.
 * @var list<array<string, mixed>> $questions
 * @var bool $all
 * @var array<int, array{error: string, body: string}> $failed
 * @var array<string, string> $names
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
        <h1>Students’ questions</h1>
        <p class="lead">What students asked under lessons and notes, with the exact words or moment they mean.</p>
        <p class="tabs-line"><a class="btn btn--small <?= $all ? 'btn--ghost' : '' ?>" href="/studio/asked"<?= $all ? '' : ' aria-current="page"' ?>>Waiting for an answer</a>
            <a class="btn btn--small <?= $all ? '' : 'btn--ghost' ?>" href="/studio/asked?all=1"<?= $all ? ' aria-current="page"' : '' ?>>All questions</a></p>
        <p><a href="/studio/corrections">Something may be wrong</a>: what students think is not right in a lesson or in notes.</p>
        <?php if ($questions === []): ?><div class="card"><?= $figure('lead', 'cheer', 'glad') ?><p><?= $all ? 'No questions yet.' : 'Every question has an answer. 🎉' ?></p></div><?php endif; ?>
        <?php foreach ($questions as $q): $id = (int) $q['id']; $f = $failed[$id] ?? null; ?>
            <article class="card question-card" id="question-<?= e($id) ?>">
                <?= $view->partial('question_card', ['q' => $q, 'names' => $names]) ?>
                <form method="post" action="/studio/asked/<?= e($id) ?>" class="form"><?= $csrf->field() ?>
                    <label class="field"><span class="field__label"><?= $q['answered'] ? 'Add to the answer' : 'Your answer' ?></span>
                        <textarea name="body" rows="3" maxlength="2000" required><?= e($f['body'] ?? '') ?></textarea>
                        <?php if ($f !== null): ?><span class="field__error"><?= e($f['error']) ?></span><?php endif; ?></label>
                    <div class="form-actions"><button type="submit" class="btn btn--small">Answer</button></div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<script type="module" src="<?= e($asset('js/drawings.js')) ?>"></script>
