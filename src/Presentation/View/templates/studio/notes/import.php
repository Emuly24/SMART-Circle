<?php
/**
 * "Send me your notes": a document becomes draft notes.
 * @var array<string, mixed> $note
 * @var array<string, string> $errors
 * @var array<string, string> $names
 * @var array<string, string> $kinds
 * @var list<array{id: int, form: int, subject: string, label: string}> $topicOptions
 * @var string $pasted
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
?>
<section class="section section--tight">
    <div class="container narrow">
        <p class="crumbs"><a href="/studio/notes">Notes &amp; slides</a></p>
        <h1>Send me your notes</h1>
        <p class="lead">Already have notes in Word or Google Docs? Send the document. It becomes a draft in the SMART Circle style, split into sections, and you look through it before anyone else sees it.</p>
        <form method="post" action="/studio/notes/import" enctype="multipart/form-data" class="form card question-form"><?= $csrf->field() ?>
            <label class="field"><span class="field__label">Document <span class="muted">(.docx, or a text file, up to 9 MB)</span></span>
                <input type="file" name="document" accept=".docx,.txt,.md">
                <?php if (isset($errors['document'])): ?><span class="field__error"><?= e($errors['document']) ?></span><?php endif; ?></label>
            <label class="field"><span class="field__label">Or paste your notes <span class="muted">(pictures come only with a document)</span></span>
                <textarea name="pasted" rows="6" class="note-editor"><?= e($pasted) ?></textarea></label>
            <?= $view->partial('note_details', ['note' => $note, 'errors' => $errors, 'names' => $names, 'kinds' => $kinds, 'topicOptions' => $topicOptions]) ?>
            <div class="form-actions"><button type="submit" class="btn">Make the draft</button></div>
        </form>
        <details class="card section-card"><summary><strong>What happens to my document?</strong></summary>
            <ul>
                <li>Headings, bold, italics, lists, tables, links, pictures and simple equations are kept. Colours and fonts change to the brand’s.</li>
                <li>Each main heading starts a new section, so it fits one page on the lesson board.</li>
                <li>A line such as “Figure 1: …” under a picture becomes its caption.</li>
                <li>The document itself is not kept. A PDF cannot be used: send the document it was made from.</li>
            </ul>
        </details>
    </div>
</section>
<script src="<?= e($asset('js/topic-select.js')) ?>" defer></script>
