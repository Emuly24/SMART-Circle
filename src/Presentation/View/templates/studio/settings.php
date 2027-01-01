<?php
/**
 * @var array<string, string> $errors
 * @var array<string, string> $old
 */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
?>
<section class="section section--tight">
    <div class="container narrow-wide">
        <p class="crumbs"><a href="/dashboard">Dashboard</a></p>
        <h1>Settings</h1>
        <form method="post" action="/studio/settings" class="form card">
            <?= $csrf->field() ?>
            <label class="field"><span class="field__label">Your WhatsApp number</span>
                <input type="tel" name="tutor_whatsapp" value="<?= e($old['tutor_whatsapp'] ?? '') ?>" autocomplete="tel"><?= $err('tutor_whatsapp') ?>
                <span class="field__hint">Partner teachers use it to send you resources and syllabus documents on WhatsApp.</span></label>
            <label class="field"><span class="field__label">WhatsApp community invite link</span>
                <input type="url" name="whatsapp_community" value="<?= e($old['whatsapp_community'] ?? '') ?>" placeholder="https://chat.whatsapp.com/..."><?= $err('whatsapp_community') ?>
                <span class="field__hint">Leave empty until the community exists. Once added, students, teachers, alumni and the team see a “Join” card.</span></label>
            <label class="field" id="share"><span class="field__label">Share link address (Cloudflare Worker)</span>
                <input type="url" name="share_url" value="<?= e($old['share_url'] ?? '') ?>" placeholder="https://smart-circle.yourname.workers.dev"><?= $err('share_url') ?>
                <span class="field__hint">With it, every share button sends links through the Worker, so WhatsApp, Facebook, X, Telegram and LinkedIn show the SMART Circle card and title. Leave empty until the Worker’s address opens your home page.</span></label>
            <?php if (!empty($old['share_url'])): $testUrl = rtrim($old['share_url'], '/') . '/about'; ?>
                <p class="share-test">Check it:
                    <a href="<?= e($testUrl) ?>" target="_blank" rel="noopener">open the share link</a> (it should show the About page) ·
                    <a href="https://developers.facebook.com/tools/debug/?q=<?= e(rawurlencode($testUrl)) ?>" target="_blank" rel="noopener">Facebook preview test</a> ·
                    <a href="https://www.opengraph.xyz/url/<?= e(rawurlencode($testUrl)) ?>" target="_blank" rel="noopener">preview checker</a></p>
            <?php endif; ?>
            <label class="field"><span class="field__label">Quotation on the philosophy page</span>
                <textarea name="philosophy_quote" rows="8" maxlength="3000"><?= e($old['philosophy_quote'] ?? '') ?></textarea><?= $err('philosophy_quote') ?>
                <span class="field__hint">A passage by Najwa Zebian (Mind Platter), copied word for word from the book, without quotation marks. Put * around words to underline them, *like this*. It is shown with the author and book named. Leave empty to show none.</span></label>
            <label class="field"><span class="field__label">A word to all students</span>
                <input type="text" name="student_nudge" maxlength="240" value="<?= e($old['student_nudge'] ?? '') ?>" placeholder="MANEB starts soon: one topic a day is enough."><?= $err('student_nudge') ?>
                <span class="field__hint">Shown at the top of every student’s dashboard. Kind and short works best.</span></label>
            <label class="field"><span class="field__label">Show it until <span class="muted">(optional)</span></span>
                <input type="date" name="student_nudge_until" value="<?= e($old['student_nudge_until'] ?? '') ?>"></label>
            <label class="field"><span class="field__label">More links in the Explore window</span>
                <textarea name="explore_links" rows="4" maxlength="5000" placeholder="/library | /english/writing | Write about it | Turn your notes into a short speech."><?= e($old['explore_links'] ?? '') ?></textarea><?= $err('explore_links') ?>
                <span class="field__hint">One on each line: the page it is shown on | the page it leads to | title | one line about it. Use pages that everyone can open.</span></label>
            <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div>
        </form>
        <a class="card section-card community-card" href="/studio/templates"><span><strong>Message templates</strong><br><span class="muted">Change the wording of guardian messages, decision emails and the nudge to quiet students.</span></span></a>
        <a class="card section-card community-card" href="/studio/mail"><span><strong>Email</strong><br><span class="muted">See emails waiting and sent, send them now, or send yourself a test.</span></span></a>
        <?php $assets = $siteAssets(); ?>
        <div class="card section-card" id="signature">
            <h2 class="h3">Your signature</h2>
            <p>Printed on every letter and certificate (admission letters, pledge certificates, term reports, partner invitations) with a “Digitally signed” seal. Sign below with your finger or pencil, or upload a photo of your signature on white paper: either way it is smoothed and shown in SMART Circle blue.</p>
            <?php if ($assets['signature'] !== null): ?><img class="settings-signature" src="/site/signature?v=<?= e($assets['signature']) ?>" alt="Your signature"><?php endif; ?>
            <form method="post" action="/studio/settings/signature/upload" enctype="multipart/form-data" class="form js-signature-form"><?= $csrf->field() ?>
                <input type="hidden" name="signature_data" class="js-signature-data">
                <div class="signature-pad js-signature-pad" hidden>
                    <p class="field__label">Sign with your finger, pencil or mouse</p>
                    <canvas class="signature-pad__canvas js-signature-canvas" width="600" height="220" aria-label="Signature drawing area"></canvas>
                    <p><button type="button" class="btn btn--small btn--ghost js-signature-undo">Undo</button> <button type="button" class="btn btn--small btn--ghost js-signature-clear">Clear</button></p>
                    <p class="muted">Or upload a photo instead:</p>
                </div>
                <label class="field"><span class="field__label"><?= $assets['signature'] === null ? 'Photo of your signature' : 'Replace it with a photo' ?></span><input type="file" name="picture" accept="image/png,image/jpeg,image/webp"></label>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save signature</button></div></form>
            <?php if ($assets['signature'] !== null): ?><form method="post" action="/studio/settings/signature/remove" class="inline-form js-confirm" data-confirm="Remove your signature from letters?"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--ghost">Remove</button></form><?php endif; ?>
        </div>
        <div class="card section-card" id="photo">
            <h2 class="h3">Your photo</h2>
            <p>Shown with your story on the About page.</p>
            <?php if ($assets['photo'] !== null): ?><img class="story__photo story__photo--img" src="/site/photo?v=<?= e($assets['photo']) ?>" alt="Your photo" width="140" height="140"><?php endif; ?>
            <form method="post" action="/studio/settings/photo/upload" enctype="multipart/form-data" class="form js-photo-form"><?= $csrf->field() ?>
                <label class="field"><span class="field__label"><?= $assets['photo'] === null ? 'Upload your photo' : 'Replace it' ?></span><input type="file" name="picture" accept="image/png,image/jpeg,image/webp" required></label>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save photo</button></div></form>
            <?php if ($assets['photo'] !== null): ?><form method="post" action="/studio/settings/photo/remove" class="inline-form js-confirm" data-confirm="Remove your photo from the About page?"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--ghost">Remove</button></form><?php endif; ?>
        </div>
        <div class="card section-card">
            <h2 class="h3">Back up the database</h2>
            <p>Download a full copy of the database to keep safe (free hosting can lose data). It contains students’ personal details: store it privately, for example in your own Google Drive, never in a shared folder.</p>
            <form method="post" action="/studio/backup" class="inline-form"><?= $csrf->field() ?><button type="submit" class="btn btn--small">Download a backup</button></form>
        </div>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
<script src="<?= e($asset('js/photo.js')) ?>" defer></script>
<script src="<?= e($asset('js/signature.js')) ?>" defer></script>
