<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Board\RemotePicture;
use SmartCircle\Application\Notes\NoteSections;
use SmartCircle\Application\Notes\NoteService;
use SmartCircle\Application\Notes\NoteSlides;
use SmartCircle\Application\Security\RateLimiter;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\View\NoteMarkup;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/**
 * What the lesson board can put on its pages: sections of notes and slides, as the same HTML students read, and
 * pictures from an address. All JSON.
 */
final class BoardController
{
    private const SEARCH_LENGTH = 400;

    public function __construct(
        private readonly NoteService $notes,
        private readonly Context $context,
        private readonly View $view,
        private readonly RateLimiter $limiter,
        private readonly RemotePicture $pictures = new RemotePicture(),
    ) {
    }

    /** Every section of every note this person may teach, for the board's picker and its search. */
    public function notes(Request $request): Response
    {
        $list = [];
        foreach ($this->notes->allSections() as ['note' => $n, 'sections' => $sections]) {
            if (!$this->context->canTeach((string) $n['subject'])) {
                continue;
            }
            $list[] = [
                'id' => (int) $n['id'],
                'title' => (string) $n['title'],
                'kind' => (string) $n['kind'],
                'form' => (int) $n['form'],
                'subject' => Subjects::NAMES[(string) $n['subject']] ?? (string) $n['subject'],
                'topic' => (string) $n['topic_title'],
                'parts' => array_map(static fn (array $s): array => ['title' => $s['title'], 'text' => mb_substr($s['search'], 0, self::SEARCH_LENGTH)], $sections),
            ];
        }

        return Response::json(['notes' => $list]);
    }

    /** Sections that hold the words further on than the picker's own copy reaches. Names and texts are in the picker already. */
    public function search(Request $request): Response
    {
        $found = [];
        foreach ($this->notes->searchSections(mb_substr($request->query('q'), 0, 100)) as $id => $sections) {
            $found[] = ['id' => $id, 'parts' => $sections];
        }

        return Response::json(['found' => $found]);
    }

    /** One note, section by section. */
    public function note(Request $request): Response
    {
        $note = $this->notes->find((int) $request->param('id')) ?? throw new HttpException(404);
        $parts = [];
        $blocks = $this->notes->blocksForEditor((int) $note['id']);
        $section = [];      // block id => which section it belongs to
        foreach (NoteSections::of($blocks) as $i => $s) {
            $section += array_fill_keys(array_map('intval', array_column($s['blocks'], 'id')), $i);
            $html = '';
            foreach ($s['blocks'] as $b) {
                $html .= $b['type'] === 'text'
                    ? NoteMarkup::openAnswers(NoteMarkup::render((string) $b['body']))
                    : $this->view->partial('note_figure', ['b' => $b, 'src' => '/studio/notes/' . $note['id'] . '/images/' . $b['id'], 'eager' => true]);
            }
            $parts[] = ['title' => $s['title'], 'html' => $html, 'block' => (int) $s['blocks'][array_search('text', array_column($s['blocks'], 'type'), true) ?: 0]['id']];
        }

        $slides = [];
        foreach (NoteSlides::of($blocks, (string) $note['title']) as $s) {
            if (isset($section[$s['block']])) {
                $slides[] = ['part' => $section[$s['block']], 'title' => NoteSections::plain((string) $s['title']), 'block' => $s['block'],
                    'html' => NoteMarkup::openAnswers($this->view->partial('slide', ['s' => $s, 'src' => '/studio/notes/' . $note['id'] . '/images/']))];
            }
        }

        return Response::json(['title' => (string) $note['title'], 'parts' => $parts, 'slides' => $slides]);
    }

    /** A picture from an address the teacher typed. */
    public function picture(Request $request): Response
    {
        if (!$this->limiter->allow('board-picture', (string) $this->context->userId(), 30, 3600)) {
            return Response::json(['error' => 'Many pictures were fetched in a short time. Please wait a few minutes, or choose pictures from this device.'], 429);
        }
        $r = $this->pictures->get($request->input('url'));

        return Response::json($r, isset($r['error']) ? 422 : 200);
    }
}
