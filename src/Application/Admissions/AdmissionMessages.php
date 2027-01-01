<?php

declare(strict_types=1);

namespace SmartCircle\Application\Admissions;

use SmartCircle\Support\PhoneNumber;

/**
 * How an applicant hears from us, in one place for the website, letters, emails and apps. Pure.
 *
 * With an email address (and email switched on): the letter and the account setup code arrive by email.
 * Without one: both arrive on WhatsApp. Guardians have their own messages (GuardianMessages).
 */
final class AdmissionMessages
{
    public const EMAIL = 'email';
    public const WHATSAPP = 'whatsapp';

    /** @param array<string, mixed> $app @param bool $emailOn whether the site can send email at all */
    public static function channel(array $app, bool $emailOn = true): string
    {
        return $emailOn && filter_var(trim((string) ($app['email'] ?? '')), FILTER_VALIDATE_EMAIL) !== false ? self::EMAIL : self::WHATSAPP;
    }

    /** After applying: what happens next, whatever the decision is. @param array<string, mixed> $app */
    public static function afterApplying(array $app, bool $emailOn): string
    {
        return self::channel($app, $emailOn) === self::EMAIL
            ? 'The account setup code and the admission or rejection letter will arrive by email at ' . self::maskEmail((string) $app['email']) . '. Please also look in the spam folder.'
            : 'The account setup code and the admission or rejection letter will arrive on WhatsApp, on ' . PhoneNumber::display((string) $app['phone']) . '.';
    }

    /**
     * The "Check my application" page.
     * @param array<string, mixed> $app
     * @return array{label: string, message: string}
     */
    public static function status(array $app, bool $emailOn): array
    {
        $email = self::channel($app, $emailOn) === self::EMAIL;
        $where = $email ? 'by email at ' . self::maskEmail((string) $app['email']) : 'on WhatsApp, on ' . PhoneNumber::display((string) $app['phone']);
        [$label, $message] = match ((string) $app['status']) {
            'shortlisted' => ['Shortlisted', 'Good news: you are on the shortlist. The tutor will decide soon. ' . self::afterApplying($app, $emailOn)],
            'admitted' => ['Admitted', 'Congratulations! You have a place in SMART Circle. Your letter and your account setup code arrive ' . $where . '. With the code, open "Set up my account".'],
            'waitlisted' => ['Waiting list', 'There is no place for you right now, so you are on the waiting list. Your letter arrives ' . $where . ', and we will write to you there if a place opens.'],
            'declined' => ['Not admitted this time', 'Thank you for applying. Your letter arrives ' . $where . '. You can still use the free lesson handouts in the library, and apply again next intake.'],
            'withdrawn' => ['Withdrawn', 'This application was withdrawn.'],
            default => ['Received', 'The tutor has not reviewed your application yet. ' . self::afterApplying($app, $emailOn)],
        };

        return ['label' => $label, 'message' => $message];
    }

    /** The first step in an admission letter. Letters issued before the channel was recorded keep a neutral wording. */
    public static function codeStep(?string $channel): string
    {
        return match ($channel) {
            self::EMAIL => 'Find your account setup code in the separate email we sent you (look in the spam folder too).',
            self::WHATSAPP => 'Wait for your account setup code: the tutor sends it to you on WhatsApp.',
            default => 'Get your account setup code from the tutor.',
        };
    }

    /**
     * The WhatsApp message the tutor sends with one tap, for an applicant without email (or as an extra).
     * @param array<string, mixed> $app
     */
    public static function whatsapp(array $app, ?string $letterUrl, ?string $setupCode, string $siteUrl): string
    {
        $first = explode(' ', trim((string) $app['full_name']))[0];
        $site = rtrim($siteUrl, '/');
        $letter = $letterUrl !== null ? ' Your letter: ' . $letterUrl : '';

        return match ((string) $app['status']) {
            'admitted' => "Hello $first, congratulations on your admission to SMART Circle!" . $letter
                . ($setupCode !== null ? ' To set up your account, open ' . $site . '/welcome and enter your phone number and this code: ' . implode(' ', str_split($setupCode, 4)) . '. The code works once, for 14 days. Keep it to yourself.' : ''),
            'waitlisted' => "Hello $first, thank you for applying to SMART Circle. There is no place for you right now, so you are on the waiting list. We will write to you if a place opens." . $letter
                . ' Meanwhile, the free library is open to everyone: ' . $site . '/library',
            'declined' => "Hello $first, thank you for applying to SMART Circle. This time we could not offer you a place. Please do not be discouraged: you may apply again in the next intake." . $letter
                . ' The free library is open to everyone: ' . $site . '/library',
            default => "Hello $first, this is the SMART Circle tutor about your application (" . $app['reference'] . ').',
        };
    }

    /** "ch***@gmail.com": enough to spot a typing mistake, without showing the address to others. */
    public static function maskEmail(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false) {
            return $email;
        }

        return mb_substr($email, 0, min(2, max(1, $at - 1))) . '***' . substr($email, $at);
    }
}
