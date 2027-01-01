<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Admissions\AdmissionMessages;
use SmartCircle\Application\Partners\InvitationLetter;

final class AdmissionMessagesTest extends TestCase
{
    private const APP = ['full_name' => 'Chikondi Banda', 'phone' => '+265991000002', 'reference' => 'SC-27-ABCDE', 'status' => 'submitted', 'email' => 'chikondi@example.com'];

    public function testEmailApplicantsHearByEmail(): void
    {
        self::assertSame('The account setup code and the admission or rejection letter will arrive by email at ch***@example.com. Please also look in the spam folder.', AdmissionMessages::afterApplying(self::APP, true));
        foreach (['submitted', 'shortlisted', 'admitted', 'waitlisted', 'declined'] as $s) {
            $m = AdmissionMessages::status(['status' => $s] + self::APP, true)['message'];
            self::assertStringContainsString('by email', $m, $s);
            self::assertStringNotContainsString('WhatsApp', $m, $s);
        }
        self::assertStringContainsString('email', AdmissionMessages::codeStep('email'));
    }

    public function testOthersHearOnWhatsapp(): void
    {
        foreach ([['email' => null], ['email' => ''], ['email' => 'not-an-address']] as $none) {
            self::assertStringContainsString('on WhatsApp, on 0991 000 002', AdmissionMessages::afterApplying($none + self::APP, true));
        }
        self::assertSame('whatsapp', AdmissionMessages::channel(self::APP, false), 'never promise email while email is off');
        self::assertStringNotContainsString('email', AdmissionMessages::status(['status' => 'admitted'] + self::APP, false)['message']);
    }

    public function testWhatsappMessageCarriesLetterAndCode(): void
    {
        $t = AdmissionMessages::whatsapp(['status' => 'admitted'] + self::APP, 'https://x.test/letters/L1?k=a', 'ABCD2345', 'https://x.test/');
        self::assertStringContainsString('https://x.test/letters/L1?k=a', $t);
        self::assertStringContainsString('ABCD 2345', $t);
        self::assertStringNotContainsString('code', AdmissionMessages::whatsapp(['status' => 'declined'] + self::APP, null, null, 'https://x.test'));
    }

    public function testMaskEmail(): void
    {
        self::assertSame('a***@b.mw', AdmissionMessages::maskEmail('a@b.mw'));
        self::assertSame('a***@b.mw', AdmissionMessages::maskEmail('ab@b.mw'));
    }

    public function testInvitationAsksForTheCode(): void
    {
        $m = InvitationLetter::askForCode('Mrs Grace Phiri', 'Likuni Girls', 'Biology', 'LABC2345');
        self::assertSame('Hello, this is Mrs Grace Phiri from Likuni Girls. I have read my SMART Circle invitation letter (LABC2345) and I would like to help with Biology. Please send me my setup code.', $m);
        self::assertStringStartsWith('https://wa.me/265881193707?text=Hello%2C', (string) InvitationLetter::whatsappLink('0881 193 707', $m));
        self::assertNull(InvitationLetter::whatsappLink('', $m));
    }
}
