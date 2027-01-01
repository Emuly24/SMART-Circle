<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\English\EnglishService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\EnglishTopics;

/** The English section: word lists, guides and the playground, for everyone; and the tutor's corrections. */
final class EnglishController
{
    public function __construct(
        private readonly EnglishService $english,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly bool $edge = false,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('english/index', [
            'title' => 'English',
            'topics' => EnglishTopics::ALL,
            'counts' => $this->english->counts(),
            'today' => $this->english->ofTheDay(date('Y-m-d')),
            'canEdit' => $this->editor(),
            'progress' => $this->context->role() === 'student' ? $this->english->progress((int) $this->context->userId()) : [],
        ]));
    }

    public function topic(Request $request): Response
    {
        $topic = $this->name($request);
        $number = static fn (string $k): ?int => ctype_digit($request->query($k)) && strlen($request->query($k)) < 5 ? (int) $request->query($k) : null;
        $f = ['g' => $number('g'), 's' => $number('s'), 'q' => trim(mb_substr($request->query('q'), 0, 60))];

        return Response::html($this->view->render('english/topic', $this->shared($topic) + [
            'index' => $this->english->index($topic),
            'filter' => $f,
            'list' => $this->english->page($topic, $number('page') ?? 1, $f['g'], $f['s'], $f['q']),
            'canEdit' => $this->editor(),
        ]));
    }

    public function guide(Request $request): Response
    {
        $topic = $this->name($request);

        return Response::html($this->view->render('english/guide', $this->shared($topic, 'guide') + ['guide' => $this->english->guide($topic)]));
    }

    public function practise(Request $request): Response
    {
        $topic = $this->name($request);

        return Response::html($this->view->render('english/practise', $this->shared($topic, 'practise') + [
            'index' => $this->english->index($topic),
            'canSave' => $this->context->role() === 'student',
        ]));
    }

    /** One file of a list (100 entries) for the playground. */
    public function data(Request $request): Response
    {
        $n = $request->param('n');
        $chunk = ctype_digit($n) && strlen($n) < 5 ? $this->english->chunk($this->name($request), (int) $n) : null;
        if ($chunk === null) {
            throw new HttpException(404);
        }
        // With the flag on, a CDN or another shared cache may keep it; otherwise the device asks "has it changed?" each time.
        $cache = $this->edge ? 'public, max-age=3600, s-maxage=604800, stale-while-revalidate=86400' : 'private, no-cache';
        $same = in_array($chunk['etag'], array_map(static fn (string $t): string => (string) preg_replace('/^W\//', '', trim($t)), explode(',', $request->header('If-None-Match'))), true);

        return ($same ? new Response('', 304) : Response::json($chunk['entries']))->withHeader('ETag', $chunk['etag'])->withHeader('Cache-Control', $cache);
    }

    /** "Save to my progress": totals only, sent by the student's own choice. */
    public function save(Request $request): Response
    {
        return $this->english->saveProgress((int) $this->context->userId(), $request->json())
            ? Response::json(['ok' => true]) : Response::json(['error' => 'This topic is not known.'], 422);
    }

    /* ---------- Corrections ---------- */

    public function review(Request $request): Response
    {
        $this->mayEdit();

        return Response::html($this->view->render('english/review', ['title' => 'English word lists', 'topics' => EnglishTopics::ALL] + $this->english->review()));
    }

    public function edit(Request $request): Response
    {
        return $this->form($request, [], []);
    }

    public function update(Request $request): Response
    {
        $this->mayEdit();
        $topic = $this->name($request);
        $id = (int) $request->param('id');
        if ($request->input('action') === 'restore') {
            $this->english->restore($topic, $id);
            $this->session->flash('info', 'The entry is as it was in the list.');

            return Response::redirect("/studio/english/$topic/$id");
        }
        $in = [];
        foreach (['term', 'meaning', 'example', 'note'] as $k) {
            $in[$k] = $request->input($k);
        }
        $errors = $this->english->correct($topic, $id, $in, $request->input('hide') === '1', (int) $this->context->userId());
        if ($errors !== []) {
            return $this->form($request, $errors, $in + ['hide' => $request->input('hide')]);
        }
        $this->session->flash('success', 'Saved. Everyone sees it from now on.');

        return Response::redirect("/studio/english/$topic/$id");
    }

    /** @param list<string> $errors @param array<string, string> $old */
    private function form(Request $request, array $errors, array $old): Response
    {
        $this->mayEdit();
        $topic = $this->name($request);
        $e = $this->english->forEditing($topic, (int) $request->param('id')) ?? throw new HttpException(404);

        return Response::html($this->view->render('english/edit', $this->shared($topic) + $e + ['id' => (int) $request->param('id'), 'errors' => $errors, 'old' => $old]), $errors === [] ? 200 : 422);
    }

    /** The tutor, and team tutors who teach English. */
    private function editor(): bool
    {
        return in_array($this->context->role(), ['tutor', 'team'], true) && $this->context->canTeach('english');
    }

    private function mayEdit(): void
    {
        if (!$this->editor()) {
            throw new HttpException(403);
        }
    }

    private function name(Request $request): string
    {
        $topic = $request->param('topic');

        return EnglishTopics::exists($topic) ? $topic : throw new HttpException(404);
    }

    /** @return array<string, mixed> */
    private function shared(string $topic, string $tab = 'words'): array
    {
        $t = EnglishTopics::ALL[$topic];

        return ['title' => $t['name'] . ['words' => '', 'guide' => ': the guide', 'practise' => ': practise'][$tab], 'slug' => $topic, 'topic' => $t, 'tab' => $tab];
    }
}
