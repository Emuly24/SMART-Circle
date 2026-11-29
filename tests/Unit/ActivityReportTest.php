<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Admin\ActivityReportService;
use SmartCircle\Application\Admissions\SetupCodeEmail;

final class ActivityReportTest extends TestCase
{
    public function testPeriods(): void
    {
        $today = new \DateTimeImmutable('2026-11-29');
        $w = ActivityReportService::period('week', '', '', $today);
        self::assertSame(['2026-11-23', '2026-11-30'], [$w['from'], $w['to']], 'seven days including today; the end is exclusive');
        self::assertSame('2026-10-31', ActivityReportService::period('month', '', '', $today)['from']);
        $c = ActivityReportService::period('custom', '2026-01-01', '2026-01-31', $today);
        self::assertSame(['2026-01-01', '2026-02-01'], [$c['from'], $c['to']]);
        self::assertSame('month', ActivityReportService::period('custom', '2026-02-30', '2026-03-01', $today)['period'], 'impossible dates fall back');
        self::assertSame('month', ActivityReportService::period('custom', '2026-03-01', '2026-02-01', $today)['period'], 'reversed dates fall back');
        self::assertSame('month', ActivityReportService::period('drop table', '', '', $today)['period']);
    }

    public function testSectionsAttentionAndCsv(): void
    {
        $f = array_fill_keys(['students_active', 'students_seen', 'waiting_marking', 'applications_waiting', 'requests_open', 'students_quiet', 'guardians_waiting', 'reports_open', 'emails_waiting'], 0);
        $f = ['students_active' => 20, 'students_seen' => 15, 'waiting_marking' => 1, 'average_percent' => 72.456, 'understanding' => null] + $f;
        $s = ActivityReportService::sections($f);
        self::assertSame(['People', 'Teaching', 'Exercises and marking', 'Communication', 'Community', 'Partner teachers and reviews'], array_keys($s));
        self::assertContains(['Students who logged in', '15 (75%)', 'share of active students'], $s['People']);
        self::assertSame('average mark 72.5%', $s['Exercises and marking'][2][2]);
        self::assertSame('average understanding —', $s['Teaching'][4][2], 'no data shows a dash');
        self::assertSame([['1 piece of work waiting for marking', '/studio/marking']], ActivityReportService::attention($f));
        $byForm = ActivityReportService::byForm([['form' => 1, 'gender' => 'female', 'n' => 3], ['form' => 1, 'gender' => 'male', 'n' => 2], ['form' => 9, 'gender' => 'male', 'n' => 5]]);
        self::assertSame(['girls' => 3, 'boys' => 2, 'total' => 5], $byForm[1]);
        self::assertSame(['girls' => 0, 'boys' => 0, 'total' => 0], $byForm[4]);
        $rows = ActivityReportService::csvRows(['label' => 'Last 7 days', 'sections' => $s, 'byForm' => $byForm, 'topLessons' => [['title' => 'Moles', 'viewers' => 4, 'form' => 3, 'subject' => 'chemistry', 'completed' => 2]]]);
        self::assertSame(['Section', 'Measure', 'Value', 'Note'], $rows[1]);
        self::assertContains(['Most watched lessons', 'Moles', '4', 'Form 3 Chemistry, 2 to the end'], $rows);
    }

    public function testSetupCodeEmail(): void
    {
        $app = ['full_name' => 'Chikondi Banda', 'phone' => '+265991000002', 'guardian_name' => 'Mrs Phiri'];
        $s = SetupCodeEmail::build($app, 'ABCD2345', 'https://smartcircle.gt.tc/', false);
        self::assertSame('Your SMART Circle setup code', $s['subject']);
        self::assertStringContainsString('Hello Chikondi', $s['text']);
        self::assertStringContainsString('ABCD 2345', $s['text']);
        self::assertStringContainsString('https://smartcircle.gt.tc/welcome', $s['text']);
        self::assertStringContainsString('0991 000 002', $s['text']);
        $g = SetupCodeEmail::build($app, 'ABCD2345', 'https://smartcircle.gt.tc', true);
        self::assertStringContainsString('Dear Mrs Phiri', $g['text']);
        self::assertStringContainsString("Setup code for Chikondi's", $g['subject']);
        self::assertStringContainsString('Please give it only to Chikondi', $g['text']);
    }
}
