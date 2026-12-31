<?php
/**
 * Spam protection for a form that works without a login. Put it just above the button.
 * @var string $form a FormGuard form name
 * @var string|null $keep the stamp that came with a form being shown again
 * @var \Closure(string, string): array{stamp: string, site_key: string} $guardFields
 * @var callable $asset
 */
use SmartCircle\Application\Security\FormGuard;

$g = $guardFields($form, $keep ?? '');
?>
<!-- Leave empty: helps stop automated spam -->
<div class="hp" aria-hidden="true"><label>Website <input type="text" name="<?= e(FormGuard::TRAP) ?>" tabindex="-1" autocomplete="off"></label></div>
<input type="hidden" name="<?= e(FormGuard::STAMP) ?>" value="<?= e($g['stamp']) ?>">
<?php if ($g['site_key'] !== ''): ?>
    <div class="cf-turnstile" data-sitekey="<?= e($g['site_key']) ?>" data-theme="auto" data-size="flexible"></div>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
