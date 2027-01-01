<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

use SmartCircle\Application\Actions\TutorActionNotifier;
use SmartCircle\Application\Api\Shapes;
use SmartCircle\Application\Moderation\ModerationService;
use SmartCircle\Application\Students\StudentOverviewService;
use SmartCircle\Application\Topics\RequestService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Request;

/** For the tutor: what waits, requests, members and moderation. */
final class StaffApi
{
    public function __construct(
        private readonly TutorActionNotifier $actions,
        private readonly RequestService $requests,
        private readonly StudentOverviewService $students,
        private readonly ModerationService $moderation,
        private readonly Context $context,
    ) {
    }

    private function uid(): int
    {
        return (int) $this->context->userId();
    }

    /** @return array<string, mixed> */
    public function actions(Request $request): array
    {
        return Page::of(array_map(Shapes::action(...), $this->actions->card()['items']), $request);
    }

    /** @return array<string, mixed> */
    public function actionDone(Request $request): array
    {
        $this->actions->done((int) $request->param('id'), $this->uid());

        return ['data' => ['done' => true]];
    }

    /** In the order of the tutor's own list, so without pages. @return array<string, mixed> */
    public function requests(Request $request): array
    {
        $out = [];
        foreach ($this->requests->ranked([]) as $r) {
            $out[] = ['id' => (int) $r['id'], 'topic_id' => (int) $r['topic_id'], 'topic' => (string) $r['topic_title'], 'form' => (int) $r['form'], 'subject' => (string) $r['subject'],
                'status' => (string) $r['status'], 'voices' => (int) $r['votes'], 'early_access' => $r['exception_status'], 'ready' => $r['readiness']['ready'], 'eligible' => $r['readiness']['eligible'],
                'struggles' => (object) $r['struggles']];
        }

        return ['data' => $out];
    }

    /** @return array<string, mixed> */
    public function requestStatus(Request $request): array
    {
        if (!$this->requests->setStatus((int) $request->param('id'), (new Body($request))->text('status'))) {
            throw new ApiException(422, 'invalid', 'Choose open, planned or closed, and not what it is already.', 'status');
        }

        return ['data' => ['saved' => true]];
    }

    /** @return array<string, mixed> */
    public function members(Request $request): array
    {
        return Page::of(array_map(Shapes::member(...), $this->students->all()), $request);
    }

    /** @return array<string, mixed> */
    public function contact(Request $request): array
    {
        $in = new Body($request);
        $errors = $this->students->logContact((int) $request->param('id'), $in->text('who'), $in->text('channel'), $in->text('summary'), $this->uid());
        if ($errors !== []) {
            throw ApiException::invalid($errors);
        }

        return ['data' => ['saved' => true]];
    }

    /** @return array<string, mixed> */
    public function removals(Request $request): array
    {
        return Page::of(array_map(Shapes::removal(...), $this->moderation->log()), $request);
    }

    /** @return array<string, mixed> */
    public function remove(Request $request): array
    {
        $in = new Body($request);
        if (!isset(ModerationService::TYPES[$in->text('type')])) {
            throw new ApiException(422, 'invalid', 'Choose what kind of message it is.', 'type');
        }

        return $this->moderated($this->moderation->remove($in->text('type'), $in->int('id'), $in->text('reason'), $this->uid(), $request->ip()));
    }

    /** @return array<string, mixed> */
    public function restore(Request $request): array
    {
        return $this->moderated($this->moderation->restore((int) $request->param('id'), $this->uid(), $request->ip()));
    }

    /** @param array{error: string, link: string} $r @return array<string, mixed> */
    private function moderated(array $r): array
    {
        return $r['error'] === '' ? ['data' => ['link' => $r['link']]] : throw new ApiException(422, 'not_possible', $r['error']);
    }
}
