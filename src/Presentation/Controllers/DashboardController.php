<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Install\InstallService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;

/** Landing page after login; each role sees its own dashboard. */
final class DashboardController
{
    public function __construct(
        private readonly Context $context,
        private readonly View $view,
        private readonly InstallService $installer,
        private readonly Session $session,
        /** @var (\Closure(int): array<string, mixed>)|null builds the partner's school summary */
        private readonly ?\Closure $partnerSummary = null,
        /** @var (\Closure(int): ?array<string, mixed>)|null the student's latest pledge */
        private readonly ?\Closure $studentPledge = null,
        /** @var (\Closure(int): list<array<string, mixed>>)|null the student's latest marked work */
        private readonly ?\Closure $studentFeedback = null,
        /** @var (\Closure(int, string): array<string, mixed>)|null term, week and MANEB countdown */
        private readonly ?\Closure $calendarInfo = null,
    ) {
    }

    /** @var (\Closure(int): list<array<string, mixed>>)|null private rooms this person is in, newest first */
    private ?\Closure $rooms = null;

    public function setRooms(\Closure $rooms): void
    {
        $this->rooms = $rooms;
    }

    /** @var (\Closure(int): array<string, mixed>)|null Quick 5 / feedback prompts for students */
    private ?\Closure $learning = null;

    public function setLearning(\Closure $learning): void
    {
        $this->learning = $learning;
    }

    /** @var (\Closure(): ?array<string, mixed>)|null unread messages, work to mark, re-checks */
    private ?\Closure $summary = null;

    public function setSummary(\Closure $summary): void
    {
        $this->summary = $summary;
    }

    /** @var (\Closure(): ?array<string, mixed>)|null the whole school in numbers, for head teachers */
    private ?\Closure $school = null;

    /** @var (\Closure(string, int): ?array<string, mixed>)|null the Alumni Bridge, for alumni, students and the coordinator */
    private ?\Closure $bridge = null;

    public function setBridge(\Closure $bridge): void
    {
        $this->bridge = $bridge;
    }

    /** @var (\Closure(): array<string, mixed>)|null what waits for the tutor */
    private ?\Closure $actions = null;

    public function setActions(\Closure $actions): void
    {
        $this->actions = $actions;
    }

    /** @var (\Closure(int, string, string, ?array<string, mixed>): array<string, mixed>)|null the greeting for the time of day */
    private ?\Closure $greeting = null;

    public function setGreeting(\Closure $greeting): void
    {
        $this->greeting = $greeting;
    }

    public function setSchool(\Closure $school): void
    {
        $this->school = $school;
    }

    public function index(Request $request): Response
    {
        $role = $this->context->role() ?? 'student';
        $template = match ($role) {
            'tutor' => 'dashboard/tutor',
            'partner' => 'dashboard/partner',
            'head_teacher' => 'dashboard/head_teacher',
            'alumni' => 'dashboard/alumni',
            'team' => 'dashboard/team',
            default => 'dashboard/student',
        };

        $calendar = $this->calendarInfo !== null ? ($this->calendarInfo)((int) $this->context->userId(), $role) : null;
        $pending = $role === 'tutor' ? $this->installer->pendingUpdates() : [];
        $name = trim((string) ($this->context->user()['full_name'] ?? ''));

        return Response::html($this->view->render($template, [
            'title' => 'Dashboard',
            'greeting' => $this->greeting !== null && $pending === [] ? ($this->greeting)((int) $this->context->userId(), $role, $role === 'head_teacher' ? $name : explode(' ', $name)[0], $calendar['today'] ?? null) : null,
            'pendingUpdates' => $pending,
            'summary' => $role === 'partner' && $this->partnerSummary !== null ? ($this->partnerSummary)((int) $this->context->userId()) : null,
            'head' => $role === 'head_teacher' && $this->school !== null ? ($this->school)() : null,
            'pledge' => $role === 'student' && $this->studentPledge !== null ? ($this->studentPledge)((int) $this->context->userId()) : null,
            'feedback' => $role === 'student' && $this->studentFeedback !== null ? ($this->studentFeedback)((int) $this->context->userId()) : [],
            'calendar' => $calendar,
            'attention' => in_array($role, ['tutor', 'team'], true) && $this->summary !== null ? ($this->summary)() : null,
            'actions' => $role === 'tutor' && $this->actions !== null ? ($this->actions)() : null,
            'bridge' => $this->bridge !== null ? ($this->bridge)($role, (int) $this->context->userId()) : null,
            'learning' => $role === 'student' && $this->learning !== null ? ($this->learning)((int) $this->context->userId()) : [],
            'rooms' => in_array($role, ['student', 'tutor'], true) && $this->rooms !== null ? ($this->rooms)((int) $this->context->userId()) : [],
        ]));
    }

    /** Tutor: apply database updates that came with new code (no shell on InfinityFree). */
    public function updateDatabase(Request $request): Response
    {
        $applied = $this->installer->applyUpdates((int) $this->context->userId(), $request->ip());
        $this->session->flash('success', $applied === []
            ? 'The database is already up to date.'
            : 'Database updated (' . count($applied) . ' update' . (count($applied) === 1 ? '' : 's') . ').');

        return Response::redirect('/dashboard');
    }
}
