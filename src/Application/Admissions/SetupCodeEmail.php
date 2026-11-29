<?php

declare(strict_types=1);

namespace SmartCircle\Application\Admissions;

use SmartCircle\Support\PhoneNumber;

/**
 * The email that carries a new student's one-time setup code, to the student or to their guardian. Pure.
 * The code works once, for 14 days; the tutor can make a new one at any time (older codes stop working).
 */
final class SetupCodeEmail
{
    /**
     * @param array<string, mixed> $app the application (full_name, phone, guardian_name ...)
     * @return array{subject: string, text: string}
     */
    public static function build(array $app, string $code, string $siteUrl, bool $toGuardian): array
    {
        $first = explode(' ', trim((string) $app['full_name']))[0];
        $site = rtrim($siteUrl, '/');
        $phone = PhoneNumber::display((string) $app['phone']);
        $pretty = implode(' ', str_split($code, 4));
        $steps = "1. Open {$site}/welcome (or choose \"Set up my account\" on the website).\n"
            . "2. Enter the phone number {$phone} and this setup code: {$pretty}\n"
            . "3. Choose a password, then read and accept the agreement.";

        if ($toGuardian) {
            $guardian = trim((string) ($app['guardian_name'] ?? ''));
            return [
                'subject' => "Setup code for {$first}'s SMART Circle account",
                'text' => 'Dear ' . ($guardian !== '' ? $guardian : 'parent or guardian') . ",\n\n"
                    . "{$app['full_name']} has been offered a free place in SMART Circle. Please help {$first} set up the account:\n\n"
                    . $steps . "\n\n"
                    . "The code works once, for 14 days. Please give it only to {$first}. If it stops working, reply to this email and the tutor will send a new one.",
            ];
        }

        return [
            'subject' => 'Your SMART Circle setup code',
            'text' => "Hello {$first},\n\nCongratulations on your place in SMART Circle! Set up your account like this:\n\n"
                . $steps . "\n\n"
                . "The code works once, for 14 days. Keep it to yourself. If it stops working, reply to this email and the tutor will send a new one.",
        ];
    }
}
