<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Admin\BackupService;
use SmartCircle\Application\Practice\PracticeService;
use SmartCircle\Application\Settings\SettingsService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;

/** Admin-only tools: settings, "Try as" practice accounts, and the database backup. */
final class AdminController
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly PracticeService $practice,
        private readonly BackupService $backup,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    public function settings(Request $request): Response
    {
        return $this->settingsPage([], ['tutor_whatsapp' => $this->settings->tutorWhatsapp() ?? '', 'whatsapp_community' => $this->settings->community() ?? '', 'share_url' => $this->settings->shareUrl() ?? '', 'philosophy_quote' => $this->settings->philosophyQuote() ?? ''] + $this->settings->home());
    }

    public function saveSettings(Request $request): Response
    {
        $in = ['tutor_whatsapp' => $request->input('tutor_whatsapp'), 'whatsapp_community' => $request->input('whatsapp_community'), 'share_url' => $request->input('share_url'), 'philosophy_quote' => $request->input('philosophy_quote'),
            'student_nudge' => $request->input('student_nudge'), 'student_nudge_until' => $request->input('student_nudge_until'), 'explore_links' => $request->input('explore_links'),
            'site_host' => (string) parse_url($request->header('Host') !== '' ? 'https://' . $request->header('Host') : '', PHP_URL_HOST)];
        $errors = $this->settings->save($in);
        if ($errors !== []) {
            return $this->settingsPage($errors, $in, 422);
        }
        $this->session->flash('success', 'Settings saved.');

        return Response::redirect('/studio/settings');
    }

    /** @param array<string, string> $errors @param array<string, string> $old */
    private function settingsPage(array $errors, array $old, int $status = 200): Response
    {
        return Response::html($this->view->render('studio/settings', [
            'title' => 'Settings',
            'errors' => $errors,
            'old' => $old,
        ]), $status);
    }

    /* ---------- Try as ---------- */

    public function practice(Request $request): Response
    {
        return Response::html($this->view->render('studio/practice', [
            'title' => 'Try as',
            'labels' => $this->practice->labels(),
            'exists' => $this->practice->exists(),
        ]));
    }

    public function enter(Request $request): Response
    {
        $adminId = (int) $this->context->userId();
        $userId = $this->practice->account($request->input('as'), $adminId) ?? throw new HttpException(404);
        $this->session->login($userId);
        $this->session->set('practice_admin', $adminId);
        $this->session->flash('info', 'You are now trying SMART Circle as ' . ($this->practice->labels()[$request->input('as')] ?? 'a practice account') . '.');

        return Response::redirect('/dashboard');
    }

    /** See the site as someone who has never been here: signed out, with first-visit tours. */
    public function enterVisitor(Request $request): Response
    {
        $adminId = (int) $this->context->userId();
        $this->session->signOutKeepSession();
        $this->session->set('visitor_preview', $adminId);
        $this->session->flash('info', 'You are now seeing SMART Circle as a first-time visitor. Use “Back to admin” in the bar at the top to return.');

        return Response::redirect('/');
    }

    /** Back from the first-time visitor preview to the admin's account. */
    public function leaveVisitor(Request $request): Response
    {
        $adminId = $this->context->visitorPreview() ?? throw new HttpException(403);
        $this->session->forget('visitor_preview');
        if (!$this->practice->isActiveAdmin($adminId)) {
            throw new HttpException(403);
        }
        $this->session->login($adminId);
        $this->session->flash('success', 'Back to your admin account.');

        return Response::redirect('/studio/practice');
    }

    /** Back to the admin's own account (any practice account can call this). */
    public function leave(Request $request): Response
    {
        $adminId = $this->context->practiceAdmin() ?? throw new HttpException(403);
        $this->session->forget('practice_admin');
        $this->session->login($adminId);
        $this->session->flash('success', 'Back to your admin account. Practice data stays until you reset it.');

        return Response::redirect('/studio/practice');
    }

    public function reset(Request $request): Response
    {
        $this->practice->reset((int) $this->context->userId(), $request->ip());
        $this->session->flash('success', 'Practice accounts and everything done with them have been removed. They are created fresh next time.');

        return Response::redirect('/studio/practice');
    }

    /* ---------- Backup ---------- */

    public function backup(Request $request): Response
    {
        $b = $this->backup->make((int) $this->context->userId(), $request->ip());

        return (new Response($b['body'], 200, ['Content-Type' => $b['type'], 'Cache-Control' => 'no-store']))
            ->withHeader('Content-Disposition', 'attachment; filename="' . $b['filename'] . '"');
    }
}
