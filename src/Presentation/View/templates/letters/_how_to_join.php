<?php
/**
 * How the reader joins: ask for a setup code (one tap on WhatsApp), then set up the account.
 * @var array<string, mixed> $doc
 * @var array<string, mixed> $data
 * @var string $subjects
 * @var string $siteAddress
 * @var string|null $tutorPhone
 * @var string $joinNote what happens at the first sign-in
 * @var string|null $contactEmail
 */
use SmartCircle\Application\Partners\InvitationLetter;
use SmartCircle\Support\PhoneNumber;

$phone = $tutorPhone ?? (string) ($data['contact_phone'] ?? '');
$wa = $phone === '' ? null : InvitationLetter::whatsappLink($phone, InvitationLetter::askForCode((string) ($data['full_name'] ?? ''), (string) ($data['school'] ?? ''), $subjects, (string) $doc['code']));
?>
<h2>How to join</h2>
<ol>
    <li><strong>Ask for your setup code.</strong>
        <?php if ($wa !== null): ?>On WhatsApp, <strong><?= e(PhoneNumber::display((string) PhoneNumber::normalize($phone))) ?></strong>, or<?php endif; ?>
        by email to <strong><?= e($contactEmail ?? 'smartcircle@zohomail.com') ?></strong>.
        <?php if ($wa !== null): ?><a class="btn btn--small btn--green no-print" href="<?= e($wa) ?>" target="_blank" rel="noopener noreferrer">Ask for my code on WhatsApp</a><?php endif; ?></li>
    <li><strong>Open the website:</strong> <?= e($siteAddress !== '' ? $siteAddress . '/welcome' : 'choose “Set up my account” on the SMART Circle website') ?>. Enter your phone number and the code, and choose a password.</li>
    <li><?= e($joinNote) ?></li>
</ol>
