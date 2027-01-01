<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

use SmartCircle\Application\Alumni\AlumniBridgeService;
use SmartCircle\Application\Api\Shapes;
use SmartCircle\Application\Guardians\GuardianService;
use SmartCircle\Application\Library\LibraryService;
use SmartCircle\Application\Partners\ClassService;
use SmartCircle\Application\Partners\HeadTeacherService;
use SmartCircle\Application\Partners\PartnerService;
use SmartCircle\Application\Partners\SchoolService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Support\Subjects;

/** The public library, guardians, partner teachers, head teachers and alumni. */
final class PeopleApi
{
    /** @param \Closure(string): bool $flag */
    public function __construct(
        private readonly LibraryService $library,
        private readonly GuardianService $guardians,
        private readonly PartnerService $partners,
        private readonly SchoolService $schools,
        private readonly ClassService $classes,
        private readonly HeadTeacherService $heads,
        private readonly AlumniBridgeService $bridge,
        private readonly TopicService $topics,
        private readonly Context $context,
        private readonly \Closure $flag,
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

    /** @return array<string, mixed> */
    public function description(Request $request): array
    {
        return ApiRoutes::openApi('1.0.0', $this->flag);
    }

    /* ---------- Free for everyone ---------- */

    /** @return array<string, mixed> */
    public function library(Request $request): array
    {
        $form = $request->query('form');
        $subject = $request->query('subject');

        return Page::of(array_map(Shapes::libraryNote(...), $this->library->browse(in_array($form, ['1', '2', '3', '4'], true) ? (int) $form : null,
            isset(Subjects::NAMES[$subject]) ? $subject : null)['notes']), $request);
    }

    /** @return array<string, mixed> */
    public function libraryNote(Request $request): array
    {
        $n = $this->library->note((int) $request->param('id')) ?? throw ApiException::gone();
        $blocks = [];
        foreach ($n['blocks'] as $b) {
            $blocks[] = ['id' => (int) $b['id'], 'type' => (string) $b['type']] + ($b['type'] === 'image' ? ['caption' => $b['body'], 'alt' => $b['alt'] ?? null] : ['body' => (string) $b['body']]);
        }

        return ['data' => Shapes::libraryNote($n) + ['blocks' => $blocks]];
    }

    /* ---------- Guardians ---------- */

    /** @return array<string, mixed> */
    public function guardian(Request $request): array
    {
        $g = $this->guardians->byToken($request->param('token')) ?? throw ApiException::gone('This link is not valid. Please ask the tutor for a new one.');

        return ['data' => ['student' => $g['first'], 'language' => $g['lang'], 'status' => $g['status']]];
    }

    /** @return array<string, mixed> */
    public function guardianAnswer(Request $request): array
    {
        $knows = (new Body($request))->bool('knows') ?? throw new ApiException(422, 'invalid', 'Say true or false.', 'knows');
        if (!$this->guardians->answer($request->param('token'), $knows)) {
            throw ApiException::gone('This link is not valid. Please ask the tutor for a new one.');
        }

        return ['data' => ['saved' => true]];
    }

    /* ---------- Schools ---------- */

    /** @return array{0: int, 1: string} */
    private function formSubject(string $form, string $subject): array
    {
        $mine = $this->partners->find($this->uid())['subject_list'] ?? [];
        if (!in_array($form, ['1', '2', '3', '4'], true)) {
            throw new ApiException(422, 'invalid', 'Choose a form from 1 to 4.', 'form');
        }
        if (!in_array($subject, $mine, true)) {
            throw new ApiException(422, 'invalid', 'Choose one of your subjects.', 'subject');
        }

        return [(int) $form, $subject];
    }

    /** @return array<string, mixed> */
    public function coverage(Request $request): array
    {
        [$form, $subject] = $this->formSubject($request->query('form'), $request->query('subject'));
        $topics = [];
        foreach ($this->schools->coverageTree((int) $this->context->schoolId(), $form, $subject) as $t) {
            foreach ([$t, ...$t['children']] as $row) {
                $topics[] = ['id' => (int) $row['id'], 'parent_id' => $row['parent_id'] === null ? null : (int) $row['parent_id'], 'title' => (string) $row['title'], 'status' => (string) $row['coverage']];
            }
        }

        return ['data' => ['form' => $form, 'subject' => $subject, 'topics' => $topics]];
    }

    /** @return array<string, mixed> */
    public function saveCoverage(Request $request): array
    {
        $in = new Body($request);
        [$form, $subject] = $this->formSubject($in->text('form'), $in->text('subject'));
        $n = $this->schools->saveCoverage((int) $this->context->schoolId(), $form, $subject, $in->object('topics'), $this->uid(), 'partner', $in->text('reason'))
            ?? throw new ApiException(422, 'invalid', 'Say why a topic that was taught is taken back.', 'reason');

        return ['data' => ['marked' => $n]];
    }

    /** @return array<string, mixed> */
    public function classes(Request $request): array
    {
        return Page::of(array_map(static fn (array $c): array => ['id' => (int) $c['id'], 'form' => (int) $c['form'], 'name' => (string) $c['name'], 'subjects' => $c['subject_list']],
            $this->classes->mine($this->uid())), $request);
    }

    /** @return array<string, mixed> */
    public function school(Request $request): array
    {
        $o = $this->heads->overview((int) $this->context->schoolId()) ?? throw ApiException::gone();

        return ['data' => ['school' => (string) $o['school']['name'], 'students' => (int) $o['students'], 'last_report_at' => Shapes::time($o['fresh']['last']), 'needs' => $o['needs'],
            'subjects' => $o['report']['rows'], 'active' => (object) $o['report']['active']]];
    }

    /* ---------- Alumni Bridge ---------- */

    /** @return array<string, mixed> */
    public function guides(Request $request): array
    {
        return Page::of(array_map(Shapes::guide(...), $this->bridge->guides(false)), $request);
    }

    /** @return array<string, mixed> */
    public function stories(Request $request): array
    {
        return Page::of(array_map(Shapes::story(...), $this->bridge->stories('members')), $request);
    }

    /** @return array<string, mixed> */
    public function questions(Request $request): array
    {
        return Page::of(array_map(Shapes::helpQuestion(...), $this->bridge->questions($this->role(), $this->uid())), $request);
    }

    /** @return array<string, mixed> */
    public function question(Request $request): array
    {
        $q = $this->bridge->question((int) $request->param('id'), $this->role(), $this->uid()) ?? throw ApiException::gone();

        return ['data' => Shapes::helpQuestion($q['question']) + ['may_answer' => $q['voice'], 'answer_list' => array_map(Shapes::helpAnswer(...), $q['answers'])]];
    }

    /** @return array<string, mixed> */
    public function askAlumni(Request $request): array
    {
        $in = new Body($request);
        $form = $this->role() === 'student' ? (int) ($this->topics->studentProfile($this->uid())['form'] ?? 0) : null;
        $r = $this->bridge->ask($this->uid(), $this->role(), $form, $in->text('topic'), $in->text('question'));
        if ($r['error'] !== '') {
            throw new ApiException(422, 'invalid', $r['error']);
        }

        return ['data' => ['id' => $r['id']]];
    }

    /** @return array<string, mixed> */
    public function answerAlumni(Request $request): array
    {
        $in = new Body($request);
        $error = $this->bridge->answer((int) $request->param('id'), $in->text('body'), $in->int('guide_id'), $this->uid(), $this->role());
        if ($error !== '') {
            throw new ApiException(422, 'invalid', $error);
        }

        return ['data' => ['saved' => true]];
    }
}
