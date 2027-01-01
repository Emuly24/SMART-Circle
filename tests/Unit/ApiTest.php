<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Api\MemberFeed;
use SmartCircle\Application\Api\Shapes;
use SmartCircle\Application\Api\SyncService;
use SmartCircle\Presentation\Api\AccountApi;
use SmartCircle\Presentation\Api\ApiException;
use SmartCircle\Presentation\Api\ApiRoutes;
use SmartCircle\Presentation\Api\LearnApi;
use SmartCircle\Presentation\Api\Page;
use SmartCircle\Presentation\Api\PeopleApi;
use SmartCircle\Presentation\Api\StaffApi;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Support\Jwt;

final class ApiTest extends TestCase
{
    public function testTokensCannotBeChangedOrUsedForSomethingElse(): void
    {
        $t = Jwt::make(['use' => 'access', 'sub' => 7, 'exp' => 1000], 'key');
        self::assertSame(7, Jwt::read($t, 'access', 'key', 999)['sub'] ?? null);
        self::assertNull(Jwt::read($t, 'access', 'key', 1001), 'too old');
        self::assertNull(Jwt::read($t, 'refresh', 'key', 999), 'another use');
        self::assertNull(Jwt::read($t, 'access', 'other', 999), 'another key');
        [$h, $b, $s] = explode('.', $t);
        $admin = rtrim(strtr(base64_encode('{"use":"access","sub":1,"exp":9999999999}'), '+/', '-_'), '=');
        self::assertNull(Jwt::read("$h.$admin.$s", 'access', 'key'));
        $none = rtrim(strtr(base64_encode('{"alg":"none"}'), '+/', '-_'), '=');
        foreach (["$none.$admin.", "$none.$admin.$s", '', 'a.b.c', '..'] as $bad) {
            self::assertNull(Jwt::read($bad, 'access', 'key'));
        }
    }

    public function testRange(): void
    {
        self::assertNull(LearnApi::range('', 100));
        self::assertNull(LearnApi::range('bytes=0-1,5-6', 100), 'several parts: send everything');
        self::assertSame([0, 9], LearnApi::range('bytes=0-9', 100));
        self::assertSame([90, 99], LearnApi::range('bytes=90-', 100));
        self::assertSame([95, 99], LearnApi::range('bytes=-5', 100));
        self::assertSame([95, 99], LearnApi::range('bytes=95-500', 100));
        self::assertSame([], LearnApi::range('bytes=100-', 100));
        self::assertSame([], LearnApi::range('bytes=9-3', 100));
    }

    public function testAStretchAcrossPartFiles(): void
    {
        $a = (string) tempnam(sys_get_temp_dir(), 'sc');
        $b = (string) tempnam(sys_get_temp_dir(), 'sc');
        file_put_contents($a, 'abcde');
        file_put_contents($b, 'fghij');
        foreach ([[0, 9, 'abcdefghij'], [3, 6, 'defg'], [6, 7, 'gh'], [4, 4, 'e'], [5, 5, 'f']] as [$from, $to, $want]) {
            $r = Response::range([$a, $b], 'x/y', 10, $from, $to);
            self::assertSame("bytes $from-$to/10", $r->header('Content-Range'));
            $stream = (new \ReflectionProperty($r, 'stream'))->getValue($r);
            ob_start();
            $stream();
            self::assertSame($want, ob_get_clean());
        }
        unlink($a);
        unlink($b);
    }

    public function testSyncTellsWhatChangedAndWhatClosed(): void
    {
        $was = ['notes' => [['id' => 1, 'title' => 'A'], ['id' => 2, 'title' => 'B']], 'topics' => [['id' => 5, 'open' => true]]];
        $now = ['notes' => [['id' => 1, 'title' => 'A'], ['id' => 3, 'title' => 'C']], 'topics' => [['id' => 5, 'open' => false]]];
        $d = SyncService::diff(SyncService::state($was), SyncService::state($now), $now);
        self::assertSame(['notes' => [['id' => 3, 'title' => 'C']], 'topics' => [['id' => 5, 'open' => false]]], $d['changed']);
        self::assertSame(['notes' => [2]], $d['removed']);
        $same = SyncService::diff(SyncService::state($now), SyncService::state($now), $now);
        self::assertSame(['changed' => [], 'removed' => []], $same);
        self::assertSame(['notes' => [1, 3], 'topics' => [5]], SyncService::diff(SyncService::state($now), SyncService::state([]), [])['removed'], 'another role: everything goes');
    }

