<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Notes\ReadyNotes;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/** Tutors: notes that come with the site. Look at them with their exercises and answers, then add them. */
final class ReadyNotesController
{
    public function __construct(
        private readonly ReadyNotes $ready,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('studio/notes/ready', [
            'title' => 'Ready-made notes',
            'sets' => $this->mine(),
            'names' => Subjects::NAMES,
            'mayAdd' => in_array($this->context->role(), ['tutor', 'team'], true),
        ]));
    }

    public function show(Request $request): Response
    {
        $set = $this->ready->find($request->param('key'));
        if ($set === null || !$this->context->canTeach($set['subject'])) {
            throw new HttpException(404);
        }

        return Response::html($this->view->render('studio/notes/ready_show', [
            'title' => $set['title'],
            'set' => $set,
            'names' => Subjects::NAMES,
            'mayAdd' => in_array($this->context->role(), ['tutor', 'team'], true),
        ]));
    }

    public function picture(Request $request): Response
    {
        return NoteController::imageResponse($this->ready->picture($request->param('name')) ?? throw new HttpException(404));
    }

    /** One set (key) or all that are not added yet. */
    public function publish(Request $request): Response
    {
        $waiting = array_column(array_filter($this->mine(), static fn (array $s): bool => $s['note_id'] === null), 'key');
        $one = $request->input('key');
        $keys = $one === '' ? $waiting : array_values(array_intersect($waiting, [$one]));
        $r = $this->ready->publish($keys, (int) $this->context->userId());
        if ($r['added'] > 0) {
            $this->session->flash('success', $r['added'] === 1
                ? 'Added. Everyone can read these notes in the free library now, and admitted students also get the exercises.'
                : $r['added'] . ' sets of notes added. Everyone can read them in the free library now, and admitted students also get the exercises.');
        }
        if ($r['left'] > 0) {
            $this->session->flash('info', $r['left'] . ' more are waiting, because one page may not work for too long. Press the button again.');
        }
        foreach (array_slice($r['errors'], 0, 5) as $error) {
            $this->session->flash('error', $error);
        }

        return Response::redirect('/studio/notes/ready');
    }

    /** A draft of the quiz, the assignment or the practical questions, among the assessments. */
    public function draft(Request $request): Response
    {
        $key = $request->param('key');
        $set = $this->ready->find($key);
        if ($set === null || !$this->context->canTeach($set['subject'])) {
            throw new HttpException(404);
        }
        $r = $this->ready->draft($key, $request->input('work'), (int) $this->context->userId());
        if ($r['id'] === null) {
            $this->session->flash('error', $r['error']);

            return Response::redirect('/studio/notes/ready/' . $key);
        }
        $this->session->flash('success', 'This is a draft that only tutors see. Change what you like, set the dates, then publish it.');

        return Response::redirect('/studio/assessments/' . $r['id']);
    }

    /** The new version of one set (key), or of all that have one. */
    public function renew(Request $request): Response
    {
        $old = array_column(array_filter($this->mine(), static fn (array $s): bool => $s['newer']), 'key');
        $one = $request->input('key');
        $r = $this->ready->renewAll($one === '' ? $old : array_values(array_intersect($old, [$one])), (int) $this->context->userId());
        if ($r['done'] > 0) {
            $this->session->flash('success', ($r['done'] === 1 ? 'The new version is in place.' : $r['done'] . ' sets have their new version.') . ' The old text is kept as a draft, called “(old version)”.');
        }
        if ($r['left'] > 0) {
            $this->session->flash('info', $r['left'] . ' more are waiting, because one page may not work for too long. Press the button again.');
        }
        foreach (array_slice($r['errors'], 0, 5) as $error) {
            $this->session->flash('error', $error);
        }

        return Response::redirect('/studio/notes/ready');
    }

    /** @return list<array<string, mixed>> */
    private function mine(): array
    {
        return array_values(array_filter($this->ready->all(), fn (array $s): bool => $this->context->canTeach($s['subject'])));
    }
}
