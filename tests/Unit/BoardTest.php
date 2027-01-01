<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Board\RemotePicture;
use SmartCircle\Application\Notes\NoteSections;

final class BoardTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function testASectionIsATextWithItsPictures(): void
    {
        $s = NoteSections::of([
            ['type' => 'image', 'body' => 'Cover'],
            ['type' => 'text', 'body' => "# Speed\n**Fast** and x^2 [table: indicators]"],
            ['type' => 'image', 'body' => 'A minibus'],
            ['type' => 'checkpoint', 'body' => ''],
            ['type' => 'text', 'body' => 'No heading here'],
            ['type' => 'text', 'body' => '  '],
        ]);
        self::assertSame(['Speed', 'No heading here'], array_column($s, 'title'));
        self::assertSame(['Cover', "# Speed\n**Fast** and x^2 [table: indicators]", 'A minibus'], array_column($s[0]['blocks'], 'body'));
        self::assertSame('Cover Speed Fast and x2 A minibus', $s[0]['search']);
        self::assertSame([], NoteSections::of([]));
    }

    #[DataProvider('hidden')]
    public function testAPictureAddressNeverReachesAPrivateNetwork(string $ip): void
    {
        $asked = false;
        $r = (new RemotePicture(static fn (): array => ['93.184.216.34', $ip], static function () use (&$asked): string {
            $asked = true;

            return '';
        }))->get('https://pictures.example/x.png');
        self::assertArrayHasKey('error', $r);
        self::assertFalse($asked);
    }

    /** @return list<array{string}> */
    public static function hidden(): array
    {
        return array_map(static fn (string $ip): array => [$ip], ['127.0.0.1', '10.1.2.3', '192.168.0.4', '172.16.5.5', '169.254.169.254', '100.64.1.1', '0.0.0.0', '224.0.0.1', '::1', 'fd00::1', 'fe80::1', '::ffff:127.0.0.1', '64:ff9b::7f00:1', '2002:7f00:1::']);
    }

    public function testAPictureAddress(): void
    {
        $get = static fn (string $url, ?string $bytes): array => (new RemotePicture(static fn (): array => ['93.184.216.34'], static fn (): ?string => $bytes))->get($url);
        self::assertSame('data:image/png;base64,' . self::PNG, $get('https://pictures.example/x.png', base64_decode(self::PNG))['picture']);
        self::assertStringContainsString('save it to this device', $get('https://pictures.example/x.png', null)['error']);
        self::assertStringContainsString('may be a web page', $get('https://pictures.example/', '<html></html>')['error']);
        foreach (['javascript:alert(1)', 'ftp://a.example/x.png', 'https://me:pw@a.example/x.png', 'picture.png', ''] as $bad) {
            self::assertStringContainsString('full address', $get($bad, 'x')['error']);
        }
        self::assertArrayHasKey('error', $get('https://a.example:8080/x.png', base64_decode(self::PNG)));
    }
}
