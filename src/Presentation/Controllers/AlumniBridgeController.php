<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Alumni\AlumniBridgeService;
use SmartCircle\Application\Alumni\AlumniService;
use SmartCircle\Application\Profile\AvatarService;
use SmartCircle\Application\Settings\SettingsService;
use SmartCircle\Application\Team\TeamService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;

/** Alumni Bridge: the public page, an alumnus's own steps, guidance, questions, stories, and the staff's desk. */
final class AlumniBridgeController
{
    public function __construct(
        private readonly AlumniBridgeService $bridge,
        private readonly SettingsService $settings,
        private readonly AvatarService $avatars,
        private readonly TeamService $team,
        /** @var \Closure(int): ?int the form of a student */
        private readonly \Closure $studentForm,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    /* ---------- For everyone ---------- */

    public function about(Request $request): Response
    {
        return Response::html($this->view->render('alumni/bridge', ['title' => 'Alumni Bridge', 'topics' => AlumniBridgeService::TOPICS] + $this->bridge->publicPage()));
    }

    public function photo(Request $request): Response
    {
        $user = $this->bridge->storyPhoto((int) $request->param('id'), $this->mayRead());
        $path = $user === null ? '' : $this->avatars->path($user);
        if ($path === '' || !is_file($path)) {
            throw new HttpException(404);
        }

        return Response::files([$path], 'image/jpeg', (int) filesize($path));
    }

    /* ---------- The alumnus ---------- */

    public function saveStage(Request $request): Response
    {
        return $this->back($this->bridge->setStage($this->uid(), $request->input('stage')), 'Saved.', '/alumni#journey');
    }

    public function saveSteps(Request $request): Response
    {
        $this->bridge->saveSteps($this->uid(), (array) ($request->allInput()['s'] ?? []), $this->uid(), false);

        return $this->back('', 'Saved. We see it too, and can help with the next step.', '/alumni#journey');
    }

    public function askSettled(Request $request): Response
    {
        return $this->back($this->bridge->askSettled($this->uid()), 'Wonderful! The tutor will confirm it.', '/alumni#journey');
    }

    public function saveStory(Request $request): Response
    {
        $in = [];
        foreach (['headline', 'started', 'helped', 'now_text', 'on_public', 'show_photo'] as $f) {
            $in[$f] = $request->input($f);
        }
        $errors = $this->bridge->saveStory($this->uid(), $in);
        if ($errors !== []) {
            return Response::html($this->view->render('alumni/story', ['title' => 'My story', 'story' => $in, 'errors' => $errors]), 422);
        }

        return $this->back('', 'Thank you. The tutor reads it before anyone else does.', '/alumni#story');
    }

    public function story(Request $request): Response
    {
        $j = $this->bridge->journey($this->uid()) ?? throw new HttpException(404);
        if (!$j['may_advise']) {
            throw new HttpException(403, 'You can tell your story once you have settled in. First we help you.');
        }

        return Response::html($this->view->render('alumni/story', ['title' => 'My story', 'story' => $j['story'] ?? [], 'errors' => []]));
    }

    public function removeStory(Request $request): Response
    {
        $this->bridge->removeStory($this->uid());

        return $this->back('', 'Your story was taken down.', '/alumni#story');
    }

    public function stories(Request $request): Response
    {
        $this->mustRead();

        return Response::html($this->view->render('alumni/stories', ['title' => 'Stories from our alumni', 'stories' => $this->bridge->stories('members'), 'canFeature' => $this->staff() || $this->role() === 'partner']));
    }

    /* ---------- Guidance ---------- */

    public function guides(Request $request): Response
    {
        return $this->guidesPage([], []);
    }

    public function addGuide(Request $request): Response
    {
        $this->mustRead();
        $in = $this->guideInput($request);
        $errors = $this->bridge->proposeGuide($in, $this->uid(), $this->role(), (string) ($this->context->user()['full_name'] ?? ''));
        if ($errors !== []) {
            return $this->guidesPage($errors, $in, 422);
        }

        return $this->back('', $this->staff() ? 'Published.' : 'Thank you. It appears after a check.', '/alumni/guides');
    }

    /** @param array<string, string> $errors @param array<string, string> $old */
    private function guidesPage(array $errors, array $old, int $status = 200): Response
    {
        $this->mustRead();

        return Response::html($this->view->render('alumni/guides', [
            'title' => 'Guides', 'guides' => $this->bridge->guides($this->staff()), 'topics' => AlumniBridgeService::TOPICS,
            'pending' => $this->role() === 'partner' ? $this->bridge->pendingGuides() : [], 'staff' => $this->staff(),
            'canWrite' => $this->staff() || $this->role() === 'partner' || ($this->role() === 'alumni' && $this->bridge->isAdvisor($this->uid())),
            'errors' => $errors, 'old' => $old,
        ]), $status);
    }

    public function guide(Request $request): Response
    {
        $this->mustRead();

        return $this->guidePage((int) $request->param('id'), [], []);
    }

    /** @param array<string, string> $errors @param array<string, string> $old */
    private function guidePage(int $id, array $errors, array $old, int $status = 200): Response
    {
        $g = $this->bridge->guide($id, $this->staff(), $this->role() === 'partner') ?? throw new HttpException(404);

        return Response::html($this->view->render('alumni/guide', ['title' => (string) $g['title'], 'g' => $g, 'topics' => AlumniBridgeService::TOPICS, 'staff' => $this->staff(),
            'role' => $this->role(), 'meId' => $this->uid(), 'errors' => $errors, 'old' => $old]), $status);
    }

    public function editGuide(Request $request): Response
    {
        $this->mustBeStaff();
        $id = (int) $request->param('id');
        $in = $this->guideInput($request);
        $errors = $this->bridge->editGuide($id, $in, $this->uid());

        return $errors !== [] ? $this->guidePage($id, $errors, $in, 422) : $this->back('', 'Saved.', '/alumni/guides/' . $id);
    }

    public function reviewGuide(Request $request): Response
    {
        $id = (int) $request->param('id');
        if (!$this->bridge->reviewGuide($id, $request->input('action'), $this->uid(), $this->role())) {
            throw new HttpException(403);
        }

        return $this->back('', 'Done.', '/alumni/guides/' . $id);
    }

    /** @return array<string, string> */
    private function guideInput(Request $request): array
    {
        return ['topic' => $request->input('topic'), 'title' => $request->input('title'), 'body' => $request->input('body'), 'link' => $request->input('link')];
    }

    /* ---------- Questions ---------- */

    public function questions(Request $request): Response
    {
        return $this->questionsPage('', []);
    }

    public function ask(Request $request): Response
    {
        $form = $this->mustRead();
        $in = ['topic' => $request->input('topic'), 'question' => $request->input('question')];
        $r = $this->bridge->ask($this->uid(), $this->role(), $form, $in['topic'], $in['question']);

        return $r['error'] !== '' ? $this->questionsPage($r['error'], $in, 422) : $this->back('', 'Asked. You are told when there is an answer.', '/alumni/questions/' . $r['id']);
    }

    /** @param array<string, string> $old */
    private function questionsPage(string $error, array $old, int $status = 200): Response
    {
        $this->mustRead();

        return Response::html($this->view->render('alumni/questions', ['title' => 'Questions about what comes next', 'questions' => $this->bridge->questions($this->role(), $this->uid()),
            'topics' => AlumniBridgeService::TOPICS, 'canAsk' => in_array($this->role(), ['student', 'alumni'], true), 'role' => $this->role(), 'error' => $error, 'old' => $old]), $status);
    }

    public function question(Request $request): Response
    {
        return $this->questionPage((int) $request->param('id'), '', '');
    }

    public function answer(Request $request): Response
    {
        $this->mustRead();
        $id = (int) $request->param('id');
        $error = $this->bridge->answer($id, $request->input('body'), (int) $request->input('guide_id'), $this->uid(), $this->role());

        return $error !== '' ? $this->questionPage($id, $error, $request->input('body'), 422) : $this->back('', 'Thank you for helping.', '/alumni/questions/' . $id . '#answers');
    }

    private function questionPage(int $id, string $error, string $draft, int $status = 200): Response
    {
        $this->mustRead();
        $q = $this->bridge->question($id, $this->role(), $this->uid()) ?? throw new HttpException(404);
        $guides = $q['voice'] === '' ? [] : array_values(array_filter($this->bridge->guides(false), static fn (array $g): bool => $q['voice'] === 'words' || (bool) $g['pinned']));

        return Response::html($this->view->render('alumni/question', ['title' => 'A question', 'topics' => AlumniBridgeService::TOPICS, 'guides' => $guides, 'role' => $this->role(), 'meId' => $this->uid(), 'error' => $error, 'draft' => $draft] + $q), $status);
    }

    public function reviewAnswer(Request $request): Response
    {
        $q = $this->bridge->reviewAnswer((int) $request->param('id'), $request->input('action'), $this->uid(), $this->role()) ?? throw new HttpException(403);

        return $this->back('', 'Done.', '/alumni/questions/' . $q . '#answers');
    }

    public function showQuestion(Request $request): Response
    {
        $this->mustBeStaff();
        $id = (int) $request->param('id');
        $this->bridge->showQuestion($id, $request->input('show') === '1', $this->uid());

        return $this->back('', 'Done.', '/alumni/questions/' . $id);
    }

    /* ---------- Staff: the tutor and the coordinator ---------- */

    public function desk(Request $request): Response
    {
        $this->mustBeStaff();
        $guides = $this->bridge->guides(true);

        return Response::html($this->view->render('studio/alumni_bridge', [
            'title' => 'Alumni Bridge', 'people' => $this->bridge->people(), 'stages' => AlumniBridgeService::STAGES, 'stepCount' => count(AlumniBridgeService::STEPS),
            'stories' => $this->bridge->stories('all'), 'waiting' => array_values(array_filter($guides, static fn (array $g): bool => in_array($g['status'], ['draft', 'pending'], true))),
            'questions' => array_values(array_filter($this->bridge->questions($this->role(), $this->uid()), static fn (array $q): bool => $q['status'] === 'open')),
            'topics' => AlumniBridgeService::TOPICS, 'coordinator' => $this->settings->coordinator(), 'coordinatorId' => $this->settings->coordinatorId(),
            'team' => $this->context->isAdmin() ? $this->team->all() : [], 'isAdmin' => $this->context->isAdmin(),
        ]));
    }

    public function saveCoordinator(Request $request): Response
    {
        $ids = array_map(static fn (array $t): int => (int) $t['user_id'], $this->team->all());
        $id = (int) $request->input('coordinator_id');
        $this->settings->saveCoordinator($request->input('coordinator'), in_array($id, $ids, true) ? $id : null);

        return $this->back('', 'Saved.', '/studio/alumni-bridge#coordinator');
    }

    public function person(Request $request): Response
    {
        $this->mustBeStaff();

        return $this->personPage((int) $request->param('id'), '');
    }

    public function savePerson(Request $request): Response
    {
        $this->mustBeStaff();
        $id = (int) $request->param('id');
        $in = [];
        foreach (['stage', 'next_step', 'settled_in_at', 'muted'] as $f) {
            $in[$f] = $request->input($f);
        }
        $error = $this->bridge->savePerson($id, $in, $this->uid());

        return $error !== '' ? $this->personPage($id, $error, 422) : $this->back('', 'Saved.', '/studio/alumni-bridge/' . $id);
    }

    public function savePersonSteps(Request $request): Response
    {
        $this->mustBeStaff();
        $id = (int) $request->param('id');
        $this->bridge->journey($id) ?? throw new HttpException(404);
        $this->bridge->saveSteps($id, (array) ($request->allInput()['s'] ?? []), $this->uid(), true);

        return $this->back('', 'Saved.', '/studio/alumni-bridge/' . $id . '#journey');
    }

    private function personPage(int $id, string $error, int $status = 200): Response
    {
        $j = $this->bridge->journey($id) ?? throw new HttpException(404);

        return Response::html($this->view->render('studio/alumni_person', ['title' => (string) $j['person']['full_name'], 'error' => $error, 'isAdmin' => $this->context->isAdmin()] + $j), $status);
    }

    public function reviewStory(Request $request): Response
    {
        if (!$this->bridge->reviewStory((int) $request->param('id'), $request->input('action'), $this->uid(), $this->role())) {
            throw new HttpException(403);
        }

        return $this->back('', 'Done.', $this->role() === 'partner' ? '/alumni/stories' : '/studio/alumni-bridge#stories');
    }

    /* ---------- */

    private function back(string $error, string $done, string $to): Response
    {
        $this->session->flash(...($error !== '' ? ['error', $error] : ['success', $done]));

        return Response::redirect($to);
    }

    /** Alumni, staff, teachers, and students from Form 3. @return int|null the student's form */
    private function mustRead(): ?int
    {
        if (!$this->mayRead()) {
            throw new HttpException(403, 'Questions to alumni open in Form 3.');
        }

        return $this->role() === 'student' ? ($this->studentForm)($this->uid()) : null;
    }

    private function mayRead(): bool
    {
        return AlumniService::mayRead($this->role(), $this->role() === 'student' ? ($this->studentForm)($this->uid()) : null) || $this->role() === 'partner' || $this->staff();
    }

    private function staff(): bool
    {
        return $this->bridge->isStaff($this->role(), $this->uid());
    }

    private function mustBeStaff(): void
    {
        if (!$this->staff()) {
            throw new HttpException(403);
        }
    }

    private function uid(): int
    {
        return (int) $this->context->userId();
    }

    private function role(): string
    {
        return (string) $this->context->role();
    }
}
