<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Members\MemberRemovalService;
use SmartCircle\Application\Moderation\ModerationService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;

/** The admin removes messages and members, and can put them back. */
final class ModerationController
{
    public const ROLES = ['student' => 'Student', 'alumni' => 'Alumnus', 'partner' => 'Partner teacher', 'team' => 'Team tutor', 'head_teacher' => 'Head teacher'];

    public function __construct(
        private readonly ModerationService $moderation,
        private readonly MemberRemovalService $members,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('studio/moderation/index', [
            'title' => 'Removed messages and members',
            'log' => $this->moderation->log(),
            'members' => $this->members->removed(),
            'types' => ModerationService::TYPES,
            'roles' => self::ROLES,
        ]));
    }

    public function removeMessage(Request $request): Response
    {
        $r = $this->moderation->remove($request->input('type'), (int) $request->input('id'), $request->input('reason'), (int) $this->context->userId(), $request->ip());
        if ($r['link'] === '') {
            throw new HttpException(404);
        }
        $this->session->flash(...($r['error'] === '' ? ['success', 'Removed. Everyone now sees that you removed it; you can put it back from Community > Removed.'] : ['error', $r['error']]));

        return Response::redirect($r['link']);
    }

    public function restoreMessage(Request $request): Response
    {
        $r = $this->moderation->restore((int) $request->param('id'), (int) $this->context->userId(), $request->ip());
        $this->session->flash(...($r['error'] === '' ? ['success', 'The message is back where it was.'] : ['error', $r['error']]));

        return Response::redirect('/studio/moderation');
    }

    public function confirmRemoval(Request $request): Response
    {
        return $this->removalPage((int) $request->param('id'), [], '');
    }

    public function removeMember(Request $request): Response
    {
        $id = (int) $request->param('id');
        $reason = $request->input('reason');
        $errors = $this->members->remove($id, $request->input('name'), $reason, (int) $this->context->userId(), $request->ip());
        if ($errors !== []) {
            return $this->removalPage($id, $errors, $reason, 422);
        }
        $this->session->flash('success', 'The account is closed and the name is hidden. You can undo it here.');

        return Response::redirect('/studio/moderation#members');
    }

    public function restoreMember(Request $request): Response
    {
        $error = $this->members->restore((int) $request->param('id'), (int) $this->context->userId(), $request->ip());
        $this->session->flash(...($error === '' ? ['success', 'The account is open again, with the same phone number and password.'] : ['error', $error]));

        return Response::redirect('/studio/moderation#members');
    }

    public function confirmErase(Request $request): Response
    {
        return $this->erasePage((int) $request->param('id'), []);
    }

    public function eraseMember(Request $request): Response
    {
        $id = (int) $request->param('id');
        $errors = $this->members->erase($id, $request->input('words'), $request->input('understood') === '1', (int) $this->context->userId(), $request->ip());
        if ($errors !== []) {
            return $this->erasePage($id, $errors, 422);
        }
        $this->session->flash('success', 'Erased for good.');

        return Response::redirect('/studio/moderation#members');
    }

    /** @param array<string, string> $errors */
    private function removalPage(int $id, array $errors, string $reason, int $status = 200): Response
    {
        $m = $this->members->find($id);
        if ($m === null || $m['removed']) {
            throw new HttpException(404);
        }

        return Response::html($this->view->render('studio/moderation/remove', [
            'title' => 'Remove a member', 'm' => $m, 'summary' => $this->members->removalSummary($id, (string) $m['role']),
            'role' => self::ROLES[$m['role']] ?? '', 'errors' => $errors, 'reason' => $reason, 'mayErase' => $this->members->mayErase($m),
        ]), $status);
    }

    /** @param array<string, string> $errors */
    private function erasePage(int $id, array $errors, int $status = 200): Response
    {
        $m = $this->members->find($id);
        if ($m === null || !$this->members->mayErase($m)) {
            throw new HttpException(404);
        }

        return Response::html($this->view->render('studio/moderation/erase', [
            'title' => 'Erase for good', 'm' => $m, 'summary' => $this->members->eraseSummary($id),
            'role' => self::ROLES[$m['role']] ?? '', 'errors' => $errors, 'words' => MemberRemovalService::ERASE_WORDS,
        ]), $status);
    }
}
