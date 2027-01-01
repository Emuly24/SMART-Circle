<?php
/**
 * "Ask about this": filled in by ask.js for the moment or the part of the notes that was chosen.
 * @var string $place lesson | note
 * @var int $placeId
 * @var bool $canvasOn
 * @var bool $canRequest offer to ask for the topic to be explained again (a student, and the page has a topic)
 */
?>
<dialog class="ask-dialog" id="ask-dialog" aria-labelledby="ask-title" data-place="<?= e($place) ?>" data-id="<?= e($placeId) ?>">
    <form method="dialog" class="form" id="ask-form">
        <h2 id="ask-title" class="h3">Ask about this</h2>
        <p class="muted" id="ask-where"></p>
        <blockquote class="asked-about" id="ask-quote" hidden></blockquote>
        <label class="field"><span class="field__label">Your question <span class="muted">(no question is too small)</span></span>
            <textarea id="ask-body" rows="4" maxlength="2000" required placeholder="What is not clear yet?"></textarea></label>
        <div class="draw-box" id="ask-drawing" data-canvas="<?= $canvasOn ? '1' : '0' ?>">
            <button type="button" class="draw-box__thumb" id="ask-drawing-open" hidden aria-label="Change your drawing"><img alt="Your drawing"></button>
            <div class="draw-box__actions">
                <?php if ($canvasOn): ?><button type="button" class="btn btn--small btn--ghost" id="ask-draw">Add a drawing</button><?php endif; ?>
                <label class="btn btn--small btn--ghost file-btn">Photo of my paper<input type="file" class="sr-only" id="ask-photo" accept="image/*"></label>
                <button type="button" class="btn btn--small btn--ghost" id="ask-drawing-remove" hidden>Remove</button>
            </div>
        </div>
        <?php if ($canRequest): ?>
            <label class="choice"><input type="checkbox" id="ask-again"> <span>Please explain this topic again in a new lesson</span></label>
            <label class="field" id="ask-struggle" hidden><span class="field__label">How are you stuck?</span>
                <select id="ask-struggle-type"><?php foreach (\SmartCircle\Application\Topics\RequestService::STRUGGLES as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
        <?php endif; ?>
        <p class="field__error" id="ask-error" role="alert" hidden></p>
        <p class="field__hint">Classmates and the tutor can see it and answer. Without internet it waits on this device and is sent later.</p>
        <div class="form-actions"><button type="submit" class="btn" id="ask-send">Send</button> <button type="button" class="btn btn--ghost" id="ask-cancel">Cancel</button></div>
    </form>
</dialog>
