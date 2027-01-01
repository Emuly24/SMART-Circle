<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Settings\SettingsService;
use SmartCircle\Application\Writing\WritingService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/** The writing studio: guides and the writer for everyone, private drafts and sent pieces for students, answers by teachers of English. */
final class WritingController
{
    public function __construct(
        private readonly WritingService $writing,
        private readonly SettingsService $settings,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly string $siteUrl,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('writing/index', [
            'title' => 'Writing studio',
            'kinds' => $this->writing->kinds(),
            'student' => $this->student(),
            'teaches' => $this->teaches(),
            'sent' => $this->student() ? $this->writing->sent((int) $this->context->userId()) : [],
        ]));
    }

    public function kind(Request $request): Response
    {
        $g = $this->guide($request);

        return Response::html($this->view->render('writing/kind', ['title' => $g['name'] . ': how to write one', 'g' => $g]));
    }

    public function write(Request $request): Response
    {
        $g = $this->guide($request);

        return Response::html($this->view->render('writing/write', [
            'title' => 'Write: ' . $g['name'],
            'g' => $g,
            'student' => $this->student(),
            'whatsapp' => $g['fill'] !== '' && !$this->context->isGuest() ? $this->settings->tutorWhatsappLink() : null,
            'site' => $this->siteUrl,
            'subjects' => Subjects::NAMES,
        ]));
    }

    /* ---------- A student's own ---------- */

    public function drafts(Request $request): Response
    {
        return Response::json($this->writing->mine((int) $this->context->userId()))->withHeader('Cache-Control', 'private, no-store');
    }

    public function saveDraft(Request $request): Response
    {
        return self::answer($this->writing->saveDraft((int) $this->context->userId(), $request->json()));
    }

    public function deleteDraft(Request $request): Response
    {
        return self::answer($this->writing->deleteDraft((int) $this->context->userId(), $request->json()['uid'] ?? null) ? ['ok' => true] : ['error' => 'Not found.']);
    }

    public function send(Request $request): Response
    {
        return self::answer($this->writing->send((int) $this->context->userId(), (string) ($this->context->user()['full_name'] ?? ''), $request->json()));
    }

    public function sent(Request $request): Response
    {
        return $this->sentPage($request, '', '');
    }

    public function askRecheck(Request $request): Response
    {
        $reason = $request->input('reason');
        $error = $this->writing->askRecheck((int) $request->param('id'), (int) $this->context->userId(), $reason);
        if ($error !== '') {
            return $this->sentPage($request, $error, $reason);
        }
        $this->session->flash('success', 'Sent. Your teacher will look again and reply.');

        return Response::redirect('/english/writing/sent/' . (int) $request->param('id'));
    }

    private function sentPage(Request $request, string $error, string $reason): Response
    {
        $p = $this->writing->piece((int) $request->param('id'), (int) $this->context->userId()) ?? throw new HttpException(404);

        return Response::html($this->view->render('writing/sent', [
            'title' => $p['title'] !== '' ? $p['title'] : $p['guide']['name'], 'p' => $p, 'mayAsk' => WritingService::mayAskRecheck($p), 'error' => $error, 'reason' => $reason,
        ]), $error === '' ? 200 : 422);
    }

    /* ---------- Teachers of English ---------- */

    public function read(Request $request): Response
    {
        return $this->markPage($request, [], []);
    }

    public function mark(Request $request): Response
    {
        $this->mayMark();
        $in = $request->allInput();
        $errors = $this->writing->mark((int) $request->param('id'), $in, (int) $this->context->userId());
        if ($errors !== []) {
            return $this->markPage($request, $errors, $in);
        }
        $this->session->flash('success', 'Sent to the student.');

        return Response::redirect('/studio/marking');
    }

    public function decideRecheck(Request $request): Response
    {
        $this->mayMark();
        $in = $request->allInput();
        $errors = $this->writing->decideRecheck((int) $request->param('id'), is_array($in['marks'] ?? null) ? $in['marks'] : [], $request->input('reply'), (int) $this->context->userId());
        if ($errors !== []) {
            return $this->markPage($request, $errors, $in);
        }
        $this->session->flash('success', 'Reply sent to the student.');

        return Response::redirect('/studio/rechecks');
    }

    /** @param array<string, string> $errors @param array<string, mixed> $old */
    private function markPage(Request $request, array $errors, array $old): Response
    {
        $this->mayMark();
        $p = $this->writing->piece((int) $request->param('id')) ?? throw new HttpException(404);

        return Response::html($this->view->render('writing/mark', ['title' => $p['guide']['name'] . ': ' . $p['full_name'], 'p' => $p, 'errors' => $errors, 'old' => $old]), $errors === [] ? 200 : 422);
    }

    /* ---------- */

    private function student(): bool
    {
        return $this->context->role() === 'student';
    }

    private function teaches(): bool
    {
        return in_array($this->context->role(), ['tutor', 'team'], true) && $this->context->canTeach('english');
    }

    private function mayMark(): void
    {
        if (!$this->teaches()) {
            throw new HttpException(403);
        }
    }

    /** @return array<string, mixed> */
    private function guide(Request $request): array
    {
        return $this->writing->kind($request->param('kind')) ?? throw new HttpException(404);
    }

    /** @param array<string, mixed> $r */
    private static function answer(array $r): Response
    {
        return Response::json($r, isset($r['error']) ? 422 : 200);
    }
}
