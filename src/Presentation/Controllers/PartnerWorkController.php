<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Partners\ContributionService;
use SmartCircle\Application\Partners\GuestPresenterAgreement;
use SmartCircle\Application\Partners\GuestTeacherService;
use SmartCircle\Application\Partners\PartnerService;
use SmartCircle\Application\Partners\SchoolProgressService;
use SmartCircle\Application\Topics\RequestService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/**
 * A partner teacher's work in their own subjects: the syllabus topics (suggest changes, ask for a lesson), how their
 * students are doing as a group, and invitations to present a lesson.
 */
final class PartnerWorkController
{
    private const FIELDS = ['title', 'code', 'term', 'description', 'sort_order', 'syllabus_ref', 'note'];

    public function __construct(
        private readonly PartnerService $partners,
        private readonly TopicService $topics,
        private readonly ContributionService $contributions,
        private readonly RequestService $requests,
        private readonly SchoolProgressService $progress,
        private readonly GuestTeacherService $guests,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    /* ---------- Syllabus topics ---------- */

    public function topics(Request $request): Response
    {
        [$form, $subject] = $this->formSubject($request->query('form', '1'), $request->query('subject'));

        return $this->topicsPage($form, $subject, [], []);
    }

    public function addTopic(Request $request): Response
    {
        $p = $this->partner();
        $in = $this->fields($request) + ['form' => $request->input('form'), 'subject' => $request->input('subject'), 'parent_id' => $request->input('parent_id')];
        $errors = $this->contributions->suggest($this->uid(), (int) $p['school_id'], (string) $p['school_name'], $p['subject_list'], $in);
        if ($errors !== []) {
            [$form, $subject] = $this->formSubject($in['form'], $in['subject']);

            return $this->topicsPage($form, $subject, $errors, $in, 422);
        }
        $this->session->flash('success', 'Thank you. The tutor will look at your suggestion.');

        return Response::redirect('/partner/topics?form=' . (int) $in['form'] . '&subject=' . $in['subject']);
    }

    public function topic(Request $request): Response
    {
        return $this->topicPage($this->topicOr404($request), [], []);
    }

    public function changeTopic(Request $request): Response
    {
        $p = $this->partner();
        $topic = $this->topicOr404($request);
        $in = $this->fields($request);
        $kind = $request->input('kind') === 'archive' ? 'archive' : 'edit';
        $errors = $this->contributions->suggestChange($this->uid(), (int) $p['school_id'], (string) $p['school_name'], $p['subject_list'], (int) $topic['id'], $kind, $in);
        if ($errors !== []) {
            return $this->topicPage($topic, $errors, $kind === 'edit' ? $in : ['note' => $in['note']], 422);
        }
        $this->session->flash('success', 'Thank you. The topic stays as it is until the tutor has looked at your suggestion.');

        return Response::redirect('/partner/topics?form=' . $topic['form'] . '&subject=' . $topic['subject']);
    }

    public function askLesson(Request $request): Response
    {
        $topic = $this->topicOr404($request);
        $error = $this->requests->askAsTeacher((int) $topic['id'], $this->uid(), (string) ($this->context->user()['full_name'] ?? ''), $this->partner()['subject_list'], $request->input('details'));
        if ($error !== '') {
            return $this->topicPage($topic, ['details' => $error], ['details' => $request->input('details')], 422);
        }
        $this->session->flash('success', 'Asked. You get a notification when the lesson is planned and when it is ready.');

        return Response::redirect('/partner/topics/' . $topic['id']);
    }

    /** @param array<string, string> $errors @param array<string, mixed> $old */
    private function topicsPage(int $form, string $subject, array $errors, array $old, int $status = 200): Response
    {
        $p = $this->partner();
        $pending = $this->contributions->pendingFor((int) $p['school_id']);

        return Response::html($this->view->render('partner/topics', [
            'title' => 'Syllabus topics',
            'form' => $form,
            'subject' => $subject,
            'names' => array_intersect_key(Subjects::NAMES, array_flip($p['subject_list'])),
            'tree' => $this->topics->tree($form, $subject),
            'pending' => $pending,
            'mainTopics' => $this->topics->optionsFor($form, $subject, true),
            'suggestions' => array_values(array_filter($this->contributions->suggestions((int) $p['school_id']),
                static fn (array $g): bool => $g['subject'] === $subject && (int) $g['form'] === $form)),
            'errors' => $errors,
            'old' => $old,
        ]), $status);
    }

    /** @param array<string, mixed> $topic @param array<string, string> $errors @param array<string, mixed> $old */
    private function topicPage(array $topic, array $errors, array $old, int $status = 200): Response
    {
        return Response::html($this->view->render('partner/topic', [
            'title' => (string) $topic['title'],
            't' => $topic,
            'names' => Subjects::NAMES,
            'pending' => $this->contributions->pendingFor((int) $this->partner()['school_id'])[(int) $topic['id']] ?? null,
            'request' => $this->requests->forTopic((int) $topic['id'], $this->uid()),
            'lessons' => $this->topics->lessons((int) $topic['id']),
            'versions' => $this->topics->versions((int) $topic['id']),
            'errors' => $errors,
            'old' => $old,
        ]), $status);
    }

    /* ---------- How students are doing ---------- */

    public function progress(Request $request): Response
    {
        $p = $this->partner();

        return Response::html($this->view->render('partner/progress', [
            'title' => 'How our students are doing',
            'school' => (string) $p['school_name'],
            'names' => Subjects::NAMES,
            'subjects' => $p['subject_list'],
            'min' => SchoolProgressService::MIN_STUDENTS,
        ] + $this->progress->report((int) $p['school_id'], $p['subject_list'])));
    }

    /* ---------- Presenting a lesson as a guest ---------- */

    public function answerInvitation(Request $request): Response
    {
        $accept = $request->input('decision') === 'accept';
        $error = $this->guests->answer((int) $request->param('id'), $this->uid(), (string) ($this->context->user()['full_name'] ?? ''), $accept, $request->input('reply'));
        if ($error !== '') {
            $this->session->flash('error', $error);

            return Response::redirect('/dashboard');
        }
        $this->session->flash('success', $accept ? 'Thank you for teaching! One more step before the board opens.' : 'Thank you for answering. The tutor has been told.');

        return Response::redirect($accept ? '/partner/guest-agreement' : '/dashboard');
    }

    public function agreement(Request $request): Response
    {
        return $this->agreementPage('');
    }

    public function agree(Request $request): Response
    {
        $this->guestOr403();
        $error = $this->guests->agree($this->uid(), $request->input('agree') === '1', $request->ip());

        return $error !== '' ? $this->agreementPage($error, 422) : Response::redirect('/studio/lab');
    }

    private function agreementPage(string $error, int $status = 200): Response
    {
        $this->guestOr403();
        if ($error === '' && !$this->context->needsGuestAgreement()) {
            return Response::redirect('/studio/lab');
        }

        return Response::html($this->view->render('partner/guest_agreement', ['title' => 'Before you record', 'points' => GuestPresenterAgreement::POINTS, 'error' => $error]), $status);
    }

    private function guestOr403(): void
    {
        if (!$this->context->isGuestTeacher()) {
            throw new HttpException(403, 'This page opens when the tutor has invited you to present a lesson.');
        }
    }

    /** The tutor invites a teacher to present, or takes an invitation back. */
    public function invite(Request $request): Response
    {
        $id = (int) $request->param('id');
        $p = $this->partners->find($id) ?? throw new HttpException(404);
        $error = $this->guests->invite($id, $p['subject_list'], (int) $request->input('topic_id'), $request->input('until_day'), $request->input('note'), $this->uid());
        $this->session->flash(...($error === '' ? ['success', 'Invited. You are told when they answer.'] : ['error', $error]));

        return Response::redirect('/studio/partners/' . $id . '#roles');
    }

    public function revoke(Request $request): Response
    {
        $id = (int) $request->param('id');
        $this->guests->revoke((int) $request->param('invitation'), $id, $this->uid());
        $this->session->flash('info', 'Invitation taken back.');

        return Response::redirect('/studio/partners/' . $id . '#roles');
    }

    /* ---------- */

    /** @return array<string, string> */
    private function fields(Request $request): array
    {
        $in = [];
        foreach (self::FIELDS as $f) {
            $in[$f] = $request->input($f);
        }

        return $in;
    }

    /** @return array<string, mixed> */
    private function topicOr404(Request $request): array
    {
        $t = $this->topics->find((int) $request->param('id'));
        if ($t === null || !(bool) $t['is_active']) {
            throw new HttpException(404);
        }
        if (!in_array($t['subject'], $this->partner()['subject_list'], true)) {
            throw new HttpException(403, 'This topic is not in one of your subjects.');
        }

        return $t;
    }

    /** @return array{0: int, 1: string} */
    private function formSubject(string $form, string $subject): array
    {
        $mine = $this->partner()['subject_list'];

        return [max(1, min(4, (int) $form)), in_array($subject, $mine, true) ? $subject : ($mine[0] ?? throw new HttpException(403, 'Your account has no subjects yet. Please contact the tutor.'))];
    }

    /** @return array<string, mixed> */
    private function partner(): array
    {
        return $this->partners->find($this->uid()) ?? throw new HttpException(403, 'This page is for school partners.');
    }

    private function uid(): int
    {
        return (int) $this->context->userId();
    }
}
