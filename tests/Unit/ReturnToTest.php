<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\ReturnTo;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Support\Signer;

final class ReturnToTest extends TestCase
{
    public function testSignerRefusesChangedExpiredAndMisusedValues(): void
    {
        $s = new Signer('key');
        $t = $s->sign('a', '/notes/5?x=1', 60, 1000);
        self::assertSame('/notes/5?x=1', $s->verify('a', $t, 1060));
        self::assertNull($s->verify('a', $t, 1061), 'expired');
        self::assertNull($s->verify('b', $t, 1000), 'another purpose');
        self::assertNull((new Signer('other'))->verify('a', $t, 1000), 'another key');
        self::assertNull($s->verify('a', 'x' . $t, 1000));
        self::assertNull($s->verify('a', '', 1000));
    }

    /** @dataProvider pages */
    public function testWhichPageIsRemembered(?string $expected, string $method, string $uri, array $server): void
    {
        $r = new Request($method, (string) parse_url($uri, PHP_URL_PATH), [], [], ['REQUEST_URI' => $uri, 'HTTP_HOST' => 'sc.test'] + $server);
        self::assertSame($expected, ReturnTo::pageOf($r));
    }

    public static function pages(): array
    {
        return [
            'with its query' => ['/studio/notes?form=2', 'GET', '/studio/notes?form=2', ['HTTP_ACCEPT' => 'text/html,*/*']],
            'not an image' => [null, 'GET', '/avatar/3', ['HTTP_ACCEPT' => 'image/avif,*/*;q=0.8']],
            'not a script request' => [null, 'GET', '/lessons/3/file', ['HTTP_ACCEPT' => '*/*', 'HTTP_SEC_FETCH_DEST' => 'empty']],
            'a form: the page it was on' => ['/notes/4', 'POST', '/notes/4/save', ['HTTP_REFERER' => 'https://sc.test/notes/4']],
            'a form from another site' => [null, 'POST', '/notes/4/save', ['HTTP_REFERER' => 'https://evil.test/notes/4']],
            'not the login page' => [null, 'GET', '/login', ['HTTP_ACCEPT' => 'text/html']],
        ];
    }

    public function testTargetIsAlwaysOnThisSite(): void
    {
        $signer = new Signer('key');
        $to = new ReturnTo($signer, new Session());
        $go = static fn (string $page, string $at = ''): string => $to->target(new Request('POST', '/login', cookies: [ReturnTo::COOKIE => $signer->sign('return-to', $page, 60)]), $at);
        self::assertSame('/notes/5?a=b#section-3', $go('/notes/5?a=b', '#section-3'));
        self::assertSame('/notes/5', $go('/notes/5', '#<x>'));
        foreach (['//evil.test', '/\\evil.test', 'https://evil.test', "/a\r\nX: y", '/logout'] as $bad) {
            self::assertSame('/dashboard', $go($bad), $bad);
        }
        self::assertSame('/dashboard', $to->target(new Request('POST', '/login', cookies: [ReturnTo::COOKIE => '/notes/5'])));
    }
}
