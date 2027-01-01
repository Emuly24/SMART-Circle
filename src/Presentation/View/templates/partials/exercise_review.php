<?php
/**
 * A marked exercise inside notes: for each question what the student wrote, the answer and why.
 * @var array<string, mixed> $result from ExamService::result
 * @var bool $open
 */
use SmartCircle\Application\Assessments\AssessmentService;
use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Presentation\View\Icons;
use SmartCircle\Presentation\View\NoteMarkup;
?>
<details class="exercise-review"<?= $open ? ' open' : '' ?>>
    <summary>Your answers, and why</summary>
    <ol>
        <?php foreach ($result['questions'] as $q):
            $row = $result['answers'][(int) $q['id']] ?? [];
            $status = Feedback::status((float) ($row['manual_score'] ?? $row['auto_score'] ?? 0), (float) $q['max_marks']);
            $mine = (string) ($row['answer'] ?? '');
            $right = AssessmentService::rightAnswer($q); ?>
            <li>
                <div class="note-prose"><?= NoteMarkup::render((string) $q['prompt']) ?></div>
                <p><span class="fb fb--<?= e($status) ?>"><?= Icons::feedback($status) ?> <?= e(Feedback::STATUSES[$status][1]) ?></span>
                    <?php if ($mine !== ''): ?>You answered: <?= NoteMarkup::inline($q['type'] === 'mcq' ? (string) ($q['data']['options'][(int) $mine] ?? '') : $mine) ?><?php endif; ?></p>
                <?php if ($status !== 'got_it' && $right !== ''): ?><p><strong>The answer:</strong> <?= NoteMarkup::inline($right) ?></p><?php endif; ?>
                <?php if (!empty($q['data']['explain'])): ?><div class="fb-note fb-note--why"><?= NoteMarkup::render((string) $q['data']['explain']) ?></div><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</details>
