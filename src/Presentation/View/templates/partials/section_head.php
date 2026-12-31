<?php
/**
 * The heading of a section of questions, before its first question.
 * @var array<string, mixed> $section
 */
use SmartCircle\Application\Assessments\QuestionSectionService;
use SmartCircle\Presentation\View\NoteMarkup;
?>
<div class="paper-section">
    <h2 class="h3 paper-section__title"><?= NoteMarkup::inline(QuestionSectionService::label($section)) ?></h2>
    <?php if (($section['instructions'] ?? '') !== '' && $section['instructions'] !== null): ?><div class="note-prose paper-section__text"><?= NoteMarkup::render((string) $section['instructions']) ?></div><?php endif; ?>
</div>
