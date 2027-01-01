<?php
/**
 * @var array<string, mixed> $user
 * @var string|null $error
 * @var string|null $emailError
 * @var string|null $titleError
 * @var string|null $bioError
 */
$roles = ['tutor' => 'Admin', 'team' => 'SMART Circle Team', 'student' => 'Student', 'partner' => 'Partner teacher', 'head_teacher' => 'Head teacher', 'alumni' => 'Alumni'];
?>
<section class="section section--tight">
    <div class="container narrow">
        <h1>My profile</h1>
        <div class="card profile-card">
            <?= $view->partial('avatar', ['id' => (int) $user['id'], 'name' => (string) $user['full_name'], 'at' => $user['avatar_at'] ?? null, 'size' => 'lg']) ?>
            <div>
                <h2 class="h3"><?= e($user['full_name']) ?></h2>
                <p class="muted"><?= e($roles[$user['role']] ?? $user['role']) ?> · <?= e(\SmartCircle\Support\PhoneNumber::display((string) $user['phone'])) ?></p>
            </div>
        </div>
        <form method="post" action="/profile/photo" enctype="multipart/form-data" class="form card js-photo-form">
            <?= $csrf->field() ?>
            <h2 class="h3"><?= empty($user['avatar_at']) ? 'Add a profile picture' : 'Change your picture' ?></h2>
            <label class="field"><span class="field__label">Photo <span class="muted">(JPG, PNG or WebP)</span></span>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                <?php if ($error !== null): ?><span class="field__error"><?= e($error) ?></span><?php endif; ?>
                <span class="field__hint">It is made square and small to save data. Choose a clear photo of your face; no group photos, please.</span></label>
            <div class="form-actions"><button type="submit" class="btn btn--small">Save photo</button></div>
        </form>
        <?php if (!empty($user['avatar_at'])): ?>
            <form method="post" action="/profile/photo/remove" class="inline-form"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--ghost">Remove my picture</button></form>
        <?php endif; ?>
        <?php if ($user['role'] === 'tutor'): $storyPhoto = isset($siteAssets) ? $siteAssets()['photo'] : null; ?>
            <div class="card section-card" id="story-photo">
                <h2 class="h3">Photo for “Our story”</h2>
                <p>Shown with our story on the About page and on your Team page card when you have no profile picture.</p>
                <?php if ($storyPhoto !== null): ?><img class="story__photo story__photo--img" src="/site/photo?v=<?= e($storyPhoto) ?>" alt="The photo on the About page" width="140" height="140"><?php endif; ?>
                <form method="post" action="/studio/settings/photo/upload" enctype="multipart/form-data" class="form js-photo-form"><?= $csrf->field() ?>
                    <input type="hidden" name="back" value="profile">
                    <label class="field"><span class="field__label"><?= $storyPhoto === null ? 'Choose a photo' : 'Change the photo' ?></span><input type="file" name="picture" accept="image/png,image/jpeg,image/webp" required></label>
                    <div class="form-actions"><button type="submit" class="btn btn--small">Save the story photo</button></div>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($user['role'] !== 'student'): ?>
            <form method="post" action="/profile/title" class="form card" id="title">
                <?= $csrf->field() ?>
                <h2 class="h3">How should we address you?</h2>
                <label class="field field--short"><span class="field__label">Title</span>
                    <select name="title">
                        <option value="">No title (use my name)</option>
                        <?php foreach (\SmartCircle\Support\NameTags::TITLES as $t): ?><option value="<?= e($t) ?>" <?= ($user['honorific'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                    </select>
                    <?php if (!empty($titleError)): ?><span class="field__error"><?= e($titleError) ?></span><?php endif; ?>
                    <span class="field__hint">Messages and emails can then greet you as, for example, “<?= e(\SmartCircle\Support\NameTags::values(['full_name' => (string) $user['full_name'], 'title' => $user['honorific'] ?? 'Mr'])['title_surname']) ?>”.</span></label>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div>
            </form>
        <?php endif; ?>
        <?php if (in_array($user['role'], ['tutor', 'team'], true)): ?>
            <form method="post" action="/profile/bio" class="form card" id="bio">
                <?= $csrf->field() ?>
                <h2 class="h3">On the Team page</h2>
                <label class="field"><span class="field__label">A short introduction <span class="muted">(who you are, what you teach and why; up to 600 characters)</span></span>
                    <textarea name="bio" rows="4" maxlength="600"><?= e($user['bio'] ?? '') ?></textarea>
                    <?php if (!empty($bioError)): ?><span class="field__error"><?= e($bioError) ?></span><?php endif; ?></label>
                <label class="choice choice--block"><input type="checkbox" name="on_team_page" value="1" <?= (int) ($user['on_team_page'] ?? 1) === 1 ? 'checked' : '' ?>> Show me on the public <a href="/team">Team page</a> (with my profile picture)</label>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div>
            </form>
        <?php endif; ?>
        <?php if (!empty($greetingLanguages)): ?>
            <form method="post" action="/profile/greeting" class="form card" id="greeting"><?= $csrf->field() ?>
                <label class="field"><span class="field__label">Greetings on my dashboard</span>
                    <select name="language"><?php foreach ($greetingLanguages as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === ($greetingLanguage ?? 'mixed') ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div></form>
        <?php endif; ?>
        <form method="post" action="/profile/email" class="form card" id="email">
            <?= $csrf->field() ?>
            <h2 class="h3">Email</h2>
            <label class="field"><span class="field__label">Email address <span class="muted">(optional)</span></span>
                <input type="email" name="email" value="<?= e($user['email'] ?? '') ?>" autocomplete="email" maxlength="190">
                <?php if (!empty($emailError)): ?><span class="field__error"><?= e($emailError) ?></span><?php endif; ?></label>
            <label class="choice choice--block"><input type="checkbox" name="email_notifications" value="1" <?= (int) ($user['email_notifications'] ?? 1) === 1 ? 'checked' : '' ?>> Also send my notifications to this email</label>
            <div class="form-actions"><button type="submit" class="btn btn--small">Save</button></div>
        </form>
        <?php if (($pushKey ?? '') !== ''): ?>
            <div class="card" id="push" data-key="<?= e($pushKey) ?>">
                <h2 class="h3">Messages on this device</h2>
                <p class="muted">Hear about a new lesson, an answer or a mark also when the site is closed. Only the title is shown, because phones are shared. Logging out switches it off.</p>
                <p role="status"></p>
                <div class="form-actions"><button type="button" class="btn btn--small" hidden>Switch on for this device</button></div>
            </div>
        <?php endif; ?>
        <?php if (!empty($devices)): ?>
            <div class="card" id="devices">
                <h2 class="h3">Devices with the app</h2>
                <ul class="plain-list">
                    <?php foreach ($devices as $d): ?>
                        <li><form method="post" action="/profile/devices/<?= e($d['id']) ?>/sign-out" class="inline-form"><?= $csrf->field() ?>
                            <strong><?= e($d['name']) ?></strong> <span class="muted">last used <?= e(date('j M Y, H:i', (int) strtotime((string) $d['last_seen_at']))) ?></span>
                            <button type="submit" class="btn btn--small btn--ghost">Sign out</button></form></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
<script src="<?= e($asset('js/photo.js')) ?>" defer></script>
<?php if (($pushKey ?? '') !== ''): ?><script type="module" src="<?= e($asset('js/push.js')) ?>"></script><?php endif; ?>
