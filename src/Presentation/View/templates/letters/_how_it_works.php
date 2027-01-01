<?php
/**
 * For teachers and volunteers: how students join, what they receive, and what we stand for.
 * @var string $verifyUrl
 */
use SmartCircle\Application\Partners\InvitationLetter;
use SmartCircle\Support\Identity;
?>
<h2>How SMART Circle works for students</h2>
<ul>
    <li><strong>Joining.</strong> A student applies on the website, takes a short entry quiz, and the tutor reads every application. It is free.</li>
    <li><strong>Students who are admitted</strong> get <?= e(InvitationLetter::ADMITTED) ?>.</li>
    <li><strong>Students who are not admitted</strong> still get <?= e(InvitationLetter::NOT_ADMITTED) ?>.</li>
</ul>
<h2>What we stand for</h2>
<p><strong>Our vision:</strong> <?= e(Identity::VISION) ?></p>
<ul>
    <?php foreach (['understand', 'apply', 'honesty', 'service'] as $k): [$value, $meaning] = Identity::VALUES[$k]; ?><li><strong><?= e($value) ?>.</strong> <?= e($meaning) ?></li><?php endforeach; ?>
</ul>
