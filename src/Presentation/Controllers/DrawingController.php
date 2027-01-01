<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Assessments\ExamService;
use SmartCircle\Application\Community\DiscussionService;
use SmartCircle\Application\Drawings\DrawingFile;
use SmartCircle\Application\Drawings\DrawingService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;

/**
 * The drawing page, and the drawings and photos that students add to their answers. The page itself knows nothing about
 * who draws or what for: the page that opens it says so, and receives the picture.
 */
final class DrawingController
{
    public function __construct(
        private readonly DrawingService $drawings,
        private readonly ExamService $exams,
        private readonly DiscussionService $discussion,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly bool $canvasOn,
    ) {
    }

    /** Opened inside our own pages only (never on another site), so it may be framed by them. */
    public function pad(Request $request): Response
    {
        if (!$this->canvasOn) {
            throw new HttpException(404);
        }

        return Response::html($this->view->render('sketch', ['title' => 'Drawing'], 'layouts/studio'))->withHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    /* ---------- Answers ---------- */

    public function save(Request $request): Response
    {
        $r = $this->drawings->saveAnswer((int) $request->param('id'), (int) $request->param('question'), $this->uid(), $this->drawings->read($request->json()));

        return self::saved($r);
    }

    /** Without JavaScript: a photo of the paper, sent together with the answers typed so far. */
    public function photo(Request $request): Response
    {
        $id = (int) $request->param('id');
        $question = (int) $request->param('question');
        $answers = $request->allInput()['answer'] ?? null;
        $this->exams->save($id, $this->uid(), is_array($answers) ? $answers : [], false);
        $file = $request->file('photo_' . $question);
        $picture = $file !== null && $file->ok() && $file->size <= 9 * 1024 * 1024 ? DrawingFile::photo((string) file_get_contents($file->tmpPath)) : null;
        $r = $this->drawings->saveAnswer($id, $question, $this->uid(), ['error' => $picture === null ? 'Choose a clear photo first (JPG or PNG).' : '', 'picture' => $picture, 'strokes' => null, 'key' => null, 'kind' => 'photo']);
        $this->session->flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Your photo is added.' : $r['error']);
        $v = $this->exams->forStudent($id, $this->uid());
        $a = $v['assessment'] ?? null;

        return Response::redirect(!empty($a['note_id']) ? '/notes/' . $a['note_id'] : '/assessments/' . $id . (($v['state'] ?? '') === 'results' ? '/result' : '/take') . '#q' . $question);
    }

    public function remove(Request $request): Response
    {
        $error = $this->drawings->removeAnswer((int) $request->param('id'), $this->uid());

        return Response::json(['ok' => $error === '', 'error' => $error], $error === '' ? 200 : 422);
    }

    /* ---------- Opening ---------- */

    public function show(Request $request): Response
    {
        return self::picture($this->drawings->file($this->drawing($request)));
    }

    public function marks(Request $request): Response
    {
        return self::picture($this->drawings->file($this->drawing($request), true));
    }

    /** The strokes, to open a drawing again; with ?marks=1 the tutor's own writing over it. */
    public function strokes(Request $request): Response
    {
        $d = $this->drawing($request);
        $teacher = in_array($this->context->role(), ['tutor', 'team'], true);
        if (!$teacher && (int) $d['user_id'] !== $this->uid()) {
            throw new HttpException(404);
        }

        return self::strokesResponse($this->drawings->strokes((int) $d['id'], $teacher && $request->query('marks') === '1'));
    }

    public static function strokesResponse(string $json): Response
    {
        return new Response('{"strokes":' . $json . '}', 200, ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'private, no-store']);
    }

    public static function picture(?string $path): Response
    {
        if ($path === null) {
            throw new HttpException(404);
        }

        return Response::files([$path], str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg', (int) filesize($path));
    }

    /** @param array{ok: bool, error: string, id: ?int, stage: string} $r */
    public static function saved(array $r): Response
    {
        return Response::json($r, $r['ok'] ? 200 : 422);
    }

    /* ---------- Marking ---------- */

    public function saveMarks(Request $request): Response
    {
        $error = $this->drawings->saveMarks((int) $request->param('id'), (int) $request->param('drawing'), $this->uid(), $this->drawings->read($request->json()));

        return Response::json(['ok' => $error === '', 'error' => $error], $error === '' ? 200 : 422);
    }

    public function clearMarks(Request $request): Response
    {
        $this->drawings->clearMarks((int) $request->param('id'), (int) $request->param('drawing'));

        return Response::json(['ok' => true, 'error' => '']);
    }

    /** @return array<string, mixed> */
    private function drawing(Request $request): array
    {
        $role = (string) $this->context->role();

        return $this->drawings->open((int) $request->param('id'), $this->uid(), $role, $this->context->canTeach(...),
            fn (string $type, int $place): bool => $this->discussion->place($type, $place, $this->uid(), $role) !== null) ?? throw new HttpException(404);
    }

    private function uid(): int
    {
        return (int) $this->context->userId();
    }
}
