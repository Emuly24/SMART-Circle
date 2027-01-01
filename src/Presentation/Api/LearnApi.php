<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

use SmartCircle\Application\Api\MemberFeed;
use SmartCircle\Application\Api\Shapes;
use SmartCircle\Application\Assessments\ExamService;
use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Application\Assessments\RecheckService;
use SmartCircle\Application\Lessons\LessonService;
use SmartCircle\Application\Lessons\WatchService;
use SmartCircle\Application\Notes\NoteService;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Application\Topics\RequestService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Presentation\Controllers\NoteController;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;

/** Topics, requests, lessons, notes, exams and search, for the signed-in student (lessons also for the tutor). */
final class LearnApi
{
    private const CLOSED = 'This opens when your school has taught the topic.';

    public function __construct(
        private readonly MemberFeed $feed,
        private readonly TopicService $topics,
        private readonly RequestService $requests,
        private readonly AccessService $access,
        private readonly LessonService $lessons,
        private readonly WatchService $watch,
        private readonly NoteService $notes,
        private readonly ExamService $exams,
        private readonly RecheckService $rechecks,
        private readonly Context $context,
    ) {
    }

    private function uid(): int
    {
        return (int) $this->context->userId();
    }

    private function role(): string
    {
        return (string) $this->context->role();
    }

    /* ---------- Topics ---------- */

    /** @return array<string, mixed> */
    public function topics(Request $request): array
    {
        return Page::of($this->feed->topics($this->uid()), $request);
    }

    /** @return array<string, mixed> */
    public function topic(Request $request): array
    {
        $id = (int) $request->param('id');
        foreach ($this->feed->topics($this->uid()) as $t) {
            if ($t['id'] === $id) {
                return ['data' => $t + ['lesson_list' => array_values(array_filter($this->feed->lessons($this->uid(), 'student'), static fn (array $l): bool => $l['topic_id'] === $id))]];
            }
        }

        throw ApiException::gone();
    }

    /** @return array<string, mixed> */
    public function requests(Request $request): array
    {
        return Page::of($this->feed->requests($this->uid()), $request);
    }

    /** @return array<string, mixed> */
    public function ask(Request $request): array
    {
        $in = new Body($request);
        $r = $this->requests->request($in->int('topic_id'), $this->uid(), (array) $this->topics->studentProfile($this->uid()),
            ['struggle_type' => $in->text('struggle_type'), 'details' => $in->text('details'), 'exception_reason' => $in->text('exception_reason')]);
        if ($r['errors'] !== []) {
            throw ApiException::invalid($r['errors']);
        }

        return ['data' => ['outcome' => $r['outcome']]];
    }

    /* ---------- Lessons ---------- */

    /** @return array<string, mixed> */
    public function lessons(Request $request): array
    {
        return Page::of($this->feed->lessons($this->uid(), $this->role()), $request);
    }

    /** @return array<string, mixed> */
    public function lesson(Request $request): array
    {
        $r = $this->open($request);
        $student = $this->role() === 'student';
        if ($student) {
            $this->access->recordView($this->uid(), (int) $r['lesson']['id'], (string) $r['access']['basis']);
        }
        $extras = $this->watch->forPlayer((int) $r['lesson']['id'], $student ? $this->uid() : null, (int) $r['lesson']['duration_ms']);

        return ['data' => Shapes::lesson($r['lesson'], $r['access']) + [
            'chapters' => array_map(static fn (array $c): array => ['at' => (int) $c['t'], 'title' => (string) $c['title']], $extras['chapters']),
            'captions' => $extras['captions'],
            'presenter' => $extras['speaker']['name'] ?? null,
            'resume_at' => $extras['resume'],
        ]];
    }

    public function lessonFile(Request $request): Response
    {
        $lesson = $this->open($request)['lesson'];
        $parts = $this->lessons->fileParts((int) $lesson['id']);
        if ($parts === []) {
            throw ApiException::gone('This lesson file is missing on the server.');
        }
        $total = (int) $lesson['size_bytes'];
        $tag = '"' . substr((string) $lesson['sha256'], 0, 24) . '"';
        $head = static fn (Response $r): Response => $r->withHeader('ETag', $tag)->withHeader('Accept-Ranges', 'bytes')->withHeader('Cache-Control', 'private, no-cache');
        if ($request->header('If-None-Match') === $tag) {
            return $head(Response::files([], 'application/octet-stream', 0))->notModified();
        }
        $same = $request->header('If-Range');
        $range = $same === '' || $same === $tag ? self::range($request->header('Range'), $total) : null;
        if ($range === []) {
            return ApiException::error(416, 'bad_range', 'That part does not exist.')->withHeader('Content-Range', 'bytes */' . $total);
        }

        return $head($range === null ? Response::files($parts, 'application/octet-stream', $total) : Response::range($parts, 'application/octet-stream', $total, $range[0], $range[1]));
    }

    /**
     * Pure: the bytes a "Range" header asks for. null: send everything (no header, or one this site does not follow); []: there are no such bytes.
     * @return array{0: int, 1: int}|array{}|null
     */
    public static function range(string $header, int $total): ?array
    {
        if (preg_match('/^bytes=(\d{0,15})-(\d{0,15})$/', trim($header), $m) !== 1 || ($m[1] === '' && $m[2] === '')) {
            return null;
        }
        if ($m[1] === '') {
            $from = max(0, $total - (int) $m[2]);
            $to = $total - 1;
        } else {
            $from = (int) $m[1];
            $to = $m[2] === '' ? $total - 1 : min((int) $m[2], $total - 1);
        }

        return $from > $to || $from >= $total ? [] : [$from, $to];
    }

