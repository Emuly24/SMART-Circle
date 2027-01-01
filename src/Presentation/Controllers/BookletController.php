<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Booklets\BookletService;
use SmartCircle\Application\Library\LibraryService;
use SmartCircle\Application\Notes\NoteService;
use SmartCircle\Application\Reviews\NoteReviewService;
use SmartCircle\Application\Settings\SettingsService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\BookletPdf;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Features;
use SmartCircle\Support\QrCode;
use SmartCircle\Support\Subjects;

/**
 * Notes as a booklet, to print or to download. Who may open one is decided where it is decided for the notes: by
 * LibraryService for everyone, and by NoteService (honesty rule, exercises in between) for students.
 */
final class BookletController
{
    private const HOME = 'https://smartcircle.gt.tc';

    public function __construct(
        private readonly BookletService $booklets,
        private readonly LibraryService $library,
        private readonly NoteService $notes,
        private readonly NoteReviewService $reviews,
        private readonly SettingsService $settings,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly Features $features,
        private readonly string $appUrl,
        private readonly string $publicDir,
    ) {
    }

    /* ---------- Everyone: notes in the free library ---------- */

    public function libraryPrint(Request $request): Response
    {
        return $this->page($this->libraryNote($request), '/library/notes/' . (int) $request->param('id'));
    }

    public function libraryPdf(Request $request): Response
    {
        return $this->file($request, $this->libraryNote($request), '/library/notes/' . (int) $request->param('id'), '/print');
    }

    /* ---------- Students: once every exercise in the notes is done ---------- */

    public function studentPrint(Request $request): Response
    {
        $note = $this->studentNote($request);

        return $note === null ? $this->notYet($request) : $this->page($note, '/notes/' . $note['id']);
    }

    public function studentPdf(Request $request): Response
    {
        $note = $this->studentNote($request);

        return $note === null ? $this->notYet($request) : $this->file($request, $note, '/notes/' . $note['id'], '/booklet');
    }

    /* ---------- Tutor and team ---------- */

    public function studioPrint(Request $request): Response
    {
        return $this->page($this->studioNote($request), '/studio/notes/' . (int) $request->param('id'));
    }

    public function studioPdf(Request $request): Response
    {
        $note = $this->studioNote($request);

        return $this->pdfAllowed() ? $this->send($this->make($note, $this->html($note, '/studio/notes/' . $note['id']), '/studio/notes/' . $note['id'])['data'], $note)
            : Response::redirect('/studio/notes/' . $note['id'] . '/booklet');
    }

    public function save(Request $request): Response
    {
        $note = $this->studioNote($request);
        $errors = $this->booklets->save((int) $note['id'], [
            'summary' => $request->input('summary'), 'objectives' => $request->input('objectives'), 'dedication' => $request->input('dedication'), 'authors' => $request->input('authors'),
        ], (int) $this->context->userId());
        $this->session->flash(...($errors === [] ? ['success', 'Booklet saved.'] : ['error', 'Not saved. ' . implode(' ', $errors)]));

        return Response::redirect('/studio/notes/' . $note['id'] . ($request->input('publish') === '1' ? '?publish=1' : '') . '#booklet');
    }

    public function skip(Request $request): Response
    {
        $note = $this->studioNote($request);
        $this->booklets->skip((int) $note['id'], $request->input('item'), (int) $this->context->userId());

        return Response::redirect('/studio/notes/' . $note['id'] . ($request->input('publish') === '1' ? '?publish=1' : '') . '#booklet');
    }

    /** Throws the kept PDF away: the next reader gets a new one. */
    public function again(Request $request): Response
    {
        $note = $this->studioNote($request);
        $this->booklets->forget((int) $note['id']);
        $this->session->flash('success', 'The booklet will be made again for the next reader.');

        return Response::redirect('/studio/notes/' . $note['id'] . '#booklet');
    }

    /* ---------- The booklet ---------- */

    /** @return array<string, mixed> */
    private function libraryNote(Request $request): array
    {
        return ($this->library->note((int) $request->param('id')) ?? throw new HttpException(404)) + ['audience' => 'public'];
    }

    /** @return array<string, mixed>|null null: not open yet, or an exercise in it is not done */
    private function studentNote(Request $request): ?array
    {
        $r = $this->notes->read((int) $request->param('id'), (int) $this->context->userId()) ?? throw new HttpException(404);

        return $r['locked'] || $r['hidden'] > 0 ? null : ['blocks' => self::readable($r['blocks']), 'audience' => 'students'] + $r['note'];
    }

    /** @return array<string, mixed> */
    private function studioNote(Request $request): array
    {
        $note = $this->notes->find((int) $request->param('id')) ?? throw new HttpException(404);

        return ['blocks' => self::readable($this->notes->blocksForEditor((int) $note['id'])), 'audience' => (int) $note['in_library'] === 1 ? 'public' : 'students'] + $note;
    }

    /** @param list<array<string, mixed>> $blocks @return list<array<string, mixed>> */
    private static function readable(array $blocks): array
    {
        return array_values(array_filter($blocks, static fn (array $b): bool => $b['type'] !== 'checkpoint'));
    }

