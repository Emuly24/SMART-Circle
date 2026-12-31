<?php
/**
 * The lesson player: the board, the timeline and the controls. Used by students, partner reviewers and the studio's Replay tab.
 * player-ui.js brings it to life.
 * @var string $overlay HTML shown on the board while the lesson loads ('' for none)
 * @var array{id: int, name: string, full_name: string, at: ?string}|null $speaker
 * @var bool $canAsk
 * @var string $extra more controls (HTML)
 */
?>
<div class="bp" id="player">
    <div class="bp__stage" id="player-stage">
        <canvas id="replay" class="bp__canvas" data-gl="<?= $inkGl ? 'on' : 'off' ?>" aria-label="Lesson board" tabindex="-1"></canvas>
        <div class="bp__pick" id="pick" hidden></div>
        <?php if (!empty($canAsk)): ?><button type="button" class="btn btn--small bp__ask-here" id="ask-here" hidden>Ask about this</button><?php endif; ?>
        <button type="button" class="bp__big" id="play-big" hidden aria-label="Play"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button>
        <button type="button" class="btn btn--small bp__resume" id="resume" hidden></button>
        <?php if (!empty($speaker)): ?>
            <button type="button" class="bp__speaker" id="speaker" hidden title="Drag to move it" aria-label="<?= e($speaker['name']) ?> is speaking. Drag, or press to move it to another corner"><?= $view->partial('avatar', ['id' => $speaker['id'], 'name' => $speaker['full_name'], 'at' => $speaker['at'], 'size' => 'md']) ?></button>
        <?php endif; ?>
        <p class="bp__captions" id="captions" hidden></p>
        <p class="bp__tip" id="player-tip" role="status" aria-live="polite"></p>
        <?= $overlay ?>
    </div>
    <div class="bp__controls" id="player-controls">
        <div class="bp__track" id="track">
            <svg class="bp__marks" id="track-marks" viewBox="0 0 1000 12" preserveAspectRatio="none" aria-hidden="true"></svg>
            <input type="range" id="seek" min="0" max="1000" value="0" step="1" disabled aria-label="Position in the lesson">
            <output class="bp__peek" id="track-peek" hidden></output>
        </div>
        <div class="bp__bar">
            <button type="button" class="bp__btn" id="back-10" disabled title="Back 10 seconds (←)" aria-label="Back 10 seconds">−10</button>
            <button type="button" class="bp__play" id="play" disabled title="Play or pause (space)" aria-label="Play">▶</button>
            <button type="button" class="bp__btn" id="on-10" disabled title="Forward 10 seconds (→)" aria-label="Forward 10 seconds">+10</button>
            <span class="bp__time" id="play-time">0:00 / 0:00</span>
            <span class="bp__chapter" id="chapter-now"></span>
            <span class="bp__right">
                <?php if (!empty($canAsk)): ?><button type="button" class="bp__btn bp__btn--ask" id="ask-now" disabled title="Ask about this moment (A)">Ask</button><?php endif; ?>
                <button type="button" class="bp__btn" id="captions-toggle" hidden aria-pressed="false" title="Captions (C)">CC</button>
                <label class="bp__speed"><span class="sr-only">Speed</span><select id="speed" title="Speed (&lt; and &gt;)"><?php foreach (['0.75', '1', '1.25', '1.5', '2'] as $rate): ?><option value="<?= $rate ?>"<?= $rate === '1' ? ' selected' : '' ?>><?= $rate ?>×</option><?php endforeach; ?></select></label>
                <button type="button" class="bp__btn" id="player-full" title="Full screen (F)" aria-label="Full screen">⛶</button>
                <?= $extra ?? '' ?>
            </span>
        </div>
    </div>
    <details class="bp__chapters" id="chapters" hidden><summary>Chapters <span id="chapters-count"></span></summary><ol id="chapters-list"></ol></details>
</div>
