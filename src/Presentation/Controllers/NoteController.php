<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Community\CorrectionService;
use SmartCircle\Application\Community\DiscussionService;
use SmartCircle\Application\Drawings\DrawingService;
use SmartCircle\Application\Lessons\WatchService;
use SmartCircle\Application\Notes\NoteService;
use SmartCircle\Application\Notes\NoteSlides;
use SmartCircle\Application\Reviews\NoteReviewService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/** Students: read notes and slides, doing each checkpoint before the next part opens. */
final class NoteController
{
    public function __construct(
        private readonly NoteService $notes,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly ?NoteReviewService $reviews = null,
        private readonly ?DiscussionService $discussion = null,
        private readonly ?WatchService $watch = null,
        private readonly ?DrawingService $drawings = null,
        private readonly bool $pdfOn = true,
        private readonly ?CorrectionService $corrections = null,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('notes/index', [
            'title' => 'Notes & slides',
            'items' => $this->notes->listFor((int) $this->context->userId()),
            'names' => Subjects::NAMES,
        ]));
    }

    public function show(Request $request): Response
    {
        $r = $this->notes->read((int) $request->param('id'), (int) $this->context->userId()) ?? throw new HttpException(404);

        $id = (int) $r['note']['id'];
        $uid = (int) $this->context->userId();
        $thread = $r['locked'] ? null : $this->discussion?->thread($id, $uid, 'student', 'note');
        if ($thread !== null) {
            // A question can quote a part this student has not reached: it appears once that part is open.
            $open = array_map('intval', array_column($r['blocks'], 'id'));
            $thread['comments'] = array_values(array_filter($thread['comments'], static fn (array $c): bool => $r['hidden'] === 0 || $c['note_block_id'] === null || in_array((int) $c['note_block_id'], $open, true)));
        }

        $attempts = array_filter(array_column($r['locked'] ? [] : $r['blocks'], 'attempt'));

        return Response::html($this->view->render('notes/show', [
            'drawings' => array_reduce($attempts, fn (array $all, array $at): array => $all + ($this->drawings?->forSubmission((int) $at['submission']['id']) ?? []), []),
            'title' => (string) $r['note']['title'],
            'r' => $r,
            'thread' => $thread,
            'corrections' => $r['locked'] ? null : $this->corrections?->forPage('note', $id, $uid),
            'unsent' => $r['locked'] ? null : CorrectionController::takeUnsent($this->session, 'note', $id),
            'moments' => $r['locked'] ? [] : $this->watch?->momentsForNote($id, fn (?int $topic): bool => $topic === null || $topic === (int) $r['note']['topic_id'] || ($this->discussion?->topicOpen($topic, $uid) ?? false)) ?? [],
            'names' => Subjects::NAMES,
            'pdfOn' => $this->pdfOn,
            'approval' => $r['locked'] ? null : $this->reviews?->approval((int) $r['note']['id']),
        ]), $r['locked'] ? 403 : 200);
    }

    /** The same notes as slides. The reader decides what is open, so nothing after an unfinished exercise is sent. */
    public function slides(Request $request): Response
    {
        $r = $this->notes->read((int) $request->param('id'), (int) $this->context->userId()) ?? throw new HttpException(404);
        if ($r['locked']) {
            return Response::redirect('/notes/' . $r['note']['id']);
        }
        $open = array_values(array_filter($r['blocks'], static fn (array $b): bool => $b['type'] !== 'checkpoint' || $b['state'] !== 'submitted'));

        return Response::html($this->view->render('notes/slides', [
            'title' => $r['note']['title'] . ' (slides)',
            'note' => $r['note'],
            'slides' => NoteSlides::of($open, (string) $r['note']['title']),
            'base' => '/notes/' . $r['note']['id'],
            'crumb' => ['/notes', 'Notes & slides'],
            'canAsk' => $this->discussion !== null,
        ]));
    }

    public function submit(Request $request): Response
    {
        $noteId = (int) $request->param('id');
        $blockId = (int) $request->param('block');
        $all = $request->allInput();
        $res = $this->notes->submitCheckpoint($noteId, $blockId, (int) $this->context->userId(), is_array($all['answer'] ?? null) ? $all['answer'] : []);
        if ($res['error'] !== '') {
            $this->session->flash('error', $res['error']);
            if (isset($res['missing'])) {
                return Response::redirect('/notes/' . $noteId . '#q' . $res['missing']);
            }
        } else {
            $this->session->flash('success', $res['state'] === 'results'
                ? 'Well done! Your answers are marked: see what you got and why. The next part is open below.'
                : 'Well done! Exercise submitted. The tutor will mark your written answers soon. The next part is open below.');
        }

        return Response::redirect('/notes/' . $noteId . '#block-' . $blockId);
    }

    public function image(Request $request): Response
    {
        $path = $this->notes->imagePath((int) $request->param('id'), (int) $request->param('block'), $this->context->userId(), false)
            ?? throw new HttpException(404);

        return self::imageResponse($path);
    }

    public static function imageResponse(string $path): Response
    {
        $type = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return Response::files([$path], $type, (int) filesize($path))->withHeader('Cache-Control', 'private, max-age=86400');
    }
}
