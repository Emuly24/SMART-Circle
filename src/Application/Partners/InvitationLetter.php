<?php

declare(strict_types=1);

namespace SmartCircle\Application\Partners;

use SmartCircle\Support\PhoneNumber;

/** What every letter to a teacher or volunteer says about joining, in one place. Pure. */
final class InvitationLetter
{
    /** What a student gets, said the same way in every letter. */
    public const ADMITTED = 'recorded lessons they can watch again, notes, exercises marked with encouragement, and answers to their questions, only on topics their own school has taught';
    public const NOT_ADMITTED = 'the free library of printable notes and handouts, with no account needed, and they may apply again at the next intake';

    /** The message that asks the tutor for the setup code, ready in WhatsApp when the reader taps the button. */
    public static function askForCode(string $fullName, string $school, string $subjects, string $letterCode): string
    {
        return 'Hello, this is ' . $fullName . ($school !== '' ? ' from ' . $school : '') . '. I have read my SMART Circle invitation letter (' . $letterCode . ')'
            . ($subjects !== '' ? ' and I would like to help with ' . $subjects : ' and I would like to help') . '. Please send me my setup code.';
    }

    /** Opens WhatsApp with that message; nothing is sent until the reader sends it. Null without a usable number. */
    public static function whatsappLink(string $tutorPhone, string $message): ?string
    {
        $phone = PhoneNumber::normalize($tutorPhone);

        return $phone === null ? null : 'https://wa.me/' . ltrim($phone, '+') . '?text=' . rawurlencode($message);
    }
}
