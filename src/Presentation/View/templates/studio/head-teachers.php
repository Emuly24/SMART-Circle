<?php
/**
 * @var list<array<string, mixed>> $heads
 * @var array<string, mixed>|null $shown the person whose new code is shown now, with code
 * @var list<array<string, mixed>> $schools
 * @var list<string> $districts
 * @var string $site
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 */
$err = static fn (string $f): string => isset($errors[$f]) ? '<span class="field__error">' . e($errors[$f]) . '</span>' : '';
?>
<section class="section section--tight">
    <div class="container">
        <p class="crumbs"><a href="/studio/partners">School partners</a></p>
        <h1>Head teachers</h1>
        <p class="lead">A head teacher sees their whole school as numbers, and what SMART Circle needs from the staff. They cannot change anything and never see a student’s name or work.</p>
        <?php if ($shown !== null && isset($shown['phone'])): $c = (string) $shown['code']; ?>
            <div class="card setup-code"><h2 class="h3">Setup code for <?= e($shown['full_name']) ?></h2>
                <p class="reference"><?= e(substr($c, 0, 4) . ' ' . substr($c, 4)) ?></p>
                <p>They open the website, choose <strong>Set up my account</strong>, and enter their phone number (<?= e($shown['phone']) ?>) and this code. It works once, for 30 days. It is shown only now; you can always make a new one.</p>
                <p><a class="btn btn--small btn--green" target="_blank" rel="noopener" href="https://wa.me/<?= e(ltrim((string) $shown['phone'], '+')) ?>?text=<?= e(rawurlencode('Good day. SMART Circle has an account for you as head teacher of ' . $shown['school_name'] . ', to see how our students are doing. Open ' . $site . '/welcome, and enter your phone number and this code: ' . $c . '. It works for 30 days.')) ?>">Send it on WhatsApp</a></p></div>
        <?php endif; ?>
        <?php if ($heads === []): ?><div class="card"><p>No head teachers yet.</p></div><?php else: ?>
            <div class="table-wrap"><table class="table table--all"><thead><tr><th>Name</th><th>School</th><th>Account</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
                <?php foreach ($heads as $h): $on = $h['status'] === 'active'; ?><tr><td><?= e($h['full_name']) ?><br><span class="muted"><?= e($h['phone']) ?></span></td><td><a href="/studio/schools/<?= e($h['school_id']) ?>"><?= e($h['school_name']) ?></a></td>
                    <td><?= !$on ? 'Disabled' : ($h['last_login_at'] ? 'Last login ' . e(date('j M Y', (int) strtotime((string) $h['last_login_at']))) : 'Not set up yet') ?></td>
                    <td><form method="post" action="/studio/head-teachers/<?= e($h['id']) ?>/code" class="inline-form"><?= $csrf->field() ?><button type="submit" class="btn btn--small btn--ghost">New setup code</button></form>
                        <form method="post" action="/studio/head-teachers/<?= e($h['id']) ?>/status" class="inline-form js-confirm" data-confirm="<?= $on ? 'Disable this account? They will not be able to log in.' : 'Enable this account again?' ?>"><?= $csrf->field() ?><input type="hidden" name="status" value="<?= $on ? 'disabled' : 'active' ?>"><button type="submit" class="btn btn--small btn--ghost"><?= $on ? 'Disable' : 'Enable' ?></button></form></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>

        <form method="post" action="/studio/head-teachers" class="form card partner-invite" id="invite"><?= $csrf->field() ?>
            <h2 class="h3">Add a head teacher</h2>
            <div class="field-row">
                <label class="field"><span class="field__label">Full name</span><input type="text" name="full_name" value="<?= e($old['full_name'] ?? '') ?>" maxlength="150" required><?= $err('full_name') ?></label>
                <label class="field"><span class="field__label">Phone</span><input type="tel" name="phone" value="<?= e($old['phone'] ?? '') ?>" inputmode="tel" required><?= $err('phone') ?></label></div>
            <div class="field-row">
                <label class="field"><span class="field__label">School</span><input type="text" name="school_name" value="<?= e($old['school_name'] ?? '') ?>" list="school-list" maxlength="150" required><?= $err('school_name') ?></label>
                <label class="field"><span class="field__label">District</span><select name="district" required><option value="">Choose…</option><?php foreach ($districts as $d): ?><option <?= ($old['district'] ?? '') === $d ? 'selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?></select><?= $err('district') ?></label></div>
            <datalist id="school-list"><?php foreach ($schools as $s): ?><option value="<?= e($s['name']) ?>"><?= e($s['district']) ?></option><?php endforeach; ?></datalist>
            <label class="field"><span class="field__label">Email <span class="muted">(optional)</span></span><input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="190"><?= $err('email') ?></label>
            <div class="form-actions"><button type="submit" class="btn">Create the account</button></div></form>
    </div>
</section>
<script src="<?= e($asset('js/confirm.js')) ?>" defer></script>
