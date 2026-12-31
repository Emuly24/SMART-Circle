<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Library\LibraryService;
use SmartCircle\Application\Notes\NoteSlides;
use SmartCircle\Application\Reviews\NoteReviewService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\NoteLink;
use SmartCircle\Support\Subjects;

/** The free public library: no account needed. */
final class LibraryController
{
    public function __construct(
        private readonly LibraryService $library,
        private readonly View $view,
        private readonly string $appUrl,
        private readonly ?NoteReviewService $reviews = null,
        private readonly ?Context $context = null,
    ) {
    }

    public function index(Request $request): Response
    {
        $f = LibraryService::filters((string) $request->query('form'), (string) $request->query('subject'));

        return Response::html($this->view->render('library/index', [
            'title' => 'Free library',
            'filters' => $f,
            'names' => Subjects::NAMES,
        ] + $this->library->browse($f['form'], $f['subject'])));
    }

    public function note(Request $request): Response
    {
        return Response::html($this->view->render('library/note', $this->noteData($request) + ['print' => false]));
    }

    /** The handout as slides, for a teacher with a projector or a phone. */
    public function slides(Request $request): Response
    {
        $data = $this->noteData($request);

        return Response::html($this->view->render('notes/slides', [
            'title' => $data['title'] . ' (slides)',
            'slides' => NoteSlides::of($data['note']['blocks'], (string) $data['title']),
            'base' => '/library/notes/' . $data['note']['id'],
            'crumb' => ['/library', 'Free library'],
            'canAsk' => false,
        ] + $data));
    }

    /**
     * A link inside notes (/go/note/12): each reader is taken to the page that is theirs. This only chooses the
     * page; whether it opens is decided there (honesty rule, roles, sign-in), as always.
     */
    public function go(Request $request): Response
    {
        [$type, $id] = [$request->param('type'), (int) $request->param('id')];
        if (!NoteLink::isType($type) || $id < 1) {
            throw new HttpException(404);
        }
        $role = $this->context?->role();

        return Response::redirect(match (true) {
            $type === 'note' && in_array($role, ['tutor', 'team'], true) => '/studio/notes/' . $id,
            $type === 'lesson' && in_array($role, ['tutor', 'team'], true) => '/studio/lessons/' . $id,
            $type === 'topic' && $role === 'tutor' => '/studio/topics/' . $id,
            // Visitors, partners and alumni read the free handout.
            $type === 'note' && $role !== 'student' && $this->library->note($id) !== null => '/library/notes/' . $id,
            default => '/' . $type . 's/' . $id,
        });
    }

    public function printNote(Request $request): Response
    {
        return Response::html($this->view->render('library/note', $this->noteData($request) + ['print' => true], 'layouts/print'));
    }

    public function image(Request $request): Response
    {
        $img = $this->library->image((int) $request->param('id'), (int) $request->param('block')) ?? throw new HttpException(404);

        return Response::files([$img['path']], $img['mime'], (int) filesize($img['path']))->withHeader('Cache-Control', 'public, max-age=86400');
    }

    public function handout(Request $request): Response
    {
        $h = $this->library->handoutFile((int) $request->param('id')) ?? throw new HttpException(404);

        return Response::files([$h['path']], 'application/pdf', (int) filesize($h['path']))
            ->withHeader('Content-Disposition', 'inline; filename="' . $h['name'] . '"')
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    /** @return array<string, mixed> */
    private function noteData(Request $request): array
    {
        $note = $this->library->note((int) $request->param('id')) ?? throw new HttpException(404);

        $site = (string) preg_replace('#^https?://#', '', rtrim($this->appUrl, '/'));

        return ['title' => (string) $note['title'], 'description' => 'Free handout (Form ' . $note['form'] . ', ' . (Subjects::NAMES[$note['subject']] ?? '') . ')'
            . (($note['summary'] ?? '') !== '' ? ': ' . $note['summary'] : '') . '. From SMART Circle, free for everyone.', 'note' => $note, 'names' => Subjects::NAMES, 'applyAt' => $site === '' ? '' : $site . '/apply',
            'approval' => $this->reviews?->approval((int) $note['id'])];
    }
}
