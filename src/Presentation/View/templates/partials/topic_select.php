<?php
/**
 * A topic list for a form that has "form" and "subject" fields. The server sends only the topics of the chosen
 * form and subject; topic-select.js fetches the matching list when either changes. (Without JavaScript the
 * server refuses a topic from another form or subject and shows the right list.)
 * @var list<array{id: int, form: int, subject: string, label: string}> $topicOptions already matching
 * @var int $selected
 * @var string $empty the choice for "none"
 * @var string|null $field name of the field (topic_id)
 * @var bool|null $mainOnly only main topics (for choosing a parent)
 */
?>
<select name="<?= e($field ?? 'topic_id') ?>" data-topics="/topic-options<?= !empty($mainOnly) ? '?main=1' : '' ?>">
    <option value="0"><?= e($empty) ?></option>
    <?php foreach ($topicOptions as $o): ?><option value="<?= e($o['id']) ?>" <?= $selected === $o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option><?php endforeach; ?>
</select>
<span class="field__hint" data-topics-note role="status"></span>
