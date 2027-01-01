<?php
/**
 * The booklet of some notes in the editor: what it still needs, its details, and the finished booklet.
 * @var array<string, mixed> $note
 * @var array<string, mixed> $details
 * @var list<array{key: string, label: string, why: string, state: string}> $checklist empty: details are switched off
 * @var list<array<string, mixed>> $files
 * @var bool $publishing the tutor pressed "Publish" and some suggestions are open
 * @var bool $pdfOn
 * @var callable $tool
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$base = '/studio/notes/' . (int) $note['id'];
$open = array_filter($checklist, static fn (array $i): bool => in_array($i['state'], ['needed', 'suggested'], true));
$needed = array_filter($open, static fn (array $i): bool => $i['state'] === 'needed');
$marks = ['done' => ['✓', 'Done'], 'needed' => ['!', 'Needed'], 'suggested' => ['○', 'A good idea'], 'skipped' => ['–', 'Skipped']];
$more = $publishing ? ['publish' => '1'] : [];
?>
<div class="card assess-actions booklet-card" id="booklet">
    <h2><?= $publishing ? 'Before you publish' : 'Booklet' ?></h2>
    <p>These notes are also a small booklet with a cover, to print or to download<?= $note['audience'] === 'public' ? ' by everyone' : ' by students who have finished them' ?>.</p>
    <?php if ($checklist !== []): ?>
        <ul class="checklist">
            <?php foreach ($checklist as $i): [$sign, $word] = $marks[$i['state']]; ?>
                <li class="checklist__item checklist__item--<?= e($i['state']) ?>">
                    <span class="checklist__sign" aria-hidden="true"><?= e($sign) ?></span>
                    <div><strong><?= e($i['label']) ?></strong> <span class="muted">(<?= e($word) ?>)</span>
                        <?php if ($i['state'] !== 'done'): ?><p class="note"><?= e($i['why']) ?></p><?php endif; ?></div>
                    <?php if ($i['state'] === 'suggested'): ?><?= $tool($base . '/booklet/skip', 'Skip for now', 'btn btn--small btn--ghost', ['item' => $i['key']] + $more, '', 'Skip for now: ' . $i['label']) ?><?php endif; ?>
                </li>
            <?php endforeach; ?>
            <li class="checklist__item checklist__item--done">
                <span class="checklist__sign" aria-hidden="true">✓</span>
                <div><strong>Who can read it:</strong> <?= $note['audience'] === 'public' ? 'everyone, in the free library.' : 'admitted students only, once their school has taught the topic.' ?> <span class="muted">You can change this above.</span></div>
            </li>
        </ul>
        <details class="booklet-card__details"<?= $needed !== [] || $publishing ? ' open' : '' ?>><summary><strong><?= $open === [] ? 'Change the details' : 'Fill in the details' ?></strong></summary>
            <form method="post" action="<?= e($base) ?>/booklet" class="form"><?= $csrf->field() ?>
                <?php if ($publishing): ?><input type="hidden" name="publish" value="1"><?php endif; ?>
                <label class="field"><span class="field__label">Short description <span class="muted">(one sentence)</span></span>
                    <textarea name="summary" rows="2" maxlength="300"><?= e($note['summary'] ?? '') ?></textarea></label>
                <label class="field"><span class="field__label">Objectives <span class="muted">(one on each line: “When you have worked through this booklet, you can …”)</span></span>
                    <textarea name="objectives" rows="5"><?= e(implode("\n", $details['objectives'])) ?></textarea>
                    <?php if ($details['proposed'] && $details['objectives'] !== []): ?><span class="field__hint">Proposed from your headings. Save to keep them.</span><?php endif; ?></label>
                <label class="field"><span class="field__label">Dedication <span class="muted">(one line, if you like)</span></span>
                    <input type="text" name="dedication" maxlength="200" value="<?= e($details['dedication']) ?>" placeholder="e.g. For every student who asks one more question"></label>
                <label class="field"><span class="field__label">Written by <span class="muted">(empty: <?= e($details['authors']) ?>)</span></span>
                    <input type="text" name="authors" maxlength="200" value="<?= e($details['own_authors']) ?>"></label>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save the details</button></div>
            </form>
        </details>
    <?php endif; ?>
    <div class="decision__buttons">
        <?php if ($publishing): ?><?= $tool($base . '/publish', $needed === [] ? 'Publish now' : 'Try to publish again', 'btn btn--small btn--green') ?><?php endif; ?>
        <a class="btn btn--small btn--ghost" href="<?= e($base) ?>/booklet">See the booklet</a>
        <?php if ($pdfOn): ?><a class="btn btn--small btn--ghost" href="<?= e($base) ?>/booklet.pdf">Download PDF</a><?php endif; ?>
        <?php if ($files !== []): ?><?= $tool($base . '/booklet/again', 'Make the PDF again') ?><?php endif; ?>
    </div>
    <?php foreach ($files as $f): ?><p class="note">PDF for <?= $f['audience'] === 'public' ? 'everyone' : 'students' ?>: <?= e($f['pages']) ?> pages, <?= e(max(1, (int) round($f['bytes'] / 1024))) ?> KB, made on <?= e(date('j F Y, H:i', (int) strtotime((string) $f['created_at']))) ?>. It is made again by itself when the notes change.</p><?php endforeach; ?>
</div>
