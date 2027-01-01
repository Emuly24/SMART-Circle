<?php
/**
 * The admin's "Remove" control beside a message.
 * @var string $type a ModerationService::TYPES key
 * @var int $id
 * @var \SmartCircle\Presentation\Http\Csrf $csrf
 */
?>
<details class="remove-message"><summary>Remove</summary>
    <form method="post" action="/studio/moderation/remove" class="form"><?= $csrf->field() ?>
        <input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= e($id) ?>">
        <label class="field"><span class="field__label">Why? <span class="muted">(only you see this)</span></span><input type="text" name="reason" maxlength="500" required></label>
        <button type="submit" class="btn btn--small btn--danger">Remove this message</button>
    </form>
</details>
