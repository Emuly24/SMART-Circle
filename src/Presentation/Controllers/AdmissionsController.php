<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Admissions\AdmissionException;
use SmartCircle\Application\Admissions\AdmissionMessages;
use SmartCircle\Application\Admissions\ApplicationForm;
use SmartCircle\Application\Admissions\ApplicationService;
use SmartCircle\Application\Admissions\DecisionEmail;
use SmartCircle\Application\Admissions\SetupCodeEmail;
use SmartCircle\Application\Admissions\DocumentService;
use SmartCircle\Application\Admissions\EntryQuiz;
use SmartCircle\Application\Admissions\LetterLinks;
use SmartCircle\Application\Admissions\QuizBank;
use SmartCircle\Application\Admissions\ReviewService;
use SmartCircle\Application\Drawings\DrawingService;
use SmartCircle\Application\Mail\MailService;
use SmartCircle\Application\Templates\TemplateService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Subjects;

/** Tutor: seat chart, applications, decisions, intake settings. */
final class AdmissionsController
{
    public function __construct(
        private readonly ReviewService $review,
        private readonly ApplicationService $applications,
        private readonly DocumentService $documents,
        private readonly EntryQuiz $entryQuiz,
        private readonly QuizBank $quizBank,
        private readonly Context $context,
        private readonly Session $session,
        private readonly View $view,
        private readonly LetterLinks $letterLinks,
        private readonly ?MailService $mail = null,
        private readonly string $siteUrl = '',
        private readonly ?TemplateService $templates = null,
        private readonly ?DrawingService $drawings = null,
    ) {
    }

    public function index(Request $request): Response
    {
        $intake = $this->review->currentIntake();
        if ($intake === null) {
            return Response::redirect('/studio/admissions/intake');
        }
        $filter = [
            'status' => in_array($request->query('status'), ['submitted', 'shortlisted', 'admitted', 'waitlisted', 'declined'], true) ? $request->query('status') : '',
            'form' => in_array((int) $request->query('form'), [1, 2, 3, 4], true) ? (int) $request->query('form') : 0,
        ];

        return Response::html($this->view->render('studio/admissions/index', [
            'title' => 'Admissions',
            'intake' => $intake,
            'chart' => $this->review->seatChart($intake),
            'applications' => $this->review->applications($intake, $filter),
            'filter' => $filter,
            'quizDrafts' => $this->quizBank->drafts(),
            'isOpen' => $this->applications->openIntake() !== null,
        ]));
    }

    public function show(Request $request): Response
    {
        $app = $this->application($request);
        $intake = $this->review->currentIntake();

        return Response::html($this->view->render('studio/admissions/show', [
            'title' => $app['full_name'],
            'app' => $app,
            'answers' => $answers = $this->entryQuiz->answers((int) $app['id']),
            'went' => EntryQuiz::summary($answers),
            'drawings' => $this->drawings?->forApplication((int) $app['id']) ?? [],
            'covered' => $this->entryQuiz->coveredTopics($app),
            'letters' => $this->documents->forApplication((int) $app['id']),
            'hasSeat' => $intake !== null && $this->review->seatChart($intake)->hasSeat((int) $app['form'], (string) $app['gender']),
            'subjects' => Subjects::NAMES,
            'tracks' => Subjects::TRACKS,
            'devices' => ApplicationForm::DEVICES,
            'dataAccess' => ApplicationForm::DATA_ACCESS,
            'setupCode' => $setupCode = $this->session->get('setup_code_' . $app['id']),
            'whatsappText' => AdmissionMessages::whatsapp($app, ($letter = $this->currentLetter((int) $app['id'])) !== null ? $this->letterLinks->url($letter) : null, is_string($setupCode) ? $setupCode : null, $this->siteUrl),
            'byEmail' => AdmissionMessages::channel($app, $this->mail?->enabled() ?? false) === AdmissionMessages::EMAIL,
        ]));
    }

    public function quizDrawing(Request $request): Response
    {
        return DrawingController::picture($this->drawings?->file($this->drawings->ofApplication((int) $request->param('drawing'), (int) $request->param('id')) ?? throw new HttpException(404)));
    }

    public function decide(Request $request): Response
    {
        $app = $this->application($request);
        try {
            $result = $this->review->decide((int) $app['id'], $request->input('decision'), $request->input('note'), (int) $this->context->userId(), $request->ip(), $this->mail?->enabled() ?? false);
        } catch (AdmissionException $e) {
            $this->session->flash('error', $e->getMessage());
            return Response::redirect('/studio/admissions/' . $app['id']);
        }

        $email = DecisionEmail::build($app, $result['status'], $this->siteUrl, $result['letter_code'] !== null ? $this->letterLinks->url($result['letter_code']) : null, $this->templates);
        if ($email !== null && $this->mail !== null && (string) ($app['email'] ?? '') !== '') {
            $this->mail->queue((string) $app['email'], (string) $app['full_name'], $email['subject'], $email['text'], 'decision_' . $result['status'], 'application', (int) $app['id'], (int) $this->context->userId());
        }

        if ($result['setup_code'] !== null) {
            // Shown once on the next page so the tutor can give it to the student.
            $this->session->set('setup_code_' . $app['id'], $result['setup_code']);
            $byEmail = AdmissionMessages::channel($app, $this->mail?->enabled() ?? false) === AdmissionMessages::EMAIL;
            if ($byEmail && $this->mail !== null) {
                $m = SetupCodeEmail::build($app, $result['setup_code'], $this->siteUrl, false);
                $this->mail->queue((string) $app['email'], (string) $app['full_name'], $m['subject'], $m['text'], 'setup_code', 'application', (int) $app['id'], (int) $this->context->userId());
            }
            $this->session->flash('success', $byEmail
                ? 'Admitted. A student account was created. The letter and the setup code are on their way by email.'
                : 'Admitted. A student account was created. Send the letter and the setup code on WhatsApp below.');
        } else {
            $this->session->flash('success', 'Decision saved: ' . $result['status'] . '.');
        }

        return Response::redirect('/studio/admissions/' . $app['id']);
    }

