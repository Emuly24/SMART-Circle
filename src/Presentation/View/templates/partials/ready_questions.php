<?php
/**
 * Questions of a ready-made set, each with its answer and how to mark it, for the tutor.
 * @var list<array<string, mixed>> $questions
 * @var array<string, mixed> $set
 */
use SmartCircle\Application\Assessments\AssessmentService;
use SmartCircle\Application\Assessments\QuestionForm;
use SmartCircle\Presentation\View\NoteMarkup;
?>
<ol>
    <?php foreach ($questions as $q): $clean = QuestionForm::validate($q + ['form' => $set['form'], 'subject' => $set['subject']])['clean']; ?>
        <li><div class="note-prose"><?= NoteMarkup::render($q['prompt']) ?></div><?php if ($q['marks'] > 1): ?><p class="muted">[<?= e($q['marks']) ?> marks]</p><?php endif; ?>
            <?php if ($clean['type'] === 'mcq'): ?><p><?= implode(' · ', array_map([NoteMarkup::class, 'inline'], $clean['data']['options'])) ?></p><?php endif; ?>
            <?php if (in_array($clean['type'], ['short_text', 'drawing'], true)): ?><div class="note-prose ready-answer"><?= NoteMarkup::render('✓ ' . $clean['data']['model_answer']) ?></div><?php else: ?><p class="ready-answer">✓ <?= NoteMarkup::inline(AssessmentService::rightAnswer($clean)) ?></p><?php endif; ?>
            <?php if ($q['explain'] !== ''): ?><div class="muted"><?= NoteMarkup::render($q['explain']) ?></div><?php endif; ?></li>
    <?php endforeach; ?>
</ol>
