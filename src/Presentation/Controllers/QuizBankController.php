<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Admissions\QuizBank;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/** Tutor: the entry quiz questions. */
final class QuizBankController
{
    public function __construct(
        private readonly QuizBank $bank,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        if (($later = $this->notReady()) !== null) {
            return $later;
        }
        [$level, $subject] = self::place($request->query('level'), $request->query('subject'));

        return Response::html($this->view->render('studio/quiz/index', [
            'title' => 'Entry quiz questions',
            'level' => $level,
            'subject' => $subject,
            'counts' => $this->bank->counts(),
            'questions' => $this->bank->list($level, $subject),
            'names' => Subjects::NAMES,
        ]));
    }

    public function create(Request $request): Response
    {
        [$level, $subject] = self::place($request->query('level'), $request->query('subject'));

        return $this->notReady() ?? $this->form(['id' => null, 'form' => $level, 'subject' => $subject, 'topic_id' => 0, 'question' => '', 'option_a' => '', 'option_b' => '',
            'option_c' => '', 'option_d' => '', 'correct' => '', 'explanation' => '', 'is_active' => 1, 'is_draft' => 0, 'used' => 0], []);
    }

    public function edit(Request $request): Response
    {
        return $this->notReady() ?? $this->form($this->question($request), []);
    }

    public function save(Request $request): Response
    {
        if (($later = $this->notReady()) !== null) {
            return $later;
        }
        $id = $request->param('id') !== '' ? (int) $this->question($request)['id'] : null;
        $input = $request->allInput();
        $result = $this->bank->save($id, $input);
        if ($result['errors'] !== []) {
            $old = $id !== null ? $this->question($request) : ['id' => null, 'is_draft' => 0, 'used' => 0];
            $typed = [];
            foreach (['form', 'subject', 'topic_id', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct', 'explanation', 'is_active'] as $k) {
                $typed[$k] = is_string($input[$k] ?? null) ? $input[$k] : '';
            }

            return $this->form([...$old, ...$typed], $result['errors'], 422);
        }
        $this->session->flash('success', 'Question saved.');

        return Response::redirect(self::url((int) $input['form'], (string) $input['subject']) . '#q' . $result['id']);
    }

    public function approve(Request $request): Response
    {
        [$level, $subject] = self::place($request->input('level'), $request->input('subject'));
        $ids = array_map('intval', $request->inputList('ids'));
        $this->bank->approve($ids);
        $this->session->flash($ids === [] ? 'info' : 'success', $ids === [] ? 'Tick the questions to approve.' : (count($ids) === 1 ? 'Approved. Applicants can now get this question.' : count($ids) . ' questions approved. Applicants can now get them.'));

        return Response::redirect(self::url($level, $subject));
    }

    public function delete(Request $request): Response
    {
        $q = $this->question($request);
        $gone = $this->bank->delete((int) $q['id']);
        $this->session->flash($gone ? 'success' : 'error', $gone ? 'Question deleted.' : 'Applicants have answered this question, so it stays with their results. Switch it off instead.');

        return Response::redirect($gone ? self::url((int) $q['form'], (string) $q['subject']) : '/studio/quiz/' . $q['id']);
    }

    private function notReady(): ?Response
    {
        if ($this->bank->ready()) {
            return null;
        }
        $this->session->flash('info', 'Press “Update database” first: the entry quiz questions need it.');

        return Response::redirect('/dashboard');
    }

    /** @param array<string, mixed> $q @param array<string, string> $errors */
    private function form(array $q, array $errors, int $status = 200): Response
    {
        return Response::html($this->view->render('studio/quiz/edit', [
            'title' => $q['id'] === null ? 'New quiz question' : 'Quiz question',
            'q' => $q,
            'errors' => $errors,
            'names' => Subjects::NAMES,
            'levels' => QuizBank::LEVELS,
            'topicOptions' => $this->bank->topicOptions((int) $q['form'], (string) $q['subject']),
        ]), $status);
    }

    /** @return array<string, mixed> */
    private function question(Request $request): array
    {
        return $this->bank->find((int) $request->param('id')) ?? throw new HttpException(404, 'Question not found.');
    }

    /** @return array{0: int, 1: string} */
    private static function place(string $level, string $subject): array
    {
        return [isset(QuizBank::LEVELS[(int) $level]) ? (int) $level : 0, isset(Subjects::NAMES[$subject]) ? $subject : 'mathematics'];
    }

    private static function url(int $level, string $subject): string
    {
        return '/studio/quiz?level=' . $level . '&subject=' . $subject;
    }
}
