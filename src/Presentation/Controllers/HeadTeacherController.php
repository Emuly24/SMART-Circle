<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Partners\HeadTeacherService;
use SmartCircle\Application\Partners\SchoolProgressService;
use SmartCircle\Application\Partners\SchoolService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\BookletPdf;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Malawi;
use SmartCircle\Support\Subjects;

/** The school summary (head teachers: their own school; the tutor: any school) and the tutor's page of head teachers. */
final class HeadTeacherController
{
    private const SHOWN_CODE = 'head_teacher_code';

    public function __construct(
        private readonly HeadTeacherService $heads,
        private readonly SchoolService $schools,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly string $siteUrl,
        private readonly string $publicDir,
    ) {
    }

    /* ---------- The summary ---------- */

    /** What the head teacher's dashboard shows. @return array<string, mixed>|null */
    public function dashboard(): ?array
    {
        $school = $this->context->schoolId();
        $o = $school === null ? null : $this->heads->overview($school);
        if ($o === null) {
            return null;
        }
        $message = HeadTeacherService::staffMessage((string) $o['school']['name'], $o['students'], $o['needs'], $this->home());

        return $o + ['names' => Subjects::NAMES, 'min' => SchoolProgressService::MIN_STUDENTS, 'message' => $message, 'whatsapp' => 'https://wa.me/?text=' . rawurlencode($message)];
    }

    public function summary(Request $request): Response
    {
        [$id, $base, $back] = $this->scope($request);

        return Response::html($this->view->render('layouts/booklet', [
            'title' => 'School summary', 'content' => $this->html($this->overview($id)), 'back' => $back,
            'pdf' => BookletPdf::available() ? $base . '.pdf' : null,
        ], null));
    }

    public function pdf(Request $request): Response
    {
        [$id, $base] = $this->scope($request);
        $o = $this->overview($id);
        if (!BookletPdf::available() || !$this->heads->allowPdf((int) $this->context->userId(), $id, $request->ip())) {
            return Response::redirect($base);
        }
        $find = fn (string $src): ?string => preg_match('#^/assets/((?:[\w-]+/)+[\w-]+\.svg)(\?|$)#', $src, $m) === 1 ? $this->publicDir . '/assets/' . $m[1] : null;
        $pdf = BookletPdf::make($this->html($o), $find, $this->home(), (string) $o['school']['name'], 'SMART Circle', 'School summary, ' . date('j F Y'));
        $name = trim((string) preg_replace('/[^A-Za-z0-9 _-]+/', '', (string) $o['school']['name'])) ?: 'School';

        return (new Response($pdf['data'], 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']))
            ->withHeader('Content-Disposition', 'attachment; filename="SMART Circle - ' . $name . ' ' . date('Y-m-d') . '.pdf"');
    }

    /** @return array{0: int, 1: string, 2: string} school, address of the summary, where "Back" goes */
    private function scope(Request $request): array
    {
        if ($this->context->isAdmin()) {
            $id = (int) $request->param('school');

            return [$id, '/studio/schools/' . $id . '/report', '/studio/schools/' . $id];
        }

        return [(int) $this->context->schoolId(), '/school/summary', '/dashboard'];
    }

    /** @return array<string, mixed> */
    private function overview(int $schoolId): array
    {
        return $this->heads->overview($schoolId) ?? throw new HttpException(404);
    }

    /** @param array<string, mixed> $o */
    private function html(array $o): string
    {
        return $this->view->render('booklet/school', $o + ['names' => Subjects::NAMES, 'min' => SchoolProgressService::MIN_STUDENTS], null);
    }

    private function home(): string
    {
        return rtrim($this->siteUrl, '/');
    }

    /* ---------- The tutor: accounts of head teachers ---------- */

    public function index(Request $request): Response
    {
        return $this->indexPage([], []);
    }

    public function invite(Request $request): Response
    {
        $in = [];
        foreach (['full_name', 'phone', 'email', 'school_name', 'district'] as $f) {
            $in[$f] = $request->input($f);
        }
        $r = $this->heads->invite($in, (int) $this->context->userId(), $request->ip());
        if ($r['errors'] !== []) {
            return $this->indexPage($r['errors'], $in, 422);
        }
        $this->session->set(self::SHOWN_CODE, ['id' => $r['user_id'], 'code' => $r['code']]);

        return Response::redirect('/studio/head-teachers');
    }

    public function newCode(Request $request): Response
    {
        $id = (int) $request->param('id');
        $code = $this->heads->issueCode($id, (int) $this->context->userId(), $request->ip()) ?? throw new HttpException(404);
        $this->session->set(self::SHOWN_CODE, ['id' => $id, 'code' => $code]);

        return Response::redirect('/studio/head-teachers');
    }

    public function setStatus(Request $request): Response
    {
        $id = (int) $request->param('id');
        $this->heads->find($id) ?? throw new HttpException(404);
        $active = $request->input('status') === 'active';
        $this->heads->setActive($id, $active, (int) $this->context->userId(), $request->ip());
        $this->session->flash('info', $active ? 'Account enabled.' : 'Account disabled. They can no longer log in.');

        return Response::redirect('/studio/head-teachers');
    }

    /** @param array<string, string> $errors @param array<string, mixed> $old */
    private function indexPage(array $errors, array $old, int $status = 200): Response
    {
        $shown = $this->session->get(self::SHOWN_CODE); // shown once; a new one can always be made
        $this->session->forget(self::SHOWN_CODE);

        return Response::html($this->view->render('studio/head-teachers', [
            'title' => 'Head teachers', 'heads' => $this->heads->all(), 'schools' => $this->schools->allSchools(), 'districts' => Malawi::DISTRICTS,
            'shown' => is_array($shown) ? ($this->heads->find((int) $shown['id']) ?? []) + ['code' => (string) $shown['code']] : null,
            'site' => $this->home(), 'errors' => $errors, 'old' => $old,
        ]), $status);
    }
}
