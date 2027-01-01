<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Community\CorrectionService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/** "I think something is wrong here": a student says so under a lesson or notes; a tutor answers in the studio. */
final class CorrectionController
{
    public function __construct(
        private readonly CorrectionService $corrections,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    public function send(Request $request): Response
    {
        $kind = str_starts_with($request->path, '/notes/') ? 'note' : 'lesson';
        $id = (int) $request->param('id');
        $error = $this->corrections->send($kind, $id, (int) $this->context->userId(), (string) ($this->context->user()['full_name'] ?? ''), $request->allInput());
        if ($error !== '') {
            $this->session->set('correction_unsent', ['place' => $kind . ':' . $id, 'body' => mb_substr($request->input('body'), 0, 1000), 'time' => mb_substr($request->input('time'), 0, 6), 'error' => $error]);
        } else {
            $this->session->flash('success', 'Thank you for looking closely. We will check it and answer you here.');
        }

        return Response::redirect('/' . $kind . 's/' . $id . '#corrections');
    }

    /** What could not be sent, to show in the form again, once. @return array{place: string, body: string, time: string, error: string}|null */
    public static function takeUnsent(Session $session, string $kind, int $id): ?array
    {
        $u = $session->get('correction_unsent');
        if (!is_array($u) || ($u['place'] ?? '') !== $kind . ':' . $id) {
            return null;
        }
        $session->forget('correction_unsent');

        return $u;
    }

    /* ---------- Tutors ---------- */

    public function index(Request $request): Response
    {
        return $this->page($request->query('all') === '1');
    }

    public function answer(Request $request): Response
    {
        $id = (int) $request->param('id');
        $error = $this->corrections->answer($id, $request->input('decision'), $request->input('reply'), (int) $this->context->userId(), $this->context->canTeach(...));
        if ($error !== '') {
            return $this->page(true, [$id => ['error' => $error, 'reply' => $request->input('reply')]], 422);
        }
        $this->session->flash('success', 'Answered. The student has been told.');

        return Response::redirect('/studio/corrections');
    }

    /** @param array<int, array{error: string, reply: string}> $failed */
    private function page(bool $all, array $failed = [], int $status = 200): Response
    {
        if (!$this->corrections->ready()) {
            throw new HttpException(404);
        }

        return Response::html($this->view->render('studio/corrections', [
            'title' => 'Something may be wrong',
            'rows' => $this->corrections->waiting($this->context->canTeach(...), $all),
            'all' => $all,
            'failed' => $failed,
            'names' => Subjects::NAMES,
        ]), $status);
    }
}
