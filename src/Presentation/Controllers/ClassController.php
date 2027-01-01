<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Partners\ClassService;
use SmartCircle\Application\Partners\PartnerService;
use SmartCircle\Application\Partners\SchoolService;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/**
 * Classes: a partner teacher's own (/partner/classes), any class for the tutor (/studio/classes/{class}),
 * and the student's one question "Which class are you in?". SchoolGuard has checked the school already.
 */
final class ClassController
{
    public function __construct(
        private readonly ClassService $classes,
        private readonly PartnerService $partners,
        private readonly TopicService $topics,
        private readonly AccessService $access,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    /* ---------- Teachers ---------- */

    public function index(Request $request): Response
    {
        return $this->indexPage([], []);
    }

    public function add(Request $request): Response
    {
        $in = ['form' => $request->input('form'), 'name' => $request->input('name'), 'subjects' => $request->inputList('subjects')];
        $r = $this->classes->add($this->uid(), (int) $this->context->schoolId(), $this->mySubjects(), $in);
        if ($r['errors'] !== []) {
            return $this->indexPage($r['errors'], $in, 422);
        }
        $this->session->flash('success', 'Class added. Now tick what it has covered.');

        return Response::redirect('/partner/classes/' . $r['id']);
    }

    public function leave(Request $request): Response
    {
        $this->classes->leave((int) $this->classOr404($request)['id'], $this->uid());
        $this->session->flash('info', 'Removed from your classes. Its ticks stay until another teacher changes them.');

        return Response::redirect('/partner/classes');
    }

    /** @param array<string, string> $errors @param array<string, mixed> $old */
    private function indexPage(array $errors, array $old, int $status = 200): Response
    {
        return Response::html($this->view->render('partner/classes', [
            'title' => 'My classes',
            'classes' => $this->classes->mine($this->uid()),
            'others' => $this->classes->forSchool((int) $this->context->schoolId()),
            'names' => array_intersect_key(Subjects::NAMES, array_flip($this->mySubjects())),
            'errors' => $errors,
            'old' => $old,
        ]), $status);
    }

    /* ---------- One class ---------- */

    public function show(Request $request): Response
    {
        $class = $this->classOr404($request);

        return $this->classPage($class, $this->subject($class, $request->query('subject')), [], []);
    }

    public function save(Request $request): Response
    {
        $class = $this->classOr404($request);
        $subject = $this->subject($class, $request->input('subject'));
        if ($subject !== $request->input('subject')) {
            throw new HttpException(403, 'You do not teach this subject in this class.');
        }
        $posted = (array) ($request->allInput()['status'] ?? []);
        $in = ['status' => $posted, 'taught_on' => $request->input('taught_on'), 'reason' => $request->input('reason')];
        $r = $this->classes->save($class, $subject, $posted, $in['taught_on'], $in['reason'], $this->uid());
        if ($r['errors'] !== []) {
            return $this->classPage($class, $subject, $r['errors'], $in, 422);
        }
        $said = array_filter([$r['opened'] > 0 ? $r['opened'] . ' open for this class' : '', $r['closed'] > 0 ? $r['closed'] . ' closed' : '']);
        $this->session->flash('success', 'Saved. ' . ($said === [] ? 'Your report is up to date.' : 'Topics changed: ' . implode(', ', $said) . '.'));

        return Response::redirect($this->base() . '/' . $class['id'] . '?subject=' . $subject);
    }

    /** @param array<string, mixed> $class @param array<string, string> $errors @param array<string, mixed> $old */
    private function classPage(array $class, string $subject, array $errors, array $old, int $status = 200): Response
    {
        return Response::html($this->view->render('partner/class', [
            'title' => 'Form ' . $class['form'] . ' ' . $class['name'],
            'class' => $class,
            'subject' => $subject,
            'subjects' => $this->subjectsIn($class),
            'base' => $this->base() . '/' . $class['id'],
            'isTutor' => $this->context->isAdmin(),
            'tree' => $this->classes->tree((int) $class['id'], (int) $class['form'], $subject),
            'log' => $this->classes->log((int) $class['id'], $subject),
            'statuses' => SchoolService::COVERAGE,
            'names' => Subjects::NAMES,
            'errors' => $errors,
            'old' => $old,
        ]), $status);
    }

    /* ---------- The tutor ---------- */

    public function end(Request $request): Response
    {
        $class = $this->classOr404($request);
        $this->classes->end((int) $class['id'], $this->uid());
        $this->session->flash('info', 'Class closed. The school-wide ticks count for its students again.');

        return Response::redirect('/studio/schools/' . $class['school_id']);
    }

    public function place(Request $request): Response
    {
        $id = (int) $request->param('id');
        $profile = $this->topics->studentProfile($id) ?? throw new HttpException(404);
        $class = $request->input('class_id');
        $error = $this->classes->place($profile, $class === '' ? null : (int) $class, $this->uid());
        $this->session->flash(...($error === '' ? ['success', 'Class saved.'] : ['error', $error]));

        return Response::redirect('/studio/students/' . $id . '#topics');
    }

    public function openEarly(Request $request): Response
    {
        $id = (int) $request->param('id');
        $error = $this->access->openEarly($id, (int) $request->input('topic_id'), $request->input('note'), $this->uid());
        $this->session->flash(...($error === '' ? ['success', 'Opened early for this student. They see your note.'] : ['error', $error]));

        return Response::redirect('/studio/students/' . $id . '#topics');
    }

    /* ---------- The student ---------- */

    public function choose(Request $request): Response
    {
        $profile = $this->topics->studentProfile($this->uid()) ?? throw new HttpException(403);
        $error = $this->classes->choose($profile, (int) $request->input('class_id'));
        $this->session->flash(...($error === '' ? ['success', 'Thank you. Topics now follow what your own class has covered.'] : ['error', $error]));

        return Response::redirect('/topics');
    }

    /* ---------- */

    /** @return array<string, mixed> */
    private function classOr404(Request $request): array
    {
        $class = $this->classes->find((int) $request->param('class')) ?? throw new HttpException(404);
        if (!$this->context->isAdmin() && $this->classes->subjects((int) $class['id'], $this->uid()) === []) {
            throw new HttpException(403, 'This is not one of your classes. Add it under “My classes” if you teach it.');
        }

        return $class;
    }

    /** @param array<string, mixed> $class @return list<string> */
    private function subjectsIn(array $class): array
    {
        return $this->context->isAdmin() ? array_keys(Subjects::NAMES)
            : array_values(array_intersect($this->classes->subjects((int) $class['id'], $this->uid()), $this->mySubjects()));
    }

    /** @param array<string, mixed> $class */
    private function subject(array $class, string $subject): string
    {
        $all = $this->subjectsIn($class);

        return in_array($subject, $all, true) ? $subject : ($all[0] ?? throw new HttpException(403, 'You do not teach in this class.'));
    }

    /** @return list<string> */
    private function mySubjects(): array
    {
        return $this->partners->find($this->uid())['subject_list'] ?? [];
    }

    private function base(): string
    {
        return $this->context->isAdmin() ? '/studio/classes' : '/partner/classes';
    }

    private function uid(): int
    {
        return (int) $this->context->userId();
    }
}
