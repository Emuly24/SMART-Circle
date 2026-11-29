<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Admin\ActivityReportService;
use SmartCircle\Application\Admin\VisitTracker;
use SmartCircle\Support\SignatureInk;

final class VisitsSignatureTest extends TestCase
{
    public function testVisitHelpers(): void
    {
        self::assertTrue(VisitTracker::isRobot('WhatsApp/2.23.20'));
        self::assertTrue(VisitTracker::isRobot('Mozilla/5.0 (compatible; Googlebot/2.1)'));
        self::assertTrue(VisitTracker::isRobot('curl/8.5'));
        self::assertTrue(VisitTracker::isRobot(''));
        self::assertFalse(VisitTracker::isRobot('Mozilla/5.0 (Linux; Android 13; TECNO) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36'));
        self::assertSame('mobile', VisitTracker::device('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148'));
        self::assertSame('tablet', VisitTracker::device('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)'));
        self::assertSame('tablet', VisitTracker::device('Mozilla/5.0 (Linux; Android 13; SM-X200) AppleWebKit/537.36 Safari/537.36'));
        self::assertSame('desktop', VisitTracker::device('Mozilla/5.0 (Windows NT 10.0; Win64; x64)'));
        self::assertSame('/notes/{id}/images/{id}', VisitTracker::normalizePath('/notes/12/images/3'));
        self::assertSame('/g/{code}', VisitTracker::normalizePath('/g/abcdefabcdef123456'));
        self::assertSame('/letters/{code}', VisitTracker::normalizePath('/letters/L7K2M9'));
        self::assertSame('/library', VisitTracker::normalizePath('/library'));
        self::assertSame('/', VisitTracker::normalizePath('/'));
        self::assertSame('facebook.com', VisitTracker::referrerHost('https://www.facebook.com/x?y=1', 'smartcircle.gt.tc'));
        self::assertNull(VisitTracker::referrerHost('https://smartcircle.gt.tc/about', 'smartcircle.gt.tc'));
        self::assertNull(VisitTracker::referrerHost('', 'smartcircle.gt.tc'));
        self::assertTrue(VisitTracker::validVisitorId(VisitTracker::newVisitorId()));
        self::assertFalse(VisitTracker::validVisitorId('../../etc'));
        self::assertSame('35 s', ActivityReportService::duration(35.4));
        self::assertSame('4 min 10 s', ActivityReportService::duration(250));
        self::assertSame('1 h 5 min', ActivityReportService::duration(3900));
        self::assertSame('—', ActivityReportService::duration(null));
    }

    public function testSignatureInkIsBrandBlueAndTransparent(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD not installed');
        }
        $img = imagecreatetruecolor(400, 160);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 240, 238, 230)); // slightly grey paper
        imagesetthickness($img, 6);
        imageline($img, 40, 120, 360, 40, (int) imagecolorallocate($img, 10, 10, 10));
        ob_start();
        imagepng($img);
        $png = SignatureInk::brand((string) ob_get_clean());
        self::assertNotNull($png);
        $out = imagecreatefromstring((string) $png);
        self::assertLessThan(400, imagesx($out), 'cropped to the ink');
        $corner = imagecolorsforindex($out, imagecolorat($out, 0, 0));
        self::assertSame(127, $corner['alpha'], 'paper becomes transparent');
        $mid = imagecolorsforindex($out, imagecolorat($out, (int) (imagesx($out) / 2), (int) (imagesy($out) / 2)));
        self::assertSame([29, 78, 137], [$mid['red'], $mid['green'], $mid['blue']], 'ink is brand blue');
        self::assertLessThan(40, $mid['alpha']);
        $blank = imagecreatetruecolor(100, 50);
        imagefill($blank, 0, 0, (int) imagecolorallocate($blank, 255, 255, 255));
        ob_start();
        imagepng($blank);
        self::assertNull(SignatureInk::brand((string) ob_get_clean()), 'an empty picture is not a signature');
    }
}
