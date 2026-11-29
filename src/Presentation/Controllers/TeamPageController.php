<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Profile\AvatarService;
use SmartCircle\Application\Settings\SettingsService;
use SmartCircle\Application\Team\TeamPageService;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\View\View;

/** The public Team page: who teaches, the wider circle, and how to join. */
final class TeamPageController
{
    public function __construct(
        private readonly TeamPageService $team,
        private readonly AvatarService $avatars,
        private readonly SettingsService $settings,
        private readonly View $view,
    ) {
    }

    public function show(Request $request): Response
    {
        return Response::html($this->view->render('pages/team', [
            'title' => 'Our team',
            'description' => 'The people behind SMART Circle: volunteer tutors, partner teachers, schools and guardians giving free support to Form 1–4 students in Malawi.',
            'members' => $this->team->members(),
            'circle' => $this->team->circle(),
            'whatsapp' => $this->settings->tutorWhatsappLink('Hello, I would like to teach with SMART Circle.'),
        ]));
    }

    /** Profile photos of the people shown on the Team page (and nobody else's). */
    public function photo(Request $request): Response
    {
        $id = (int) $request->param('id');
        $path = $this->avatars->path($id);
        if (!$this->team->showsPhotoOf($id) || !is_file($path)) {
            throw new HttpException(404);
        }

        return Response::files([$path], 'image/jpeg', (int) filesize($path));
    }
}
