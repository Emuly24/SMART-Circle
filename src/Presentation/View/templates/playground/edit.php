<?php
/**
 * @var array<string, mixed> $topic
 * @var array{body: string, page: ?array<string, mixed>, draft: bool, others: list<string>} $e
 * @var array{parts: list<array<string, mixed>>, errors: list<string>} $read
 * @var bool $preview
 * @var array<string, string> $names
 * @var array<string, string> $drillList
 * @var bool $drills
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
$page = $e['page'];
$live = $page !== null && $page['live'] !== null;
$parts = array_map(static fn (array $p): array => $p + ['waits' => false], $read['parts']);
$button = static fn (string $do, string $label): string => '<button type="submit" name="do" value="' . e($do) . '" class="btn btn--small btn--ghost">' . e($label) . '</button>';
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/studio/playground?form=<?= e($topic['form']) ?>&amp;subject=<?= e($topic['subject']) ?>">Practice library: Form <?= e($topic['form']) ?> <?= e($names[$topic['subject']]) ?></a></p>
        <h1><?= e($topic['title']) ?></h1>
        <p>
            <?php if ($live): ?><span class="chip chip--lesson">Published</span> <?= (int) $page['is_public'] === 1 ? '<span class="chip chip--planned">Public</span>' : '' ?> <?= $page['live'] !== $page['body'] ? '<span class="chip">Changes not published</span>' : '' ?>
            <?php else: ?><span class="chip">Not published</span><?php endif; ?>
            <?php if ($page !== null): ?><span class="muted">Last changed <?= e(date('j M Y', (int) strtotime((string) $page['updated_at']))) ?><?= $page['who'] !== null ? ' by ' . e($page['who']) : '' ?></span><?php endif; ?>
        </p>
        <?php if ($e['draft']): ?><div class="alert alert--info">This draft was written for you. Read it, change what you like, and publish it. Students see nothing until then.</div><?php endif; ?>
        <?php if ($read['errors'] !== []): ?><div class="alert alert--error" id="wrong" role="alert"><p>These need a change before you can publish:</p><ul><?php foreach ($read['errors'] as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="/studio/playground/<?= e($topic['id']) ?>" class="form question-form"><?= $csrf->field() ?>
            <label class="field"><span class="field__label">Practice</span>
                <textarea name="body" rows="24" maxlength="<?= \SmartCircle\Application\Playground\PracticeText::MAX ?>" class="note-editor" spellcheck="true"><?= e($e['body']) ?></textarea></label>
            <details class="batch-help"<?= $e['body'] === '' ? ' open' : '' ?>><summary>How to type it</summary>
                <ul>
                    <li><code>Q:</code> and <code>A:</code> work as in the question bank: choices <code>a) b) c)</code>, a number with its unit, a gap <code>___</code>, or a written answer. <code>[3]</code> gives 3 marks.</li>
                    <li>Under a question you can add <code>Simple:</code> (the idea in easy words), up to three <code>Hint:</code> lines, <code>Steps:</code>, <code>Mistake:</code> and <code>Level: 1</code> to <code>3</code>.</li>
                    <li><code>Sample:</code> a worked answer, one line for each step. Put a remark after <code>//</code>: <code>F = ma // start with the formula</code></li>
                    <li><code>Paper: grid</code>, <code>lines</code> or <code>blank</code>: the answer is a drawing (a graph, a ray diagram, a cell to label).</li>
                    <li>A number counts as right when it is within 1% of yours. <code>Within: 5%</code> allows more, <code>Within: 0</code> asks for exactly this number.</li>
                    <li><code>Words: a theme</code>, then lines such as <code>mass = how much matter there is</code>. <code>Order: a title</code>, then the steps in the right order.</li>
                    <li><code>Practical: a title</code>, then <code>Aim:</code> <code>Safety:</code> <code>Apparatus:</code> <code>Method:</code> <code>Observations: time | volume</code> <code>Conclusion:</code></li>
                    <li><code>## A heading</code> starts a part. Under it, <code>Note: 12</code> or <code>Lesson: 3</code> keeps the part out of the playground until the student has finished those notes or that lesson.</li>
                    <?php if ($drillList !== [] && $drills): ?><li><code>Drill:</code> gives “Try one like it”, with new numbers each time:
                        <dl class="drill-list"><?php foreach ($drillList as $key => $what): ?><div><dt><code><?= e($key) ?></code></dt><dd><?= e($what) ?></dd></div><?php endforeach; ?></dl></li><?php endif; ?>
                </ul></details>
            <?php if ($e['others'] !== []): ?><details class="batch-help"><summary>Use a draft written for another name of this topic</summary><ul><?php foreach ($e['others'] as $o): ?><li><a href="/studio/playground/<?= e($topic['id']) ?>?draft=<?= e(rawurlencode($o)) ?>"><?= e($o) ?></a></li><?php endforeach; ?></ul><p class="note">This puts the draft in the editor. Nothing changes until you save.</p></details><?php endif; ?>
            <div class="form-actions form-actions--sticky">
                <button type="submit" name="do" value="preview" class="btn btn--ghost">👁 Preview</button>
                <button type="submit" name="do" value="save" class="btn btn--ghost">Save draft</button>
                <button type="submit" name="do" value="publish" class="btn btn--green"><?= $live ? 'Publish changes' : 'Publish' ?></button>
            </div>
        </form>
        <?php if ($page !== null): ?>
            <form method="post" action="/studio/playground/<?= e($topic['id']) ?>" class="inline-form<?= $live ? '' : ' js-confirm' ?>"<?= $live ? '' : ' data-confirm="Delete this text? You cannot get it back."' ?>><?= $csrf->field() ?>
                <?php if ($live): ?><?= (int) $page['is_public'] === 1 ? $button('private', 'Stop showing it to everyone') : $button('public', 'Open it to everyone, without an account') ?> <?= $button('unpublish', 'Unpublish') ?>
                <?php else: ?><?= $button('delete', 'Delete this text') ?><?php endif; ?>
            </form>
        <?php endif; ?>
        <?php if ($parts !== []): ?>
            <h2 id="preview"><?= $preview ? 'Preview' : 'How students see it' ?></h2>
            <div class="practice-page">
                <?= $view->partial('practice_parts', ['parts' => $parts, 'topic' => $topic, 'drills' => $drills, 'canvasOn' => $canvasOn, 'show' => 'questions']) ?>
                <?= $view->partial('practice_parts', ['parts' => $parts, 'topic' => $topic, 'drills' => $drills, 'canvasOn' => $canvasOn, 'show' => 'words']) ?>
                <?php foreach ($parts as $p): foreach ($p['practicals'] as $x): ?><?= $view->partial('practice_practical', ['p' => $x, 'ref' => 'preview']) ?><?php endforeach; endforeach; ?>
            </div>
            <script type="module" src="<?= e($asset('js/practice/topic.js')) ?>"></script>
        <?php endif; ?>
    </div>
</section>
