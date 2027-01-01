<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Community\AskService;
use SmartCircle\Application\Community\DiscussionService;
use SmartCircle\Application\Lessons\WatchService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Csrf;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/**
 * Questions about an exact moment or section, and where a student stopped watching. The first two arrive as JSON from
 * the page or, when the student was offline, later from the device's outbox. Tutors answer them on one page.
 */
final class QuestionController
{
    public function __construct(
        private readonly AskService $asking,
        private readonly DiscussionService $discussion,
        private readonly WatchService $watch,
        private readonly Context $context,
        private readonly Session $session,
        private readonly Csrf $csrf,
        private readonly View $view,
    ) {
    }

    private function uid(): int
    {
        return (int) $this->context->userId();
    }

    private function name(): string
    {
        return (string) ($this->context->user()['full_name'] ?? '');
    }

    public function ask(Request $request): Response
    {
        $r = $this->asking->ask($this->uid(), (string) $this->context->role(), $this->name(), $request->json());

        return Response::json($r, $r['ok'] ? 200 : 422);
    }

    public function progress(Request $request): Response
    {
        $id = (int) $request->param('id');
        $lesson = $this->discussion->lessonFor($id, $this->uid(), (string) $this->context->role());
        if ($lesson === null) {
            return Response::json(['ok' => false, 'error' => 'This lesson is not open to you.'], 422);
        }
        $in = $request->json();
        $at = static fn (string $k): int => is_numeric($in[$k] ?? null) ? (int) $in[$k] : 0;
        $this->watch->progress($this->uid(), $id, (int) $lesson['duration_ms'], $at('position'), $at('furthest'));

        return Response::json(['ok' => true]);
    }

    /** A page opened from the device's offline copy has an old form token; the outbox asks for the present one here. */
    public function token(Request $request): Response
    {
        return Response::json(['token' => $this->csrf->token(), 'user' => $this->uid()])->withHeader('Cache-Control', 'no-store');
    }

    /* ---------- Tutors ---------- */

    public function index(Request $request): Response
    {
        return $this->page($request->query('all') === '1');
    }

    public function reply(Request $request): Response
    {
        $id = (int) $request->param('id');
        $r = $this->discussion->answer($id, $this->uid(), (string) $this->context->role(), $this->name(), $request->input('body'), $this->context->canTeach(...));
        if ($r['error'] !== '') {
            return $this->page(true, [$id => ['error' => $r['error'], 'body' => $request->input('body')]], 422);
        }
        $this->session->flash('success', 'Your answer is under the question, and the student has been told.');

        return Response::redirect('/studio/asked');
    }

    /** @param array<int, array{error: string, body: string}> $failed */
    private function page(bool $all, array $failed = [], int $status = 200): Response
    {
        return Response::html($this->view->render('studio/asked', [
            'title' => 'Students’ questions',
            'questions' => $this->discussion->questions($this->context->canTeach(...), $all),
            'all' => $all,
            'failed' => $failed,
            'names' => Subjects::NAMES,
        ]), $status);
    }
}
