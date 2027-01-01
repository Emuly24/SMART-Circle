<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Actions\TutorActionNotifier;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;

/** What waits for the tutor: the queue page, and the links in the emails. */
final class TutorActionController
{
    public function __construct(
        private readonly TutorActionNotifier $actions,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        #[\SensitiveParameter] private readonly string $timerKey = '',
        /** @var (\Closure(): mixed)|null sends the emails that are due */
        private readonly ?\Closure $send = null,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('studio/actions', ['title' => 'Waiting for you', 'types' => TutorActionNotifier::TYPES] + $this->actions->page()));
    }

    public function done(Request $request): Response
    {
        $this->actions->done((int) $request->param('id'), (int) $this->context->userId());

        return $this->back($request, 'Marked as done.');
    }

    public function allDone(Request $request): Response
    {
        $n = $this->actions->allDone((int) $this->context->userId());

        return $this->back($request, $n . ' marked as done.');
    }

    public function mute(Request $request): Response
    {
        $on = $request->input('on') !== '0';
        if (!$this->actions->mute($request->input('type'), $on, (int) $this->context->userId())) {
            throw new HttpException(404);
        }

        return $this->back($request, $on ? 'Paused for 24 hours.' : 'On again.');
    }

    public function urgent(Request $request): Response
    {
        $this->actions->setUrgent(array_map('strval', $request->inputList('urgent')), (int) $this->context->userId());

        return $this->back($request, 'Saved.');
    }

    /** A link in an email: to the exact page, which asks for the login as always. */
    public function go(Request $request): Response
    {
        return Response::redirect($this->actions->target($request->query('k')) ?? '/studio/actions');
    }

    /** Called by a timer outside the site (docs/upgrades.md): signed, and it only does what a page visit would do. */
    public function timer(Request $request): Response
    {
        if (!TutorActionNotifier::signedCall($this->timerKey, $request->header('X-Actions-Time'), $request->header('X-Actions-Signature'), time())) {
            throw new HttpException(403);
        }
        $n = $this->actions->run();
        if ($this->send !== null) {
            ($this->send)();
        }

        return Response::json(['emailed' => $n]);
    }

    private function back(Request $request, string $done): Response
    {
        $this->session->flash('success', $done);

        return Response::redirect($request->input('from') === 'dashboard' ? '/dashboard' : '/studio/actions');
    }
}
