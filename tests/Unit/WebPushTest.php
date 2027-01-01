<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Notifications\PushService;
use SmartCircle\Support\WebPush;

final class WebPushTest extends TestCase
{
    private const BROWSER = 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4';
    private const AUTH = 'BTBZMqHH6r4Tts7J_aSIgg';

    /** The example of RFC 8291, section 5. */
    public function testEncryptsAsTheStandardSays(): void
    {
        $d = WebPush::decode('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw');
        $point = WebPush::decode('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8');
        $own = openssl_pkey_get_private(self::pem($d, $point));
        self::assertNotFalse($own);
        self::assertSame(
            'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN',
            WebPush::encode(WebPush::encrypt('When I grow up, I want to be a watermelon', self::BROWSER, self::AUTH, WebPush::decode('DGv6ra1nlYgDCS1FRnbzlw'), $own))
        );
    }

    public function testTheSignatureCanBeCheckedWithThePublicKey(): void
    {
        $keys = WebPush::newKeys();
        for ($i = 0; $i < 20; $i++) { // the numbers in a signature are sometimes shorter
            $header = WebPush::authorization('https://fcm.googleapis.com/fcm/send/abc', $keys['public'], $keys['private'], 'mailto:a@example.org', 1000 + $i);
            self::assertSame(1, preg_match('/^vapid t=([^.]+\.([^.]+))\.([^,]+), k=(.+)$/', $header, $m));
            $raw = WebPush::decode($m[3]);
            self::assertSame(64, strlen($raw));
            $int = static function (string $n): string {
                $n = ltrim($n, "\0");
                $n = ord($n[0]) > 127 ? "\0" . $n : $n;

                return "\x02" . chr(strlen($n)) . $n;
            };
            $der = $int(substr($raw, 0, 32)) . $int(substr($raw, 32));
            $public = openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . WebPush::decode($m[4])), 64, "\n") . "-----END PUBLIC KEY-----\n");
            self::assertSame(1, openssl_verify($m[1], "\x30" . chr(strlen($der)) . $der, $public, OPENSSL_ALGO_SHA256));
        }
        self::assertSame(['aud' => 'https://fcm.googleapis.com', 'exp' => 44219, 'sub' => 'mailto:a@example.org'], json_decode(WebPush::decode($m[2]), true));
    }

    public function testOnlyKnownPushServices(): void
    {
        foreach (['https://fcm.googleapis.com/fcm/send/x', 'https://updates.push.services.mozilla.com/wpush/v2/x', 'https://web.push.apple.com/x', 'https://wns2-par02p.notify.windows.com/w/?token=x'] as $ok) {
            self::assertTrue(WebPush::knownService($ok), $ok);
        }
        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://fcm.googleapis.com.evil.example/x', 'https://a@fcm.googleapis.com/x', 'https://fcm.googleapis.com:8080/x', 'https://evilnotify.windows.com.example/x', ''] as $no) {
            self::assertFalse(WebPush::knownService($no), $no);
        }
    }

    public function testWithoutKeysItIsOff(): void
    {
        $repo = (new \ReflectionClass(\SmartCircle\Data\Repositories\PushRepository::class))->newInstanceWithoutConstructor();
        self::assertSame('', (new PushService($repo, true, '', '', 'mailto:x'))->key());
        self::assertSame('', (new PushService($repo, false, 'a', 'b', 'mailto:x'))->key());
        self::assertSame(0, (new PushService($repo, true, '', '', 'mailto:x'))->run());
    }

    private static function pem(string $d, string $point): string
    {
        return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode(hex2bin('30770201010420') . $d . hex2bin('a00a06082a8648ce3d030107a144034200') . $point), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    }
}
