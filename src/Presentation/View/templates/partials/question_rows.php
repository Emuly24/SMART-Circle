<?php
/** Questions of the bank, as links to edit them. @var list<array<string, mixed>> $questions */
use SmartCircle\Application\Assessments\Marker;
?>
<ol class="question-list">
    <?php foreach ($questions as $item): ?>
        <li class="question-row">
            <a href="/studio/questions/<?= e($item['id']) ?>">
                <span class="question-row__meta">
                    <span class="chip"><?= e(Marker::TYPES[$item['type']] ?? $item['type']) ?></span>
                    <span class="chip"><?= e($item['marks']) ?> mark<?= (int) $item['marks'] === 1 ? '' : 's' ?></span>
                    <?php if ($item['is_application']): ?><span class="chip chip--lesson">Real life</span><?php endif; ?>
                    <?php if ($item['topic_title']): ?><span class="muted"><?= e($item['topic_title']) ?></span><?php else: ?><span class="tag">No topic</span><?php endif; ?>
                    <?php if ((int) $item['used'] > 0): ?><span class="muted">· in <?= e($item['used']) ?></span><?php endif; ?>
                </span>
                <span class="question-row__prompt"><?= e(mb_strimwidth((string) $item['prompt'], 0, 160, '…')) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ol>
