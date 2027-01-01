<?php
/**
 * @var array<string, mixed> $g
 * @var bool $student
 * @var string|null $whatsapp wa.me address of the tutor, for members only
 * @var string $site
 * @var array<string, string> $subjects
 */
use SmartCircle\Presentation\View\PieceText;

$data = ['kind' => $g['kind'], 'name' => $g['name'], 'min' => $g['min'], 'max' => $g['max'], 'register' => $g['register'], 'checks' => $g['checks'], 'parts' => array_values($g['parts']), 'prompts' => $g['prompts'],
    'student' => $student, 'whatsapp' => $whatsapp, 'site' => $site, 'ready' => $g['ready'] ? array_map(static fn (array $m): string => $m['text'], $g['model']['parts']) : null];
?>
<section class="section section--tight">
    <div class="container" id="writer" data-guide="<?= e((string) json_encode($data, JSON_UNESCAPED_UNICODE)) ?>">
        <?= $view->partial('writing_head', ['g' => $g, 'tab' => 'write']) ?>
        <noscript><p class="alert alert--info">Writing here needs JavaScript, which is switched off in this browser. You can still use the <a href="/english/writing/<?= e($g['kind']) ?>">guide and the example</a>, and write on paper.</p></noscript>
        <div class="writer">
            <form class="writer__form js-form" hidden>
                <label class="field"><span class="field__label">The task</span>
                    <select class="js-task"><option value="">My own idea</option><?php foreach ($g['prompts'] as $i => $p): ?><option value="<?= e($i) ?>"><?= e($p) ?></option><?php endforeach; ?></select></label>
                <p class="writer__task js-task-text" hidden></p>
                <?php if ($g['fill'] === 'subject'): ?>
                    <div class="writer__ready">
                        <label class="field"><span class="field__label">The subject you ask them to help with <span class="muted">(you can change it at any time)</span></span>
                            <select class="js-subject"><?php foreach ($subjects as $n): ?><option><?= e($n) ?></option><?php endforeach; ?></select></label>
                        <button type="button" class="btn js-ready">Start with the ready letter</button>
                    </div>
                <?php endif; ?>
                <?php foreach ($g['parts'] as $key => $p): $m = $g['model']['parts'][$key]; ?>
                    <div class="writer__part" data-part="<?= e($key) ?>">
                        <label class="writer__label" for="part-<?= e($key) ?>"><?= e($p['label']) ?></label>
                        <p class="note" id="help-<?= e($key) ?>"><?= e($p['help']) ?></p>
                        <div class="writer__starts" role="group" aria-label="Ways to begin: <?= e($p['label']) ?>"><?php foreach ($p['starts'] as $s): ?><button type="button" class="writer__start js-start"><?= e($s) ?></button><?php endforeach; ?></div>
                        <textarea id="part-<?= e($key) ?>" aria-describedby="help-<?= e($key) ?>" rows="<?= $p['long'] ? 9 : ($p['body'] ? 4 : 2) ?>" spellcheck="true" lang="en-GB" autocapitalize="sentences"></textarea>
                        <?php if (!$g['ready']): ?><details class="writer__model"><summary>How the example does it</summary><div class="sheet sheet--small"><?= PieceText::html($m['text'], $key) ?></div><p class="note"><?= e($m['why']) ?></p></details><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </form>
            <aside class="writer__side js-side" hidden>
                <p class="writer__saved js-saved" role="status"></p>
                <p class="writer__count"><strong class="js-count">0</strong> <span class="muted">of <?= e($g['min']) ?> to <?= e($g['max']) ?> words</span></p>
                <progress class="play-bar js-bar" max="<?= e($g['min']) ?>" value="0" aria-label="Words written"></progress>
                <details class="writer__checks" open><summary>Checklist <span class="muted js-checked"></span></summary><ul class="js-checks"></ul>
                    <p class="note">It finds only small things. A reader says whether the piece is good: read it aloud to somebody.</p></details>
                <details><summary>How it should sound</summary><ul><?php foreach ($g['tone'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul></details>
                <div class="writer__actions">
                    <?php if ($student): ?><button type="button" class="btn btn--green js-send">Send to my teacher</button><?php endif; ?>
                    <button type="button" class="btn btn--ghost js-look">See it on paper</button>
                    <button type="button" class="btn btn--small btn--ghost js-new">New draft</button>
                    <button type="button" class="btn btn--small btn--ghost js-delete">Delete this draft</button>
                </div>
                <p class="writer__told js-told" role="status"></p>
            </aside>
        </div>
        <dialog class="writer-paper js-paper" aria-label="Your <?= e(mb_strtolower($g['name'])) ?> on paper">
            <div class="writer-paper__bar">
                <button type="button" class="btn btn--small js-print">Print or save as PDF</button>
                <button type="button" class="btn btn--small btn--ghost js-copy">Copy the words</button>
                <a class="btn btn--small btn--ghost js-whatsapp" href="#" target="_blank" rel="noopener">Send by WhatsApp</a>
                <button type="button" class="btn btn--small btn--ghost js-close">Close</button>
            </div>
            <div class="sheet js-sheet"></div>
        </dialog>
        <p><button type="button" class="btn btn--small btn--ghost offline-save js-offline-save" hidden data-offline-title="Write: <?= e($g['name']) ?>" data-offline-extra="/assets/js/writing/store.js /assets/js/writing/checks.js /assets/js/outbox.js"><span class="js-offline-label">Save for offline</span></button></p>
    </div>
</section>
<script type="module" src="<?= e($asset('js/writing/write.js')) ?>"></script>
<script src="<?= e($asset('js/offline.js')) ?>" defer></script>
