<?php /** One entry quiz question in the tutor's list. @var array<string, mixed> $q @var bool $tick with a box to approve it */ ?>
<li class="question-row quiz-item" id="q<?= e($q['id']) ?>">
    <div class="question-row__meta">
        <?php if ($tick): ?><label class="quiz-item__tick"><input type="checkbox" name="ids[]" value="<?= e($q['id']) ?>" checked> Approve</label><?php endif; ?>
        <?php if ((int) $q['form'] > 0): ?><?php if ($q['topic_title'] !== null): ?><span class="muted"><?= e($q['topic_title']) ?></span><?php else: ?><span class="tag">No topic: not asked</span><?php endif; ?><?php endif; ?>
        <?php if (!$tick && !$q['is_active']): ?><span class="tag">Switched off</span><?php endif; ?>
        <?php if ((int) $q['used'] > 0): ?><span class="muted">asked <?= e($q['used']) ?> time<?= (int) $q['used'] === 1 ? '' : 's' ?></span><?php endif; ?>
        <a class="quiz-item__edit" href="/studio/quiz/<?= e($q['id']) ?>">Edit<span class="sr-only"> question: <?= e($q['question']) ?></span></a>
    </div>
    <p class="quiz-item__question"><?= nl2br(e($q['question'])) ?></p>
    <ul class="quiz-item__options">
        <?php foreach (['a', 'b', 'c', 'd'] as $l): ?><li<?= $q['correct'] === $l ? ' class="is-answer"' : '' ?>><?= e($q['option_' . $l]) ?><?= $q['correct'] === $l ? ' <strong>✓ right</strong>' : '' ?></li><?php endforeach; ?>
    </ul>
    <?php if ((string) $q['explanation'] !== ''): ?><p class="muted"><?= e($q['explanation']) ?></p><?php endif; ?>
</li>
