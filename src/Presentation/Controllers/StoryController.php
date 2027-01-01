<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Settings\SettingsService;
use SmartCircle\Application\Story\Cast;
use SmartCircle\Application\Story\Scenes;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\View\BookletPdf;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Features;
use SmartCircle\Support\QrCode;

/** The story of SMART Circle: the tour, the short film for new students and parents, and the map on one page. */
final class StoryController
{
    /** Films that tools/build_videos.sh made, offered when the file is there: name => [file, label en, label ny] */
    private const FILMS = [
        'tour' => [['tour/smartcircle-tour-16x9.mp4', 'Wide, for a computer or projector', 'Yotambalala, ya kompyuta'], ['tour/smartcircle-tour-9x16.mp4', 'Tall, for WhatsApp', 'Yaitali, ya WhatsApp']],
        'join' => [['reel/smartcircle-join-9x16.mp4', 'Tall, for WhatsApp status', 'Yaitali, ya WhatsApp status'], ['reel/smartcircle-join-1x1.mp4', 'Square, for posts', 'Yofanana mbali zonse']],
    ];

    public function __construct(
        private readonly SettingsService $settings,
        private readonly Features $features,
        private readonly View $view,
        private readonly string $siteUrl,
        private readonly string $publicDir,
        private readonly string $cacheDir,
    ) {
    }

    public function tour(Request $request): Response
    {
        return $this->page($request, 'tour', ['title' => 'See how it works', 'description' => 'Follow Alice, Tadala and the people around them through SMART Circle: from applying, to lessons that work offline, to life after Form 4.'], 'tour_cartoon');
    }

    public function join(Request $request): Response
    {
        return $this->page($request, 'join', ['title' => 'Join SMART Circle', 'description' => 'Free lessons for Form 1–4 students in Malawi, in under a minute: how to join, and what parents should know.'], 'join_cartoon');
    }

    /** The whole chain on one page, to print. */
    public function map(Request $request): Response
    {
        return Response::html($this->view->render('layouts/booklet', ['title' => 'The SMART Circle map', 'content' => $this->mapHtml(), 'back' => '/tour', 'pdf' => BookletPdf::available() ? '/tour/map.pdf' : null], null));
    }

    public function mapPdf(Request $request): Response
    {
        if (!BookletPdf::available()) {
            return Response::redirect('/tour/map');
        }
        $html = $this->mapHtml();
        $file = $this->cacheDir . '/map-' . substr(hash('sha256', BookletPdf::VERSION . $this->home() . $html), 0, 16) . '.pdf';
        $data = is_file($file) ? (string) file_get_contents($file) : '';
        if ($data === '') {
            $find = fn (string $src): ?string => preg_match('#^/assets/((?:[\w-]+/)+[\w-]+\.svg)(\?|$)#', $src, $m) === 1 ? $this->publicDir . '/assets/' . $m[1] : null;
            $data = BookletPdf::make($html, $find, $this->home(), 'The SMART Circle map', 'SMART Circle', 'How everything fits together')['data'];
            is_dir($this->cacheDir) || @mkdir($this->cacheDir, 0755, true);
            @file_put_contents($file, $data, LOCK_EX);
        }

        return (new Response($data, 200, ['Content-Type' => 'application/pdf']))->withHeader('Content-Disposition', 'attachment; filename="SMART Circle map.pdf"');
    }

    /** @param array<string, string> $head */
    private function page(Request $request, string $name, array $head, string $moving): Response
    {
        $lang = $request->query('lang') === 'ny' ? 'ny' : 'en';
        $films = [];
        foreach ($this->features->on('cartoon_video_files') ? self::FILMS[$name] : [] as [$file, $en, $ny]) {
            $path = $this->publicDir . '/media/' . $file;
            if (is_file($path)) {
                $films[] = ['href' => '/media/' . $file, 'label' => $lang === 'ny' ? $ny : $en, 'mb' => max(.1, round((int) filesize($path) / 1048576, 1))];
            }
        }

        return Response::html($this->view->render('story/' . $name, $head + [
            'lang' => $lang, 'moving' => $this->features->on($moving), 'people' => $this->features->on('character_system'), 'films' => $films,
            'whatsapp' => $this->settings->tutorWhatsappLink($lang === 'ny' ? 'Moni, ndikufuna kudziwa za SMART Circle.' : 'Hello, I would like to know more about SMART Circle.'),
            'qr' => QrCode::path($this->home() . '/join'), 'qrSize' => count(QrCode::matrix($this->home() . '/join')),
            'site' => (string) preg_replace('#^https?://#', '', $this->home()), 'joinOn' => $this->features->on('join_page'), 'tourOn' => $this->features->on('tour_page'),
        ]));
    }

    private function mapHtml(): string
    {
        $rows = [];
        foreach (Scenes::byChapter() as $key => $scenes) {
            $who = array_unique(array_merge(...array_map(static fn (array $s): array => array_column($s['people'], 0), array_values($scenes))));
            $cards = array_map(static fn (array $s): string => implode(' ', array_slice(Scenes::CARDS[$s['out']], 0, 1)), array_values($scenes));
            $rows[] = ['title' => Scenes::CHAPTERS[$key][0], 'who' => implode(', ', array_map(static fn (string $p): string => Cast::PEOPLE[$p]['name'], $who)), 'cards' => implode(' → ', array_unique($cards))];
        }

        return $this->view->render('story/map', ['rows' => $rows], null);
    }

    private function home(): string
    {
        return rtrim($this->siteUrl, '/');
    }
}
