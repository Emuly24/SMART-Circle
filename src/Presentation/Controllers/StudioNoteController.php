<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Booklets\BookletService;
use SmartCircle\Application\Notes\NoteImport;
use SmartCircle\Application\Notes\NoteService;
use SmartCircle\Application\Notes\NoteSlides;
use SmartCircle\Application\Reviews\NoteCommentService;
use SmartCircle\Application\Reviews\NoteReviewService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\NoteMarkup;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\ReferenceTables;
use SmartCircle\Support\Subjects;

/** Tutor: write notes and slides, and place checkpoint exercises in them. */
final class StudioNoteController
{
    private const FIELDS = ['kind', 'title', 'form', 'subject', 'topic_id', 'summary'];

    public function __construct(
        private readonly NoteService $notes,
        private readonly TopicService $topics,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly ?NoteReviewService $reviews = null,
        private readonly ?NoteImport $import = null,
        private readonly ?NoteCommentService $comments = null,
    ) {
    }

    private ?BookletService $booklets = null;
    private bool $pdfOn = true;

    public function setBooklets(BookletService $booklets, bool $pdfOn): void
    {
        $this->booklets = $booklets;
        $this->pdfOn = $pdfOn;
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('studio/notes/index', [
            'title' => 'Notes & slides',
            'notes' => array_values(array_filter($this->notes->all(), fn (array $n): bool => $this->context->canTeach((string) $n['subject']))),
            'names' => $this->subjectNames(),
            'kinds' => NoteService::KINDS,
        ]));
    }

    public function create(Request $request): Response
    {
        if (!$request->isPost()) {
            return $this->detailsPage(['id' => null, 'kind' => 'notes', 'form' => 1, 'subject' => array_key_first($this->subjectNames())], []);
        }
        $input = $this->input($request);
        $r = $this->notes->save(null, $input, (int) $this->context->userId());
        if ($r['errors'] !== []) {
            return $this->detailsPage(['id' => null] + $input, $r['errors'], 422);
        }
        $this->session->flash('success', 'Created. Now add your notes, slides and checkpoints.');

        return Response::redirect('/studio/notes/' . $r['id']);
    }

    /** "Send me your notes": a document becomes a draft. */
    public function import(Request $request): Response
    {
        $input = $request->isPost() ? $this->input($request) : ['kind' => 'notes', 'form' => 1, 'subject' => array_key_first($this->subjectNames())];
        $errors = [];
        if ($request->isPost() && $this->import !== null) {
            $r = $this->import->create($input, $request->file('document'), $request->input('pasted'), (int) $this->context->userId());
            if ($r['errors'] === []) {
                foreach ($r['report'] as $i => $line) {
                    $this->session->flash($i === 0 ? 'success' : 'info', $line);
                }

                return Response::redirect('/studio/notes/' . $r['id'] . '?made=1');
            }
            $errors = $r['errors'];
        }

        return $this->detailsPage($input, $errors, $errors === [] ? 200 : 422, 'studio/notes/import', ['title' => 'Send me your notes', 'pasted' => $request->input('pasted')]);
    }

    public function guide(Request $request): Response
    {
        return Response::html($this->view->render('studio/notes/guide', ['title' => 'Formatting guide']));
    }

    /** How a text will look, before it is saved (JSON). */
    public function preview(Request $request): Response
    {
        return Response::json(['html' => NoteMarkup::render(mb_substr($request->input('body'), 0, 60000))]);
    }

    public function edit(Request $request): Response
    {
        return $this->editor($this->noteOr404($request), [], 200, ctype_digit($request->query('after')) ? (int) $request->query('after') : null, $request->query('made') === '1', $request->query('publish') === '1');
    }

    public function update(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $input = $this->input($request);
        $r = $this->notes->save((int) $note['id'], $input, (int) $this->context->userId());
        if ($r['errors'] !== []) {
            return $this->editor(array_merge($note, $input), $r['errors'], 422);
        }
        $this->session->flash('success', 'Details saved.');

        return Response::redirect('/studio/notes/' . $note['id']);
    }

    public function addText(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $this->flash($this->notes->addText((int) $note['id'], $request->input('body'), $this->after($request)), 'Section added.');

        return $this->added($request, (int) $note['id']);
    }

    public function addImage(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $this->flash($this->notes->addImage((int) $note['id'], $request->file('image'), $request->input('caption'), $request->input('align', 'center'), $request->input('alt'), $this->after($request)), 'Picture added.');

        return $this->added($request, (int) $note['id']);
    }

    public function addCheckpoint(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $assessmentId = $this->notes->addCheckpoint((int) $note['id'], $request->input('final') === '1', (int) $this->context->userId(), $this->after($request));
        $this->session->flash('success', 'Checkpoint added. Now choose its questions from the bank.');

        return Response::redirect('/studio/assessments/' . $assessmentId);
    }

    public function updateBlock(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $this->flash($this->notes->updateBlock((int) $note['id'], (int) $request->param('block'), $request->input('body'), array_key_exists('alt', $request->allInput()) ? $request->input('alt') : null), 'Saved.');

        return Response::redirect('/studio/notes/' . $note['id'] . '#block-' . (int) $request->param('block'));
    }

    public function alignBlock(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $this->flash($this->notes->setAlign((int) $note['id'], (int) $request->param('block'), $request->input('align')), 'Saved.');

        return Response::redirect('/studio/notes/' . $note['id'] . '#block-' . (int) $request->param('block'));
    }

    public function deleteBlock(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $this->flash($this->notes->deleteBlock((int) $note['id'], (int) $request->param('block')), 'Removed.');

        return Response::redirect('/studio/notes/' . $note['id']);
    }

    public function moveBlock(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $this->notes->moveBlock((int) $note['id'], (int) $request->param('block'), $request->input('direction') === 'up' ? -1 : 1);

        return Response::redirect('/studio/notes/' . $note['id'] . '#block-' . (int) $request->param('block'));
    }

    /** The whole new order in one request (dragging). */
    public function reorder(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $error = $this->notes->reorder((int) $note['id'], array_map('intval', $request->inputList('ids')));
        if (str_contains($request->header('Accept'), 'application/json')) {
            return Response::json(['error' => $error], $error === '' ? 200 : 409);
        }
        $this->flash($error, 'New order saved.');

        return Response::redirect('/studio/notes/' . $note['id']);
    }

    /** Where to put a new part: after this one, 0 = first, null = at the end. */
    private function after(Request $request): ?int
    {
        return ctype_digit($request->input('after')) ? (int) $request->input('after') : null;
    }

    /** Stay where the writer is: after a part put in the middle, the next one goes under it. */
    private function added(Request $request, int $noteId): Response
    {
        $newest = $this->after($request) !== null ? $this->notes->newestBlock($noteId) : null;

        return Response::redirect('/studio/notes/' . $noteId . ($newest !== null ? '?after=' . $newest : '') . '#add');
    }

    /** The same notes as slides, each with its own words to edit. */
    public function slides(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $blocks = $this->notes->blocksForEditor((int) $note['id']);

        return Response::html($this->view->render('studio/notes/slides', [
            'title' => $note['title'] . ' (slides)',
            'note' => $note,
            'slides' => NoteSlides::of($blocks, (string) $note['title']),
            'bodies' => array_map('strval', array_column($blocks, 'body', 'id')),
        ]));
    }

    public function updateSlide(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $error = $this->notes->updateSlide((int) $note['id'], (int) $request->input('block'), (int) $request->input('from'), (int) $request->input('to'), $request->input('seen'), $request->input('body'));
        $this->flash($error, 'Saved, in the notes too.');
        $at = max(1, (int) $request->input('slide'));

        return Response::redirect('/studio/notes/' . $note['id'] . '/slides#edit-' . $at);
    }

    public function action(Request $request): Response
    {
        $note = $this->noteOr404($request);
        $id = (int) $note['id'];
        switch ($request->param('action')) {
            case 'publish':
                // The button on the page asks for the checklist first, if something on it is still open.
                if ($request->input('check') === '1' && array_intersect(array_column($this->checklist($note), 'state'), ['needed', 'suggested']) !== []) {
                    return Response::redirect('/studio/notes/' . $id . '?publish=1#booklet');
                }
                $this->flash($this->notes->publish($id), 'Published. Students whose school has taught this topic have been told.');
                break;
            case 'unpublish':
                $this->notes->unpublish($id);
                $this->session->flash('info', 'Unpublished. Students can no longer open it.');
                break;
            case 'as-slides':
            case 'as-notes':
                $slides = $request->param('action') === 'as-slides';
                $this->notes->setKind($id, $slides ? 'slides' : 'notes');
                $this->session->flash('success', $slides ? 'These open as slides now. The text is the same, and students can still read it as notes.' : 'These open as written notes now. Students can still see them as slides.');
                break;
            case 'delete':
                $error = $this->notes->delete($id);
                if ($error === '') {
                    $this->session->flash('info', 'Deleted.');
                    return Response::redirect('/studio/notes');
                }
                $this->session->flash('error', $error);
                break;
            default:
                throw new HttpException(404);
        }

        return Response::redirect('/studio/notes/' . $id);
    }

    public function image(Request $request): Response
    {
        $path = $this->notes->imagePath((int) $request->param('id'), (int) $request->param('block'), $this->context->userId(), true)
            ?? throw new HttpException(404);

        return NoteController::imageResponse($path);
    }

    private function flash(string $error, string $success): void
    {
        $this->session->flash(...($error === '' ? ['success', $success] : ['error', $error]));
    }

    /** @param array<string, mixed> $note @param array<string, string> $errors */
    private function editor(array $note, array $errors, int $status = 200, ?int $after = null, bool $made = false, bool $publishing = false): Response
    {
        return Response::html($this->view->render('studio/notes/edit', [
            'title' => (string) $note['title'],
            'note' => $note,
            'blocks' => $blocks = $this->notes->blocksForEditor((int) $note['id']),
            'advice' => NoteSlides::advice($blocks, (string) $note['title']),
            'made' => $made,
            'booklet' => $this->booklets === null ? null : [
                'details' => $this->booklets->details($note, $blocks), 'checklist' => $this->checklist($note), 'files' => $this->booklets->files((int) $note['id']),
                'publishing' => $publishing && $note['status'] !== 'published', 'pdfOn' => $this->pdfOn,
            ],
            'after' => $after,
            'errors' => $errors,
            'names' => $this->subjectNames(),
            'kinds' => NoteService::KINDS,
            'topicOptions' => $this->topics->optionsFor((int) $note['form'], (string) $note['subject']),
            'review' => $this->reviews?->state((int) $note['id']),
            'reviewHistory' => $this->reviews?->history((int) $note['id']) ?? [],
            'threads' => $this->comments?->threads((int) $note['id']),
        ]), $status);
    }

    /** @param array<string, mixed> $note @param array<string, string> $errors @param array<string, mixed> $more */
    private function detailsPage(array $note, array $errors, int $status = 200, string $template = 'studio/notes/new', array $more = []): Response
    {
        return Response::html($this->view->render($template, $more + [
            'title' => 'New notes or slides',
            'note' => $note,
            'errors' => $errors,
            'names' => $this->subjectNames(),
            'kinds' => NoteService::KINDS,
            'topicOptions' => $this->topics->optionsFor((int) ($note['form'] ?? 0), (string) ($note['subject'] ?? '')),
        ]), $status);
    }

    /** @return array<string, string> */
    private function input(Request $request): array
    {
        $in = [];
        foreach (self::FIELDS as $f) {
            $in[$f] = $request->input($f);
        }

        return $in;
    }

    /** @return array<string, mixed> */
    private function noteOr404(Request $request): array
    {
        return $this->notes->find((int) $request->param('id')) ?? throw new HttpException(404);
    }

    /** @param array<string, mixed> $note @return list<array<string, string>> empty when booklets have no details */
    private function checklist(array $note): array
    {
        return $this->booklets !== null && $this->booklets->editable()
            ? BookletService::checklist($note, $this->booklets->details($note, $this->notes->blocksForEditor((int) $note['id']))) : [];
    }

    /** Subjects this person may choose (team tutors: only their own). @return array<string, string> */
    private function subjectNames(): array
    {
        $scope = $this->context->subjects();

        return $scope === null ? Subjects::NAMES : array_intersect_key(Subjects::NAMES, array_flip($scope));
    }
}
