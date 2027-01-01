<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Partners\GuestTeacherService;
use SmartCircle\Application\Partners\HeadTeacherService;
use SmartCircle\Application\Partners\SchoolProgressService;
use SmartCircle\Application\Reviews\NoteCommentService;
use SmartCircle\Application\Topics\TopicService;

final class PartnerWorkTest extends TestCase
{
    public function testOnlyRealDifferencesAreSuggested(): void
    {
        $topic = ['title' => 'Forces', 'code' => null, 'term' => 2, 'sort_order' => 30, 'description' => 'Old'];
        $d = TopicService::cleanDetails(['title' => ' Forces  and motion ', 'code' => '', 'term' => '2', 'description' => ' ']);
        self::assertSame([], $d['errors']);
        self::assertSame(['title' => ['from' => 'Forces', 'to' => 'Forces and motion'], 'description' => ['from' => 'Old', 'to' => null]],
            TopicService::differences($topic, $d['clean'] + ['sort_order' => 30]));
        self::assertArrayHasKey('title', TopicService::cleanDetails(['title' => ' '])['errors']);
        self::assertArrayHasKey('term', TopicService::cleanDetails(['title' => 'Forces', 'term' => '4'])['errors']);
        self::assertArrayNotHasKey('code', TopicService::cleanDetails(['title' => 'Forces'])['clean'], 'fields that were not sent stay as they are');
    }

    public function testNumbersNeverPointAtOnePerson(): void
    {
        $m = ['students' => 3, 'got_it' => 1, 'partly' => 1, 'not_yet' => 1];
        self::assertSame(100, array_sum(SchoolProgressService::share($m) ?? []));
        self::assertNull(SchoolProgressService::share(['students' => 2] + $m), 'fewer than three students: nothing is shown');
        self::assertNull(SchoolProgressService::share(null));
        self::assertNull(SchoolProgressService::share(['students' => 5, 'got_it' => 0, 'partly' => 0, 'not_yet' => 0]));
        $groups = [['form' => 3, 'track' => 'science', 'n' => 4], ['form' => 3, 'track' => 'humanities', 'n' => 2], ['form' => 1, 'track' => 'general', 'n' => 5]];
        self::assertSame(4, SchoolProgressService::taking($groups, 3, 'physics'));
        self::assertSame(6, SchoolProgressService::taking($groups, 3, 'agriculture'));
    }

    public function testInvitationsEndByThemselves(): void
    {
        $i = ['status' => 'invited', 'until_day' => '2026-12-10'];
        self::assertSame('invited', GuestTeacherService::stateOf($i, '2026-12-10'));
        self::assertSame('over', GuestTeacherService::stateOf($i, '2026-12-11'));
        self::assertSame('declined', GuestTeacherService::stateOf(['status' => 'declined'] + $i, '2026-12-11'));
    }

    public function testWhatTheSchoolIsAskedFor(): void
    {
        $row = static fn (string $s, int $covered, int $students = 2): array => ['form' => 2, 'subject' => $s, 'students' => $students, 'covered' => $covered, 'topics' => 9];
        $ok = ['last' => '2026-12-01', 'days' => 2, 'stale' => false];
        self::assertSame([], HeadTeacherService::needs([$row('physics', 3)], 2, $ok, ['physics'], 1), 'nothing missing: nothing asked');
        self::assertSame([], HeadTeacherService::needs([$row('physics', 0, 0)], 0, $ok, [], 0), 'no students: nothing asked');
        $n = HeadTeacherService::needs([$row('physics', 0), $row('biology', 4), $row('english', 0, 0)], 2, $ok, ['biology'], 0);
        self::assertCount(3, $n);
        self::assertStringContainsString('Form 2 (Physics)', $n[0]);
        self::assertStringNotContainsString('English', implode(' ', $n));
        self::assertStringContainsString('link for Physics', $n[1]);
        self::assertStringContainsString('20 days', HeadTeacherService::needs([$row('physics', 3)], 2, ['last' => 'x', 'days' => 20, 'stale' => true], ['physics'], null)[0]);
        self::assertStringContainsString('1 student of Zomba', HeadTeacherService::staffMessage('Zomba', 1, $n, 'https://x.test'));
    }

    public function testThreadsAndMentions(): void
    {
        $row = static fn (int $id, ?int $parent, ?string $done = null): array => ['id' => $id, 'parent_id' => $parent, 'resolved_at' => $done];
        $t = NoteCommentService::thread([$row(1, null, '2026-12-01'), $row(2, null), $row(3, 1), $row(4, 2), $row(5, 99)]);
        self::assertSame([2, 1], array_column($t, 'id'), 'open threads come first');
        self::assertSame([4], array_column($t[0]['replies'], 'id'));
        $people = [7 => ['full_name' => 'Grace Phiri', 'role' => 'partner'], 8 => ['full_name' => 'Maupo Banda', 'role' => 'team']];
        self::assertSame([1, 7], NoteCommentService::mentioned('@tutor and @grace, please look', $people, [1]));
        self::assertSame([], NoteCommentService::mentioned('write to me@maupo.mw', $people, [1]));
    }
}