    private function notYet(Request $request): Response
    {
        $this->session->flash('info', 'The booklet opens when you have finished these notes.');

        return Response::redirect('/notes/' . (int) $request->param('id'));
    }

    private function pdfAllowed(): bool
    {
        return $this->features->on('pdf_booklets') && BookletPdf::available();
    }

    /** @param array<string, mixed> $note */
    private function html(array $note, string $base): string
    {
        $home = $this->home();
        $qr = $this->features->on('booklet_qr') ? QrCode::path($home . '/') : null;

        return $this->view->render('booklet/booklet', [
            'note' => $note, 'blocks' => $note['blocks'], 'names' => Subjects::NAMES, 'details' => $this->booklets->details($note, $note['blocks']),
            'forStudents' => $note['audience'] === 'students', 'imageBase' => $base . '/images/', 'siteUrl' => $home, 'site' => self::words($home),
            'qr' => $qr, 'qrSize' => $qr === null ? 0 : count(QrCode::matrix($home . '/')), 'whatsapp' => $this->settings->community(),
            'approval' => $this->reviews->approval((int) $note['id']),
        ], null);
    }

    /** @param array<string, mixed> $note */
    private function page(array $note, string $base): Response
    {
        return Response::html($this->view->render('layouts/booklet', [
            'title' => (string) $note['title'], 'content' => $this->html($note, $base), 'back' => $base,
            'pdf' => $this->pdfAllowed() ? $base . '/booklet.pdf' : null,
        ], null));
    }

    /** @param array<string, mixed> $note */
    private function file(Request $request, array $note, string $base, string $print): Response
    {
        if (!$this->pdfAllowed()) {
            return Response::redirect($base . $print);
        }
        $html = $this->html($note, $base);
        // The addresses of files carry the time they were put on the server: that alone does not change a booklet.
        $same = BookletPdf::VERSION . preg_replace('/\?v=\d+/', '', $html);
        $pdf = $this->booklets->pdf((int) $note['id'], (string) $note['audience'], $same, fn (): array => $this->make($note, $html, $base), $request->ip());
        if ($pdf === null) {
            $this->session->flash('info', 'Many booklets are being made right now. You can print this one, or try the download again in a few minutes.');

            return Response::redirect($base . $print);
        }
        $shared = $note['audience'] === 'public' && $this->features->on('pdf_booklets_edge');
        $tag = '"' . $pdf['version'] . '"';
        $known = in_array($tag, array_map(static fn (string $t): string => (string) preg_replace('/^W\//', '', trim($t)), explode(',', $request->header('If-None-Match'))), true);

        return ($known ? new Response('', 304) : $this->named(Response::files([$pdf['path']], 'application/pdf', (int) filesize($pdf['path'])), $note))
            ->withHeader('ETag', $tag)->withHeader('Cache-Control', $shared ? 'public, max-age=600, s-maxage=86400, stale-while-revalidate=86400' : 'private, no-cache');
    }

    /** @param array<string, mixed> $note @return array{data: string, pages: int} */
    private function make(array $note, string $html, string $base): array
    {
        $pictures = [];
        foreach ($note['blocks'] as $b) {
            if ($b['type'] === 'image') {
                $pictures[$base . '/images/' . $b['id']] = $note['audience'] === 'public' && str_starts_with($base, '/library')
                    ? ($this->library->image((int) $note['id'], (int) $b['id'])['path'] ?? null)
                    : $this->notes->imagePath((int) $note['id'], (int) $b['id'], null, true); // already decided: these are the parts this reader may see
            }
        }
        $find = fn (string $src): ?string => match (true) {
            isset($pictures[$src]) => $pictures[$src],
            preg_match('#^/assets/((?:[\w-]+/)+[\w-]+\.svg)(\?|$)#', $src, $m) === 1 => $this->publicDir . '/assets/' . $m[1],
            preg_match('#^/reviews/(\d+)/signature$#', $src, $m) === 1 => $this->reviews->approvalSignature((int) $m[1])['path'] ?? null,
            default => null,
        };

        return BookletPdf::make($html, $find, $this->home(), (string) $note['title'], $this->booklets->details($note, [])['authors'] . ', SMART Circle',
            (Subjects::NAMES[$note['subject']] ?? '') . ', Form ' . $note['form'] . ': ' . $note['topic_title']);
    }

    /** @param array<string, mixed> $note */
    private function send(string $pdf, array $note): Response
    {
        return $this->named(new Response($pdf, 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']), $note);
    }

    /** @param array<string, mixed> $note */
    private function named(Response $r, array $note): Response
    {
        $name = trim((string) preg_replace('/[^A-Za-z0-9 _-]+/', '', (string) $note['title'])) ?: 'Booklet';

        return $r->withHeader('Content-Disposition', 'attachment; filename="SMART Circle - ' . $name . '.pdf"');
    }

    private function home(): string
    {
        return rtrim($this->appUrl, '/') ?: self::HOME;
    }

    private static function words(string $url): string
    {
        return (string) preg_replace('#^https?://#', '', $url);
    }
}