    public function newCode(Request $request): Response
    {
        $app = $this->application($request);
        if ($app['user_id'] === null) {
            throw new HttpException(404);
        }
        $code = $this->review->issueCode((int) $app['user_id'], 'setup', (int) $this->context->userId());
        $this->session->set('setup_code_' . $app['id'], $code);
        $this->session->flash('success', 'A new setup code was made. Any older code no longer works.');

        return Response::redirect('/studio/admissions/' . $app['id']);
    }

    /** Emails the setup code shown on the page to the student or their guardian (as given on the application). */
    public function emailCode(Request $request): Response
    {
        $app = $this->application($request);
        $code = $this->session->get('setup_code_' . $app['id']);
        $toGuardian = $request->input('to') === 'guardian';
        $address = trim((string) ($toGuardian ? ($app['guardian_email'] ?? '') : ($app['email'] ?? '')));
        if (!is_string($code) || $code === '' || $app['user_id'] === null) {
            $this->session->flash('error', 'Make a new setup code first; the email carries the code shown on this page.');
            return Response::redirect('/studio/admissions/' . $app['id']);
        }
        if ($this->mail === null || $address === '') {
            $this->session->flash('error', $toGuardian ? 'There is no guardian email address on this application.' : 'There is no email address for this student.');
            return Response::redirect('/studio/admissions/' . $app['id']);
        }
        $m = SetupCodeEmail::build($app, $code, $this->siteUrl, $toGuardian);
        $name = $toGuardian ? (string) ($app['guardian_name'] ?? '') : (string) $app['full_name'];
        $ok = $this->mail->queue($address, $name, $m['subject'], $m['text'], 'setup_code', 'application', (int) $app['id'], (int) $this->context->userId());
        $this->session->flash($ok ? 'success' : 'error', $ok
            ? 'The setup code is in the email queue for ' . $address . ($this->mail->enabled() ? '. It goes out in a moment.' : ', but email is switched off: add the Zoho password to secrets.php.')
            : 'That email address does not look right.');

        return Response::redirect('/studio/admissions/' . $app['id']);
    }

    public function forgetCode(Request $request): Response
    {
        $app = $this->application($request);
        $this->session->forget('setup_code_' . $app['id']);

        return Response::redirect('/studio/admissions/' . $app['id']);
    }

    public function report(Request $request): Response
    {
        $app = $this->application($request);
        $path = $this->applications->reportPath($app);
        if ($path === null || !is_file($path)) {
            throw new HttpException(404);
        }

        return Response::files([$path], (string) $app['report_mime'], (int) filesize($path))
            ->withHeader('Content-Disposition', 'inline; filename="report-' . $app['reference'] . '"');
    }

    public function intakeForm(Request $request): Response
    {
        return Response::html($this->view->render('studio/admissions/intake', [
            'title' => 'Intake settings',
            'intake' => $this->review->currentIntake(),
            'chart' => ($i = $this->review->currentIntake()) !== null ? $this->review->seatChart($i) : null,
        ]));
    }

    public function intakeSave(Request $request): Response
    {
        $intake = $this->review->currentIntake();
        if ($request->input('action') === 'new' || $intake === null) {
            $this->review->newIntake($request->input('name'), (int) $request->input('seats_per_group', '3'));
            $this->session->flash('success', 'New intake started. Applications are open.');
            return Response::redirect('/studio/admissions');
        }

        $closes = trim($request->input('closes_at'));
        $closesAt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $closes) ? $closes . ' 23:59:59' : null;
        $active = $request->input('is_open') === '1';
        $plan = $request->allInput()['plan'] ?? null;
        $this->review->updateIntake((int) $intake['id'], $request->input('name'), $active ? $closesAt : date('Y-m-d H:i:s'),
            (int) $request->input('seats_per_group', '3'), true, is_array($plan) ? $plan : null);
        $this->session->flash('success', $active ? 'Intake saved. Applications are open.' : 'Intake saved. Applications are now closed.');

        return Response::redirect('/studio/admissions');
    }

    /** The code of the letter that counts now (older ones are replaced when a decision changes). */
    private function currentLetter(int $applicationId): ?string
    {
        foreach ($this->documents->forApplication($applicationId) as $d) {
            if ($d['revoked_at'] === null) {
                return (string) $d['code'];
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function application(Request $request): array
    {
        return $this->review->find((int) $request->param('id')) ?? throw new HttpException(404);
    }
}
