<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Partners\ClassService;
use SmartCircle\Application\Partners\SchoolService;
use SmartCircle\Application\Topics\AccessService;

/** The honesty rule: only what the student's own school has taught is open. */
final class AccessTest extends TestCase
{
    private const T = 10;   // a subtopic
    private const P = 1;    // its parent

    private static function d(array $cov = [], array $rep = [], array $exc = [], bool $reported = true): array
    {
        return AccessService::decide(self::T, self::P, $cov, $rep, $exc, $reported);
    }

    public function testSchoolReportOpensTopicAndParentCountsForSubtopics(): void
    {
        self::assertSame(['open' => true, 'basis' => 'school', 'state' => 'school'], self::d([self::T => 'covered']));
        self::assertTrue(self::d([self::P => 'covering'])['open'], 'teaching now counts');
        self::assertFalse(self::d([self::T => 'next'])['open'], 'next is not taught');
        self::assertSame('not_taught', self::d()['state']);
    }

    public function testMyClassHasNotReachedItAlwaysLocks(): void
    {
        $d = self::d([self::P => 'covered'], [self::T => ['status' => 'not_yet', 'review' => null]]);
        self::assertSame(['open' => false, 'basis' => null, 'state' => 'class_not_yet'], $d);
        $d = self::d([self::P => 'covered'], [self::T => ['status' => 'not_yet', 'review' => null]], [self::T => 'approved']);
        self::assertSame('exception', $d['basis'], 'only an approved early access overrides it');
    }

    public function testOwnReportOpensOnlyWhereNoTeacherReportsTheSubject(): void
    {
        $covered = [self::T => ['status' => 'covered', 'review' => null]];
        self::assertSame(['open' => true, 'basis' => 'self', 'state' => 'self_unverified'], self::d([], $covered, [], false));
        self::assertSame(['open' => false, 'basis' => null, 'state' => 'awaiting_check'], self::d([], $covered, [], true));
        $confirmed = [self::T => ['status' => 'covered', 'review' => 'confirmed']];
        self::assertSame('self_confirmed', self::d([], $confirmed, [], true)['state']);
        $rejected = [self::T => ['status' => 'covered', 'review' => 'rejected']];
        self::assertFalse(self::d([], $rejected, [], false)['open'], 'a rejected report counts for nothing');
    }

    public function testEarlyAccess(): void
    {
        self::assertSame('exception_pending', self::d([], [], [self::T => 'pending'])['state']);
        self::assertSame(['open' => true, 'basis' => 'exception', 'state' => 'exception'], self::d([], [], [self::P => 'approved']));
        self::assertSame('not_taught', self::d([], [], [self::T => 'declined'])['state']);
    }

    public function testReportGoesStaleAfterFourWeeks(): void
    {
        $now = strtotime('2026-11-21 12:00:00');
        self::assertFalse(SchoolService::freshnessOf('2026-10-30 12:00:00', $now)['stale']);
        self::assertTrue(SchoolService::freshnessOf('2026-10-24 12:00:00', $now)['stale']);
        self::assertSame(28, SchoolService::freshnessOf('2026-10-24 12:00:00', $now)['days']);
        self::assertTrue(SchoolService::freshnessOf(null, $now)['stale'], 'never reported');
        self::assertNull(SchoolService::freshnessOf('1000-01-01 00:00:00', $now)['last'], 'SQL placeholder means never');
    }

    public function testAClassTickGoesBeforeTheSchoolTick(): void
    {
        $d = static fn (array $school, array $class, array $reports = [], array $exc = []): array => AccessService::decide(self::T, self::P, $school, $reports, $exc, true, $class);
        self::assertSame('class', $d([], [self::T => 'covered'])['state'], 'opens for the class though the school says nothing');
        self::assertTrue($d([], [self::P => 'covering'])['open'], 'a main topic counts for its subtopics');
        self::assertSame('class_closed', $d([self::T => 'covered'], [self::T => 'not_yet'])['state'], 'taken back for the class, whatever the school says');
        self::assertFalse($d([self::P => 'covered'], [self::T => 'next'])['open']);
        self::assertSame('school', $d([self::T => 'covered'], [])['state'], 'where the class says nothing the school counts');
        self::assertFalse($d([], [self::T => 'not_yet', self::P => 'covered'])['open'], 'the nearer tick wins');
        self::assertSame('exception', $d([], [self::T => 'not_yet'], [], [self::T => 'approved'])['state'], 'the tutor can open it early');
        self::assertSame('class_not_yet', $d([], [self::T => 'covered'], [self::T => ['status' => 'not_yet', 'review' => null]])['state']);
        self::assertSame('awaiting_check', $d([], [self::T => 'not_yet'], [self::T => ['status' => 'covered', 'review' => null]])['state']);
        self::assertTrue(AccessService::taught($d([], [self::T => 'covered'])));
    }

    public function testClassChanges(): void
    {
        $now = [1 => ['status' => 'covered', 'taught_on' => '2026-11-02'], 2 => ['status' => 'next', 'taught_on' => null], 3 => ['status' => 'covering', 'taught_on' => '2026-11-20']];
        $r = ClassService::changes($now, [1 => '', 2 => 'covered', 3 => 'covered', 4 => '', 5 => 'next'], '2026-12-01');
        self::assertSame([1], $r['closing']);
        self::assertSame(['from' => 'covered', 'to' => 'not_yet', 'taught_on' => null], $r['changes'][1]);
        self::assertSame('2026-12-01', $r['changes'][2]['taught_on']);
        self::assertSame('2026-11-20', $r['changes'][3]['taught_on'], 'teaching, then taught: the first day stays');
        self::assertArrayNotHasKey(4, $r['changes'], 'never ticked and still not ticked is no change');
        self::assertNull($r['changes'][5]['taught_on']);
        self::assertSame('2026-12-10', ClassService::day('', '2026-12-10'));
        self::assertSame('2026-12-01', ClassService::day('2026-12-01', '2026-12-10'));
        foreach (['2026-12-11', '2025-01-01', '2026-02-30', 'x'] as $bad) {
            self::assertNull(ClassService::day($bad, '2026-12-10'), $bad);
        }
        foreach (['East', 'Form 2 East', '2 East', '2East', ' east'] as $name) {
            self::assertSame('east', strtolower(ClassService::cleanName(2, $name)), $name);
        }
        self::assertSame('2000', ClassService::cleanName(2, '2000'));
    }
}