    /** @return array<string, mixed> */
    public function progress(Request $request): array
    {
        $lesson = $this->open($request)['lesson'];
        $in = new Body($request);
        $this->watch->progress($this->uid(), (int) $lesson['id'], (int) $lesson['duration_ms'], $in->int('position'), $in->int('furthest'));

        return ['data' => ['saved' => true]];
    }

    /** @return array{lesson: array<string, mixed>, access: array<string, mixed>} */
    private function open(Request $request): array
    {
        $r = $this->feed->lesson((int) $request->param('id'), $this->uid(), $this->role()) ?? throw ApiException::gone();

        return $r['access']['open'] ? $r : throw new ApiException(403, 'not_open_yet', self::CLOSED);
    }

    /* ---------- Notes ---------- */

    /** @return array<string, mixed> */
    public function notes(Request $request): array
    {
        return Page::of($this->feed->notes($this->uid()), $request);
    }

    /** @return array<string, mixed> */
    public function note(Request $request): array
    {
        $r = $this->notes->read((int) $request->param('id'), $this->uid()) ?? throw ApiException::gone();
        if ($r['locked']) {
            throw new ApiException(403, 'not_open_yet', self::CLOSED);
        }

        return ['data' => Shapes::note($r['note']) + ['blocks' => array_map(Shapes::block(...), $r['blocks']), 'blocks_after_exercise' => $r['hidden']]];
    }

    public function noteImage(Request $request): Response
    {
        return NoteController::imageResponse($this->notes->imagePath((int) $request->param('id'), (int) $request->param('block'), $this->uid(), false) ?? throw ApiException::gone());
    }

    /** @return array<string, mixed> */
    public function exercise(Request $request): array
    {
        $r = $this->notes->submitCheckpoint((int) $request->param('id'), (int) $request->param('block'), $this->uid(), (new Body($request))->object('answers'));
        if ($r['error'] !== '') {
            throw new ApiException(422, 'not_possible', $r['error']);
        }

        return ['data' => ['state' => $r['state']]];
    }

    /* ---------- Exams and assignments ---------- */

    /** @return array<string, mixed> */
    public function assessments(Request $request): array
    {
        return Page::of($this->feed->assessments($this->uid()), $request);
    }

    /** @return array<string, mixed> */
    public function assessment(Request $request): array
    {
        $id = (int) $request->param('id');
        $v = $this->exams->forStudent($id, $this->uid()) ?? throw ApiException::gone();
        $out = Shapes::assessment(['state' => $v['state'], 'submission' => $v['submission']] + $v['assessment']);
        $a = $this->exams->attempt($id, $this->uid());

        return ['data' => $a === null ? $out : $out + ['questions' => array_map(Shapes::question(...), $a['questions']), 'answers' => (object) $a['answers'], 'seconds_left' => $a['seconds_left']]];
    }

    /** @return array<string, mixed> */
    public function start(Request $request): array
    {
        $error = $this->exams->start((int) $request->param('id'), $this->uid());
        if ($error !== '') {
            throw new ApiException(422, 'not_possible', $error);
        }

        return $this->assessment($request);
    }

    /** @return array<string, mixed> */
    public function answers(Request $request): array
    {
        $in = new Body($request);
        $r = $this->exams->save((int) $request->param('id'), $this->uid(), $in->object('answers'), $in->bool('hand_in') === true);
        if ($r['error'] !== '') {
            throw new ApiException(422, 'not_possible', $r['error']);
        }

        return ['data' => ['state' => $r['state'], 'late' => $r['late']]];
    }

    /** @return array<string, mixed> */
    public function result(Request $request): array
    {
        $r = $this->exams->result((int) $request->param('id'), $this->uid()) ?? throw ApiException::gone('There is no result yet.');
        $questions = [];
        foreach ($r['questions'] as $q) {
            $ans = $r['answers'][(int) $q['id']] ?? [];
            $questions[] = Shapes::marked($q, $ans, Feedback::status((float) ($ans['manual_score'] ?? $ans['auto_score'] ?? 0), (float) $q['max_marks']));
        }

        return ['data' => ['id' => (int) $r['assessment']['id'], 'title' => (string) $r['assessment']['title'], 'score' => (float) $r['submission']['score'],
            'max' => (float) $r['submission']['max_score'], 'questions' => $questions]];
    }

    /** @return array<string, mixed> */
    public function recheck(Request $request): array
    {
        $in = new Body($request);
        $error = $this->rechecks->request((int) $request->param('id'), $this->uid(), $in->int('question_id'), $in->text('reason'));
        if ($error !== '') {
            throw new ApiException(422, 'not_possible', $error);
        }

        return ['data' => ['sent' => true]];
    }

    /** @return array<string, mixed> */
    public function search(Request $request): array
    {
        $words = mb_substr(trim($request->query('q')), 0, 100);
        if (mb_strlen($words) < 2) {
            throw new ApiException(422, 'invalid', 'Type at least two letters.', 'q');
        }

        return ['data' => $this->feed->search($this->uid(), $words), 'next_cursor' => null];
    }
}
