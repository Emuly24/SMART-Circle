<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Home\OfflineRules;
use SmartCircle\Support\AssetBuild;

final class OfflineTest extends TestCase
{
    public function testWhatADeviceMayKeep(): void
    {
        foreach (['/', '/library', '/library/biology/3', '/english/idioms', '/playground'] as $p) {
            self::assertSame(30 * 86400, OfflineRules::keepFor($p, '', 600), $p);
            self::assertSame(600, OfflineRules::keepFor($p, 'student', 600), "$p: with a name on it, only as long as the login");
        }
        foreach (['/notes', '/notes/4', '/lessons/12', '/topics'] as $p) {
            self::assertSame(600, OfflineRules::keepFor($p, 'student', 600), $p);
            self::assertSame(0, OfflineRules::keepFor($p, '', 600), $p);
        }
        foreach (['/dashboard', '/messages', '/support', '/grades', '/profile', '/assessments/3', '/studio/students', '/login', '/apply', '/g/abc', '/letters/X', '/english/writing/mine', '/notifications', '/libraryx'] as $p) {
            self::assertSame(0, OfflineRules::keepFor($p, 'student', 600), $p);
            self::assertSame(0, OfflineRules::keepFor($p, '', 600), $p);
        }
    }

    public function testTheBuildChangesWithTheFiles(): void
    {
        $dir = sys_get_temp_dir() . '/sc-build-' . bin2hex(random_bytes(4));
        mkdir($dir . '/a/js', 0700, true);
        file_put_contents($dir . '/a/js/x.js', 'one');
        $first = AssetBuild::id($dir . '/a', $dir . '/memo');
        self::assertMatchesRegularExpression('/^[0-9a-f]{12}$/', $first);
        file_put_contents($dir . '/a/js/x.js', 'longer');
        self::assertSame($first, AssetBuild::id($dir . '/a', $dir . '/memo'), 'looked at once a minute');
        touch($dir . '/memo', time() - 61);
        clearstatcache();
        self::assertNotSame($first, AssetBuild::id($dir . '/a', $dir . '/memo'));
        array_map('unlink', [$dir . '/a/js/x.js', $dir . '/memo']);
        array_map('rmdir', [$dir . '/a/js', $dir . '/a', $dir]);
    }
}