    public function testPages(): void
    {
        $items = array_map(static fn (int $i): array => ['id' => $i], range(1, 5));
        $seen = [];
        $cursor = '';
        for ($n = 0; $n < 3; $n++) {
            $p = Page::of($items, new Request('GET', '/', ['limit' => '2', 'cursor' => $cursor]));
            array_push($seen, ...array_column($p['data'], 'id'));
            $cursor = (string) $p['next_cursor'];
        }
        self::assertSame([1, 2, 3, 4, 5], $seen);
        self::assertSame('', $cursor);
        $this->expectException(ApiException::class);
        Page::of($items, new Request('GET', '/', ['cursor' => 'nonsense']));
    }

    public function testClosedThingsShowTheirTitleOnly(): void
    {
        $l = ['id' => 1, 'title' => 'T', 'form' => 2, 'subject' => 'biology', 'topic_id' => 4, 'duration_ms' => 5, 'published_at' => null, 'summary' => 'SECRET', 'size_bytes' => 9,
            'sha256' => 'x', 'why_it_matters' => 'SECRET', 'where_in_malawi' => '', 'careers' => '', 'try_at_home' => ''];
        self::assertStringNotContainsString('SECRET', (string) json_encode(Shapes::lesson($l, ['open' => false, 'state' => 'untaught'])));
        self::assertStringContainsString('SECRET', (string) json_encode(Shapes::lesson($l, ['open' => true, 'state' => 'school'])));
    }

    public function testSearchNeedsEveryWord(): void
    {
        self::assertTrue(MemberFeed::matches('soil  ACID', 'Acids and soils'));
        self::assertFalse(MemberFeed::matches('soil water', 'Acids and soils'));
        self::assertFalse(MemberFeed::matches(' ', 'anything'));
    }

    public function testTheListOfAddresses(): void
    {
        $classes = ['account' => AccountApi::class, 'learn' => LearnApi::class, 'people' => PeopleApi::class, 'staff' => StaffApi::class];
        $features = require dirname(__DIR__, 2) . '/config/features.php';
        foreach (ApiRoutes::ALL as $r) {
            [$group, $action] = explode('.', $r[2]);
            self::assertTrue(method_exists($classes[$group], $action), $r[2]);
            self::assertContains($r[0], ['GET', 'POST'], 'InfinityFree refuses other methods');
            if (isset($r['flag'])) {
                self::assertStringContainsString("'{$r['flag']}' => [", (string) file_get_contents(dirname(__DIR__, 2) . '/config/features.php'));
            }
        }
        self::assertNotEmpty($features);
        self::assertStringContainsString(ApiRoutes::table(), (string) file_get_contents(dirname(__DIR__, 2) . '/docs/api.md'), 'Run php tools/build-api-docs.php');
        $api = ApiRoutes::openApi('1', static fn (): bool => true);
        self::assertSame('3.1.0', $api['openapi']);
        self::assertSame(['token' => []], $api['paths']['/lessons/{id}']['get']['security'][0]);
        $ids = [];
        foreach ($api['paths'] as $ops) {
            array_push($ids, ...array_column($ops, 'operationId'));
        }
        self::assertSame($ids, array_unique($ids));
        self::assertCount(count(ApiRoutes::ALL), $ids);
    }

    public function testTheTokenIsFoundUnderAnyName(): void
    {
        foreach (['HTTP_AUTHORIZATION' => 'Bearer abc', 'REDIRECT_HTTP_AUTHORIZATION' => 'bearer abc', 'HTTP_X_ACCESS_TOKEN' => 'abc'] as $k => $v) {
            self::assertSame('abc', (new Request('GET', '/', [], [], [$k => $v]))->bearer());
        }
        self::assertSame('', (new Request('GET', '/', [], [], ['HTTP_AUTHORIZATION' => 'Basic abc']))->bearer());
    }
}
