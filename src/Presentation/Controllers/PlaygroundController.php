<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Playground\PlaygroundService;
use SmartCircle\Application\Playground\PracticeText;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\PracticeDrills;
use SmartCircle\Support\Subjects;

/** The practice library and the playground, and the pages where tutors write them. */
final class PlaygroundController
{
    public function __construct(
        private readonly PlaygroundService $play,
        private readonly TopicService $topics,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly bool $drills = true,
    ) {
    }

    /** Step 1: a subject; step 2: a topic. */
    public function index(Request $request): Response
    {
        if (!$this->play->ready()) {
            return $this->later();
        }
        $subjects = $this->play->subjects($this->context->userId(), $this->context->role());
        $subject = isset($subjects[$request->query('subject')]) ? $request->query('subject') : '';
        $topics = $subject !== '' ? $this->play->topicsFor($this->context->userId(), $this->context->role(), $subject) : [];

        return Response::html($this->view->render('playground/index', [
            'title' => $subject !== '' ? Subjects::NAMES[$subject] . ': practise' : 'Playground',
            'subjects' => $subjects,
            'subject' => $subject,
            'practical' => $request->query('show') === 'practical',
            'topics' => $topics,
            'progress' => $this->context->role() === 'student' ? $this->play->progress((int) $this->context->userId()) : [],
            'names' => Subjects::NAMES,
            'canSave' => $this->context->role() === 'student',
            'drills' => $this->drills,
            'teacher' => $this->teacher($subject),
        ]));
    }

    /** Step 3: the practice library of one topic, its words and practicals, and the playground. */
    public function topic(Request $request): Response
    {
        $page = $this->pageOr404($request);
        if (!$page['open']) {
            return Response::html($this->view->render('playground/locked', ['title' => $page['topic']['title'], 'page' => $page, 'names' => Subjects::NAMES]), 403);
        }

        return Response::html($this->view->render('playground/topic', [
            'title' => 'Practise: ' . $page['topic']['title'],
            'page' => $page,
            'names' => Subjects::NAMES,
            'drills' => $this->drills,
            'canSave' => $this->context->role() === 'student',
            'teacher' => $this->teacher((string) $page['topic']['subject']),
        ]));
    }

    /** Only the questions and words, for an exam sprint over several topics. */
    public function items(Request $request): Response
    {
        $page = $this->pageOr404($request);
        if (!$page['open']) {
            throw new HttpException(403);
        }

        return Response::html($this->view->render('playground/items', ['page' => $page, 'drills' => $this->drills, 'canSave' => false], null));
    }

    public function save(Request $request): Response
    {
        $ok = $this->play->ready() && $this->play->saveProgress((int) $this->context->userId(), $request->json());

        return Response::json(['ok' => $ok] + ($ok ? [] : ['error' => 'This topic is not open to you.']), $ok ? 200 : 422);
    }

    /* ---------- Tutors ---------- */

    public function studio(Request $request): Response
    {
        if (!$this->play->ready()) {
            return $this->later();
        }
        $mine = array_filter(Subjects::NAMES, fn (string $s): bool => $this->context->canTeach($s), ARRAY_FILTER_USE_KEY);
        $form = max(1, min(4, (int) $request->query('form', '1')));
        $subject = isset($mine[$request->query('subject')]) ? $request->query('subject') : (string) (array_key_first($mine) ?? throw new HttpException(403));

        return Response::html($this->view->render('playground/studio', ['title' => 'Practice library', 'form' => $form, 'subject' => $subject, 'names' => $mine, 'topics' => $this->play->forStudio($form, $subject)]));
    }

    public function edit(Request $request): Response
    {
        $topic = $this->teachable($request);
        $e = $this->play->forEditing((int) $topic['form'], (string) $topic['subject'], (int) $topic['id'], (string) $topic['title'], mb_substr($request->query('draft'), 0, 200));

        return $this->editor($topic, $e, PracticeText::parse($e['body']));
    }

    public function update(Request $request): Response
    {
        $topic = $this->teachable($request);
        $id = (int) $topic['id'];
        $to = '/studio/playground/' . $id;
        $do = $request->input('do');
        if ($do === 'preview') {
            $body = $request->input('body');

            return $this->editor($topic, ['body' => $body, 'draft' => false] + $this->play->forEditing((int) $topic['form'], (string) $topic['subject'], $id, (string) $topic['title']), PracticeText::parse($body), true);
        }
        if (in_array($do, ['unpublish', 'delete', 'public', 'private'], true)) {
            match ($do) {
                'unpublish' => $this->play->unpublish($id),
                'delete' => $this->play->delete($id),
                default => $this->play->setPublic($id, $do === 'public'),
            };
            $this->session->flash('info', ['unpublish' => 'Students no longer see it. Your text is still here.', 'delete' => 'Deleted.',
                'public' => 'Everyone can practise this topic now, without an account.', 'private' => 'Only students whose school has taught it, and teachers, see it now.'][$do]);

            return Response::redirect($to);
        }
        $r = $this->play->save($id, $request->input('body'), $do === 'publish', (int) $this->context->userId());
        $wrong = count($r['errors']);
        $this->session->flash($wrong > 0 ? 'error' : 'success', match (true) {
            $r['published'] => 'Published. Students whose school has taught this topic can practise it now.',
            $wrong > 0 => 'Your text is kept, but ' . ($do === 'publish' ? 'not published yet: ' : '') . ($wrong === 1 ? 'one thing needs' : "$wrong things need") . ' a change. See the list below.',
            default => 'Saved as a draft.',
        });

        return Response::redirect($to . ($wrong > 0 ? '#wrong' : ''));
    }

    public function publishDrafts(Request $request): Response
    {
        $form = max(1, min(4, (int) $request->input('form')));
        $subject = $request->input('subject');
        if (!isset(Subjects::NAMES[$subject]) || !$this->context->canTeach($subject)) {
            throw new HttpException(403);
        }
        $ids = array_map('intval', $request->inputList('topics'));
        $n = $this->play->publishDrafts($form, $subject, $ids, (int) $this->context->userId());
        $this->session->flash($n > 0 ? 'success' : 'info', $n === 0 ? 'Tick the topics to publish.' : ($n === 1 ? 'One topic is' : "$n topics are") . ' published.');

        return Response::redirect("/studio/playground?form=$form&subject=$subject");
    }

    /** @param array<string, mixed> $topic @param array<string, mixed> $e @param array{parts: list<array<string, mixed>>, errors: list<string>} $read */
    private function editor(array $topic, array $e, array $read, bool $preview = false): Response
    {
        return Response::html($this->view->render('playground/edit', [
            'title' => 'Practice: ' . $topic['title'],
            'topic' => $topic,
            'e' => $e,
            'read' => $read,
            'preview' => $preview,
            'names' => Subjects::NAMES,
            'drillList' => PracticeDrills::forSubject((string) $topic['subject']),
            'drills' => $this->drills,
        ]));
    }

    /** @return array<string, mixed> */
    private function teachable(Request $request): array
    {
        if (!$this->play->ready()) {
            throw new HttpException(404);
        }
        $topic = $this->topics->find((int) $request->param('id')) ?? throw new HttpException(404);

        return $this->teacher((string) $topic['subject']) ? $topic : throw new HttpException(403, 'This belongs to a subject you do not teach.');
    }

    private function teacher(string $subject): bool
    {
        return in_array($this->context->role(), ['tutor', 'team'], true) && $subject !== '' && $this->context->canTeach($subject);
    }

    /** @return array<string, mixed> */
    private function pageOr404(Request $request): array
    {
        return ($this->play->ready() ? $this->play->page((int) $request->param('id'), $this->context->userId(), $this->context->role()) : null) ?? throw new HttpException(404);
    }

    private function later(): Response
    {
        if ($this->context->role() === 'tutor') {
            $this->session->flash('info', 'Press “Update database” first: the playground needs it.');

            return Response::redirect('/dashboard');
        }

        throw new HttpException(404);
    }
}
