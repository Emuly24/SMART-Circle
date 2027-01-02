<?php

declare(strict_types=1);

namespace SmartCircle\Presentation;

use SmartCircle\Support\ShareLinks;
use SmartCircle\Presentation\Api\AccountApi;
use SmartCircle\Presentation\Api\ApiException;
use SmartCircle\Presentation\Api\ApiGate;
use SmartCircle\Presentation\Api\ApiRoutes;
use SmartCircle\Presentation\Api\LearnApi;
use SmartCircle\Presentation\Api\PeopleApi;
use SmartCircle\Presentation\Api\StaffApi;
use SmartCircle\Presentation\Controllers\BookletController;
use SmartCircle\Presentation\Controllers\InvitationController;
use SmartCircle\Application\Partners\InvitationService;
use SmartCircle\Presentation\Controllers\CommunityController;
use SmartCircle\Data\Repositories\BookletRepository;
use SmartCircle\Data\Repositories\ChallengeRepository;
use SmartCircle\Data\Repositories\ProgressRepository;
use SmartCircle\Data\Repositories\PushRepository;
use SmartCircle\Data\Repositories\CorrectionRepository;
use SmartCircle\Data\Repositories\JourneyRepository;
use SmartCircle\Data\Repositories\DiscussionRepository;
use SmartCircle\Application\Community\ChallengeService;
use SmartCircle\Application\Community\ProgressService;
use SmartCircle\Application\Community\CorrectionService;
use SmartCircle\Application\Community\DiscussionService;
use SmartCircle\Data\Repositories\ContributionStatsRepository;
use SmartCircle\Application\Partners\ContributionCertificateService;
use SmartCircle\Presentation\Controllers\LessonReviewController;
use SmartCircle\Data\Repositories\LessonReviewRepository;
use SmartCircle\Application\Reviews\LessonReviewService;
use SmartCircle\Presentation\Controllers\TeacherRolesController;
use SmartCircle\Data\Repositories\QuestionSuggestionRepository;
use SmartCircle\Application\Partners\QuestionSuggestionService;
use SmartCircle\Presentation\Middleware\RequireGuestTeacher;
use SmartCircle\Presentation\Middleware\SchoolGuard;
use SmartCircle\Support\Subjects;
use SmartCircle\Presentation\Controllers\PartnerWorkController;
use SmartCircle\Presentation\Controllers\HeadTeacherController;
use SmartCircle\Application\Partners\HeadTeacherService;
use SmartCircle\Data\Repositories\HeadTeacherRepository;
use SmartCircle\Data\Repositories\SchoolProgressRepository;
use SmartCircle\Data\Repositories\NoteCommentRepository;
use SmartCircle\Application\Reviews\NoteCommentService;
use SmartCircle\Application\Partners\SchoolProgressService;
use SmartCircle\Application\Partners\ClassService;
use SmartCircle\Data\Repositories\ClassRepository;
use SmartCircle\Presentation\Controllers\ClassController;
use SmartCircle\Data\Repositories\GuestRepository;
use SmartCircle\Application\Partners\GuestTeacherService;
use SmartCircle\Presentation\Controllers\DrawingController;
use SmartCircle\Presentation\Controllers\EnglishController;
use SmartCircle\Presentation\Controllers\PlaygroundController;
use SmartCircle\Presentation\Controllers\WritingController;
use SmartCircle\Presentation\Controllers\EngagementController;
use SmartCircle\Data\Repositories\TemplateRepository;
use SmartCircle\Data\Repositories\EngagementRepository;
use SmartCircle\Application\Templates\TemplateService;
use SmartCircle\Application\Students\SeatCheckService;
use SmartCircle\Application\Security\FormGuard;
use SmartCircle\Application\Security\RateLimiter;
use SmartCircle\Application\Security\Turnstile;
use SmartCircle\Application\Students\DigestService;
use SmartCircle\Application\Jobs\JobRunner;
use PDOException;
use SmartCircle\Application\Admissions\AccountSetupService;
use SmartCircle\Application\Admissions\ApplicationService;
use SmartCircle\Application\Admissions\DocumentService;
use SmartCircle\Application\Admissions\EntryQuiz;
use SmartCircle\Application\Admissions\LetterLinks;
use SmartCircle\Application\Admissions\QuizBank;
use SmartCircle\Application\Admissions\ReviewService;
use SmartCircle\Application\Admin\BackupService;
use SmartCircle\Application\Actions\TutorActionNotifier;
use SmartCircle\Application\Alumni\AlumniBridgeService;
use SmartCircle\Application\Alumni\AlumniService;
use SmartCircle\Application\Alumni\YearEndService;
use SmartCircle\Application\Assessments\AssessmentService;
use SmartCircle\Application\Assessments\ExamService;
use SmartCircle\Application\Assessments\QuestionSectionService;
use SmartCircle\Application\Assessments\RecheckService;
use SmartCircle\Application\Library\LibraryService;
use SmartCircle\Application\Drawings\DrawingFile;
use SmartCircle\Application\Drawings\DrawingService;
use SmartCircle\Application\Mail\EmailSettings;
use SmartCircle\Application\Mail\MailService;
use SmartCircle\Application\Moderation\ModerationService;
use SmartCircle\Application\Notes\NoteImport;
use SmartCircle\Application\Notes\NoteService;
use SmartCircle\Application\Notes\ReadyNotes;
use SmartCircle\Application\Reviews\NoteReviewService;
use SmartCircle\Application\Auth\AuthService;
use SmartCircle\Application\Booklets\BookletService;
use SmartCircle\Application\Calendar\CalendarService;
use SmartCircle\Application\Home\ExploreService;
use SmartCircle\Application\Api\MemberFeed;
use SmartCircle\Application\Api\SyncService;
use SmartCircle\Application\Api\TokenService;
use SmartCircle\Application\Api\WriteLog;
use SmartCircle\Application\Home\HomeService;
use SmartCircle\Application\Home\OfflineRules;
use SmartCircle\Application\Calendar\RevisionMode;
use SmartCircle\Application\English\EnglishService;
use SmartCircle\Application\Playground\PlaygroundService;
use SmartCircle\Application\Writing\WritingService;
use SmartCircle\Application\Grades\GradeService;
use SmartCircle\Application\Guardians\GuardianService;
use SmartCircle\Application\Members\MemberRemovalService;
use SmartCircle\Application\Messages\MessageService;
use SmartCircle\Application\Messages\SupportService;
use SmartCircle\Application\Students\StudentOverviewService;
use SmartCircle\Application\Install\InstallService;
use SmartCircle\Application\Lessons\LessonService;
use SmartCircle\Application\Lessons\UploadService;
use SmartCircle\Application\Lessons\WatchService;
use SmartCircle\Application\Community\AskService;
use SmartCircle\Presentation\Controllers\CorrectionController;
use SmartCircle\Presentation\Controllers\QuestionController;
use SmartCircle\Data\Repositories\WatchRepository;
use SmartCircle\Application\Learning\FeedbackService;
use SmartCircle\Application\Learning\ImpactService;
use SmartCircle\Application\Learning\JourneyService;
use SmartCircle\Application\Learning\Quick5Service;
use SmartCircle\Application\Maneb\ManebService;
use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Application\Notifications\PushService;
use SmartCircle\Application\OfficeHours\OfficeHoursService;
use SmartCircle\Application\Practice\PracticeService;
use SmartCircle\Application\Profile\AvatarService;
use SmartCircle\Application\Settings\SettingsService;
use SmartCircle\Application\Settings\SiteAssetService;
use SmartCircle\Application\Team\TeamService;
use SmartCircle\Application\Partners\ContributionService;
use SmartCircle\Application\Partners\PartnerService;
use SmartCircle\Application\Partners\SchoolService;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Application\Topics\RequestService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Data\Database;
use SmartCircle\Data\DatabaseSessionHandler;
use SmartCircle\Data\LessonStorage;
use SmartCircle\Data\Migrator;
use SmartCircle\Data\Repositories\ApiRepository;
use SmartCircle\Data\Repositories\ApplicationRepository;
use SmartCircle\Data\Repositories\AssessmentRepository;
use SmartCircle\Data\Repositories\QuestionRepository;
use SmartCircle\Data\Repositories\QuestionSectionRepository;
use SmartCircle\Data\Repositories\SubmissionRepository;
use SmartCircle\Data\Repositories\AccessRepository;
use SmartCircle\Data\EnglishCorpus;
use SmartCircle\Data\WritingGuides;
use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Data\Repositories\BackupRepository;
use SmartCircle\Data\Repositories\PracticeRepository;
use SmartCircle\Data\Repositories\SettingsRepository;
use SmartCircle\Data\Repositories\TeamRepository;
use SmartCircle\Data\Repositories\AlumniBridgeRepository;
use SmartCircle\Data\Repositories\TutorActionRepository;
use SmartCircle\Data\Repositories\AlumniRepository;
use SmartCircle\Data\Repositories\CommunityRepository;
use SmartCircle\Data\Repositories\ManebRepository;
use SmartCircle\Data\Repositories\OfficeHoursRepository;
use SmartCircle\Data\Repositories\CalendarRepository;
use SmartCircle\Data\Repositories\ContributionRepository;
use SmartCircle\Data\Repositories\GradeRepository;
use SmartCircle\Data\Repositories\GuardianRepository;
use SmartCircle\Data\Repositories\MemberRepository;
use SmartCircle\Data\Repositories\MessageRepository;
use SmartCircle\Data\Repositories\ModerationRepository;
use SmartCircle\Data\Repositories\OverviewRepository;
use SmartCircle\Data\Repositories\CoverageRepository;
use SmartCircle\Data\Repositories\LibraryRepository;
use SmartCircle\Data\Mail\SmtpTransport;
use SmartCircle\Data\Repositories\GreetingRepository;
use SmartCircle\Data\Repositories\MailRepository;
use SmartCircle\Data\Repositories\NoteRepository;
use SmartCircle\Data\Repositories\ReviewRepository;
use SmartCircle\Data\Repositories\PartnerRepository;
use SmartCircle\Data\Repositories\RateLimitRepository;
use SmartCircle\Data\Repositories\RecheckRepository;
use SmartCircle\Data\Repositories\PledgeRepository;
use SmartCircle\Data\Repositories\SchoolRepository;
use SmartCircle\Data\Repositories\TextbookRepository;
use SmartCircle\Data\Repositories\DocumentRepository;
use SmartCircle\Data\Repositories\DrawingRepository;
use SmartCircle\Data\Repositories\EnglishRepository;
use SmartCircle\Data\Repositories\PlaygroundRepository;
use SmartCircle\Data\Repositories\WritingRepository;
use SmartCircle\Data\Repositories\EntryQuizRepository;
use SmartCircle\Data\Repositories\IntakeRepository;
use SmartCircle\Data\Repositories\StudentRepository;
use SmartCircle\Data\Repositories\LearningRepository;
use SmartCircle\Data\Repositories\LessonRepository;
use SmartCircle\Data\Repositories\LessonUploadRepository;
use SmartCircle\Data\Repositories\LoginAttemptRepository;
use SmartCircle\Data\Repositories\NotificationRepository;
use SmartCircle\Data\Repositories\TopicRepository;
use SmartCircle\Data\Repositories\TopicRequestRepository;
use SmartCircle\Data\Repositories\UserRepository;
use SmartCircle\Presentation\Controllers\AdmissionsController;
use SmartCircle\Presentation\Controllers\AdminController;
use SmartCircle\Presentation\Controllers\TeamController;
use SmartCircle\Presentation\Controllers\AlumniBridgeController;
use SmartCircle\Presentation\Controllers\TutorActionController;
use SmartCircle\Presentation\Controllers\AlumniController;
use SmartCircle\Presentation\Controllers\ManebController;
use SmartCircle\Presentation\Controllers\OfficeHoursController;
use SmartCircle\Presentation\Controllers\ApplyController;
use SmartCircle\Presentation\Controllers\AssessmentController;
use SmartCircle\Presentation\Controllers\StudioAssessmentController;
use SmartCircle\Presentation\Controllers\AuthController;
use SmartCircle\Presentation\Controllers\BoardController;
use SmartCircle\Presentation\Controllers\CalendarController;
use SmartCircle\Presentation\Controllers\ContributionController;
use SmartCircle\Presentation\Controllers\GradesController;
use SmartCircle\Presentation\Controllers\GuardianController;
use SmartCircle\Presentation\Controllers\ProfileController;
use SmartCircle\Presentation\Controllers\PushController;
use SmartCircle\Presentation\Controllers\MessageController;
use SmartCircle\Presentation\Controllers\ModerationController;
use SmartCircle\Presentation\Controllers\StudentsController;
use SmartCircle\Presentation\Controllers\SupportController;
use SmartCircle\Presentation\Controllers\DocumentController;
use SmartCircle\Presentation\Controllers\DashboardController;
use SmartCircle\Presentation\Controllers\HonestyController;
use SmartCircle\Presentation\Controllers\InstallController;
use SmartCircle\Presentation\Controllers\LearningController;
use SmartCircle\Presentation\Controllers\LessonController;
use SmartCircle\Presentation\Controllers\LibraryController;
use SmartCircle\Presentation\Controllers\MailController;
use SmartCircle\Presentation\Controllers\NoteController;
use SmartCircle\Presentation\Controllers\ReadyNotesController;
use SmartCircle\Presentation\Controllers\SiteAssetController;
use SmartCircle\Presentation\Controllers\ReviewController;
use SmartCircle\Presentation\Controllers\NotificationController;
use SmartCircle\Presentation\Controllers\StudioLibraryController;
use SmartCircle\Presentation\Controllers\StudioNoteController;
use SmartCircle\Presentation\Controllers\ReferenceController;
use SmartCircle\Presentation\Controllers\ReportController;
use SmartCircle\Presentation\Controllers\TeamPageController;
use SmartCircle\Application\Team\TeamPageService;
use SmartCircle\Application\Admin\VisitTracker;
use SmartCircle\Data\Repositories\VisitRepository;
use SmartCircle\Presentation\Controllers\PartnerController;
use SmartCircle\Presentation\Controllers\SchoolController;
use SmartCircle\Presentation\Controllers\QuizBankController;
use SmartCircle\Presentation\Controllers\StudioTopicController;
use SmartCircle\Presentation\Controllers\TopicController;
use SmartCircle\Presentation\Controllers\PageController;
use SmartCircle\Presentation\Controllers\StoryController;
use SmartCircle\Presentation\Controllers\StudioController;
use SmartCircle\Presentation\Story\Figures;
use SmartCircle\Presentation\Controllers\UploadController;
use SmartCircle\Presentation\Controllers\WelcomeController;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Csrf;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\ReturnTo;
use SmartCircle\Presentation\Http\Router;
use SmartCircle\Presentation\Http\Session;
use SmartCircle\Presentation\Middleware\RequireGuest;
use SmartCircle\Presentation\Middleware\RequireOnboarded;
use SmartCircle\Presentation\Middleware\RequireRole;
use SmartCircle\Presentation\Middleware\SubjectGuard;
use SmartCircle\Presentation\Middleware\VerifyCsrf;
use SmartCircle\Presentation\View\View;
use SmartCircle\Support\Config;
use SmartCircle\Support\Features;
use SmartCircle\Support\Logger;
use SmartCircle\Support\AssetBuild;
use SmartCircle\Support\Signer;
use Throwable;

/**
 * Wires the layers together and turns one HTTP request into one response.
 */
final class App
{
    private readonly Logger $logger;
    private ?FormGuard $formGuard = null;
    private readonly View $view;
    private readonly Session $session;
    private readonly Context $context;
    private readonly Csrf $csrf;
    private readonly ReturnTo $returnTo;
    private readonly Signer $signer;
    private readonly Features $features;
    private readonly string $root;

    public function __construct(private readonly Config $config)
    {
        $this->root = dirname(__DIR__, 2);
        $this->logger = new Logger($this->storage('logs'));
        $this->view = new View(__DIR__ . '/View/templates');
        $this->session = new Session();
        $this->context = new Context();
        $this->csrf = new Csrf($this->session);
        $this->signer = Signer::fromConfig($config);
        $this->returnTo = new ReturnTo($this->signer, $this->session);
        $this->features = Features::load($this->root . '/config/features.php', $config);
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->process($request);
        } catch (HttpException $e) {
            $response = self::isApi($request) ? ApiException::forStatus($e->status, $e->getMessage()) : $this->errorPage($e->status, $e->getMessage());
        } catch (Throwable $e) {
            $this->logger->exception($e);
            $detail = $this->config->bool('app.debug') ? $e::class . ': ' . $e->getMessage() : '';
            $response = self::isApi($request) ? ApiException::forStatus(500, HttpException::defaultMessage(500)) : $this->errorPage(500, HttpException::defaultMessage(500), $detail);
        }

        return $this->withSecurityHeaders($this->forDevices($request, $this->countVisit($request, $response)), $request->isHttps());
    }

    /** Counts a page seen (pages only: no files, forms or errors) for the activity report. Never breaks a page. */
    private function countVisit(Request $request, Response $response): Response
    {
        if ($this->visitDb === null || $this->context->visitorPreview() !== null || $request->method !== 'GET' || $response->status !== 200
            || !str_starts_with((string) $response->header('Content-Type'), 'text/html')
            || VisitTracker::isRobot($request->header('User-Agent')) || $this->forEveryone($request, $response)) {
            return $response;
        }
        $id = $request->cookie('sc_v');
        if (!VisitTracker::validVisitorId($id)) {
            $id = VisitTracker::newVisitorId();
            $response = $response->withCookie('sc_v', $id, 365 * 1440, $request->isHttps());
        }
        try {
            $user = $this->context->user();
            (new VisitTracker(new VisitRepository($this->visitDb)))->track($id, $this->context->userId(), (string) ($user['role'] ?? 'guest'),
                $request->path, $request->header('User-Agent'), $request->header('Referer'), (string) parse_url($this->config->string('app.url'), PHP_URL_HOST));
        } catch (Throwable $e) {
            $this->logger->exception($e);
        }

        return $response;
    }

    private function process(Request $request): Response
    {
        if ($this->config->bool('app.force_https') && !$request->isHttps()) {
            // The site's own address, never the visitor's Host header (which anyone can fake).
            $host = (string) parse_url($this->config->string('app.url'), PHP_URL_HOST);
            if ($host === '') {
                throw new HttpException(400);
            }
            return Response::redirect('https://' . $host . $request->path, 301);
        }

        $this->shareViewHelpers();
        $this->view->share('path', $request->path);

        if ($this->config->secretsError !== '') {
            return $this->setupNeededPage($this->config->secretsError);
        }

        if ($this->config->string('db.name') === '') {
            return $this->setupNeededPage('The database is not configured yet. Copy secrets.example.php to secrets.php and fill in the database details.');
        }

        $db = new Database(
            $this->config->string('db.host'),
            $this->config->int('db.port', 3306),
            $this->config->string('db.name'),
            $this->config->string('db.user'),
            $this->config->string('db.password'),
        );

        $users = new UserRepository($db);
        $audit = new AuditLogRepository($db);
        $installer = new InstallService(
            new Migrator($db, $this->root . '/database/migrations'),
            $users,
            $audit,
            $this->config->string('security.install_token'),
        );

        try {
            $installed = $this->isInstalled($installer);
        } catch (PDOException $e) {
            $this->logger->exception($e);
            return $this->setupNeededPage('The site cannot reach its database right now. Please try again in a few minutes.');
        }

        $this->apiToken = self::isApi($request) && $request->bearer() !== '';
        // An app has no session: its token says who it is. Neither does a request to /api/v1 without our cookie.
        if (!$this->apiToken && (!self::isApi($request) || $request->cookie($this->config->string('session.name', 'smartcircle')) !== '')) {
            $this->startSession($request, $installed ? new DatabaseSessionHandler($db) : null);
        }

        $auth = new AuthService(
            $users,
            new LoginAttemptRepository($db),
            $audit,
            $this->config->int('security.login_max_attempts', 5),
            $this->config->int('security.login_window_secs', 900),
        );

        if ($installed) {
            $userId = $this->apiToken ? $this->tokenOwner($db, $request) : $this->session->userId();
            if ($userId !== null) {
                $user = $auth->activeUser($userId);
                if ($user !== null) {
                    $this->context->setUser($user);
                } elseif (!$this->apiToken) {
                    $this->session->logout();
                }
                if ($user !== null && $user['role'] === 'student') {
                    $this->context->setNeedsOnboarding($this->accountSetup($db, $users, $audit)->needsOnboarding((int) $user['id']));
                }
                if ($user !== null && $user['role'] === 'head_teacher') {
                    $this->context->setSchoolId((new PartnerRepository($db))->schoolOf((int) $user['id']));
                }
                if ($user !== null && $user['role'] === 'partner') {
                    $this->context->setSchoolId((new PartnerRepository($db))->schoolOf((int) $user['id']));
                    $guests = new GuestTeacherService(new GuestRepository($db), $this->notifications($db), $this->features->on('partner_guest_presenter'));
                    $scope = $guests->scope((int) $user['id']);
                    if ($scope !== null) {
                        $this->context->setGuestTeacher(true);
                        $this->context->setNeedsGuestAgreement($guests->needsAgreement((int) $user['id']));
                        $this->context->setSubjects($scope);
                    }
                }
                if ($user !== null && $user['role'] === 'team') {
                    $team = $this->team($db, $users, $audit);
                    $this->context->setNeedsOnboarding($team->needsAgreement((int) $user['id']));
                    $this->context->setSubjects($team->scope((int) $user['id']));
                }
                $this->session->forget('visitor_preview'); // signed in again: the visitor preview is over
                // "Try as": remember the admin behind a practice account, and only for practice accounts.
                $practiceAdmin = $this->session->get('practice_admin');
                if ($user !== null && is_int($practiceAdmin) && (int) ($user['is_practice'] ?? 0) === 1) {
                    $this->context->setPracticeAdmin($practiceAdmin);
                } elseif ($practiceAdmin !== null) {
                    $this->session->forget('practice_admin');
                }
            }
            // "Try as a first-time visitor": the admin is signed out but can return with one button.
            $preview = $this->session->get('visitor_preview');
            if ($userId === null && is_int($preview)) {
                $this->context->setVisitorPreview($preview);
            }
            // New code waiting for "Update database": keep the site safe until the admin applies it.
            $pending = $installer->pendingUpdates();
            if ($pending !== []) {
                $this->afterResponse = fn () => $this->tellOfUpdate($db, $pending);
                $gate = $this->updateGate($request, $pending);
                if ($gate !== null) {
                    return $gate;
                }
            } else {
                $this->afterResponse = function () use ($db, $request): void {
                    $jobs = $this->engagement($db)['jobs'];
                    if (!$this->features->on('background_jobs') || !$jobs->timerRuns()) {
                        $jobs->runDue(null, $this->notifications($db)->toldUrgent() || ($request->isPost() && $request->path === '/apply'));
                    }
                };
                $this->visitDb = $db;
            }
        } elseif ($request->path !== '/install') {
            return Response::redirect('/install');
        }

        $this->view->share('unreadCount', function () use ($db): int {
            $userId = $this->context->userId();

            return $userId === null ? 0 : $this->notifications($db)->unreadCount($userId);
        });

        $this->view->share('community', static fn (): ?string => (new SettingsService(new SettingsRepository($db)))->community());
        // Share buttons go through the Cloudflare Worker set in Settings (or in secrets.php as app.share_url).
        $shareBase = null;
        $this->view->share('shareLink', function (string $path, string $title = '') use ($db, &$shareBase): string {
            $shareBase ??= (new SettingsService(new SettingsRepository($db)))->shareUrl() ?? $this->config->string('app.share_url');

            return ShareLinks::url($shareBase, $this->config->string('app.url'), $path, $title);
        });
        $this->view->share('siteAssets', fn (): array => (new SiteAssetService(new SettingsRepository($db), $this->storage('')))->versions());
        $this->view->share('messageCount', function () use ($db): int {
            $userId = $this->context->userId();

            return $userId === null ? 0 : (new MessageRepository($db))->unreadConversations($userId);
        });

        $this->view->share('appOn', $this->features->on('offline_app'));
        $this->view->share('offlineCopy', $this->offlineSeconds($request) > 0);

        $router = $this->routes($auth, $installer, $db, $request);

        return $router->dispatch($request);
    }

    private function routes(AuthService $auth, InstallService $installer, Database $db, Request $request): Router
    {
        $r = new Router();
        $csrf = new VerifyCsrf($this->csrf, $this->context, $this->returnTo);
        $guest = new RequireGuest($this->context);
        $member = new RequireRole($this->context, $this->returnTo);
        $tutor = new RequireRole($this->context, $this->returnTo, ['tutor']);
        $teacher = new RequireRole($this->context, $this->returnTo, ['tutor', 'team']);
        // Lesson recording also opens to guest teachers (partner teachers the tutor has chosen).
        $recorder = [new RequireRole($this->context, $this->returnTo, ['tutor', 'team', 'partner']), new RequireGuestTeacher($this->context)];
        $teamTutor = $this->team($db, new UserRepository($db), new AuditLogRepository($db));
        $guard = fn (?string $type = null): SubjectGuard => new SubjectGuard($this->context, $teamTutor, $type);
        $learner = new RequireRole($this->context, $this->returnTo, ['tutor', 'student', 'partner']);
        $alumnus = new RequireRole($this->context, $this->returnTo, ['alumni']);
        $booker = new RequireRole($this->context, $this->returnTo, ['student', 'alumni']);

        $formGuard = new FormGuard(
            new RateLimiter(new RateLimitRepository($db)),
            new Turnstile($this->features->on('turnstile'), $this->config->string('turnstile.site_key'), $this->config->string('turnstile.secret_key'), $this->logger->error(...)),
            $this->signer,
            $this->config->int('guard.per_ip', 1),
        );
        $this->formGuard = $formGuard;
        $this->view->share('inkGl', $this->features->on('ink_webgl'));
        $this->view->share('canvasOn', $this->features->on('student_canvas'));
        $this->view->share('partnerSyllabus', $this->features->on('partner_syllabus'));
        $this->view->share('classTicks', $this->features->on('partner_topic_ticks'));
        $this->view->share('guardFields', $formGuard->fields(...));

        $pages = new PageController($this->view);
        $authCtl = new AuthController($auth, $this->session, $this->context, $this->view, $this->returnTo, $formGuard);
        $installCtl = new InstallController($installer, $this->session, $this->view, $this->storage('installed.lock'));
        $studio = new StudioController($this->view);

        $lessonRepo = new LessonRepository($db);
        $lessonStorage = new LessonStorage($this->storage(''));
        $revisionMode = new RevisionMode(new CalendarRepository($db));
        $topicService = new TopicService(new TopicRepository($db), new StudentRepository($db), new TextbookRepository($db), $revisionMode);
        $accessService = new AccessService(new AccessRepository($db), new TopicRepository($db), new CoverageRepository($db), $this->notifications($db), $revisionMode, $this->features->on('partner_topic_ticks'), $auditLog = new AuditLogRepository($db));
        $classService = new ClassService(new ClassRepository($db), $topicService, $accessService, $this->notifications($db), $auditLog);
        $classTicks = $this->features->on('partner_topic_ticks') ? $classService : null;
        $requestService = new RequestService(new TopicRepository($db), new TopicRequestRepository($db), $this->notifications($db), new CoverageRepository($db), $accessService, new AccessRepository($db));
        $lessonService = new LessonService($lessonRepo, $lessonStorage, $topicService, $requestService);
        $uploadService = new UploadService(
            new LessonUploadRepository($db),
            $lessonRepo,
            $lessonStorage,
            $this->config->int('lessons.max_bytes', 150 * 1024 * 1024),
            new WatchRepository($db),
        );
        $guestTeachers = new GuestTeacherService(new GuestRepository($db), $this->notifications($db), $this->features->on('partner_guest_presenter'), new TopicRepository($db), $auditLog);
        $lessonReviews = new LessonReviewService(new LessonReviewRepository($db), new ReviewRepository($db), $this->notifications($db), $this->storage(''));
        $examService = new ExamService(new AssessmentRepository($db), new SubmissionRepository($db), new StudentRepository($db), $accessService, $this->notifications($db));
        $drawingRepo = new DrawingRepository($db);
        $drawingService = new DrawingService($drawingRepo, new DrawingFile($this->storage('')), $examService, new AssessmentRepository($db), new SubmissionRepository($db), $this->notifications($db),
            $this->features->on('student_canvas_vector'));
        $discussionService = new DiscussionService(new DiscussionRepository($db), $lessonService, $accessService, $topicService, $this->notifications($db), new NoteRepository($db), $drawingRepo);
        $correctionService = new CorrectionService(new CorrectionRepository($db), $discussionService, $this->notifications($db));
        $correctionsCtl = new CorrectionController($correctionService, $this->context, $this->session, $this->view);
        $drawingCtl = new DrawingController($drawingService, $examService, $discussionService, $this->context, $this->session, $this->view, $this->features->on('student_canvas'));
        $watchService = new WatchService(new WatchRepository($db));
        $questionsCtl = new QuestionController(new AskService($discussionService, $requestService, $topicService, $drawingService), $discussionService, $watchService, $this->context, $this->session, $this->csrf, $this->view);
        $progressService = new ProgressService(new ProgressRepository($db), $this->notifications($db));
        $lessons = new LessonController($lessonService, $this->context, $this->session, $this->view, $topicService, $accessService, $guestTeachers, $lessonReviews, $discussionService, $progressService, $watchService, $correctionService);
        $communityCtl = new CommunityController($discussionService, new ChallengeService(new ChallengeRepository($db), new DiscussionRepository($db), new StudentRepository($db), $accessService,
            new TopicRepository($db), $this->notifications($db), $this->storage('')), $progressService, $topicService, $this->context, $this->session, $this->view);
        $lessonReviewCtl = new LessonReviewController($lessonReviews, $lessonService, $this->context, $this->session, $this->view, $watchService);
        $playground = new PlaygroundService(new PlaygroundRepository($db), $topicService, $accessService, dirname(__DIR__, 2) . '/database/practice');
        $topicsCtl = new TopicController($topicService, $requestService, $this->context, $this->session, $this->view, $accessService, $playground, $classTicks);
        $studioTopics = new StudioTopicController($topicService, $requestService, $this->session, $this->view, $this->context, $discussionService);
        $notificationsCtl = new NotificationController($this->notifications($db), $this->context, $this->session, $this->view);
        $uploads = new UploadController($uploadService, $this->context);

        $users = new UserRepository($db);
        $audit = new AuditLogRepository($db);
        $applicationRepo = new ApplicationRepository($db);
        $intakeRepo = new IntakeRepository($db);
        $documentService = new DocumentService(new DocumentRepository($db));
        $applicationService = new ApplicationService(
            $applicationRepo,
            $intakeRepo,
            $this->storage(''),
            $this->config->int('admissions.min_seconds_to_fill', 20),
            $this->config->int('admissions.max_per_ip_per_day', 5),
        );
        $entryQuizRepo = new EntryQuizRepository($db);
        $entryQuiz = new EntryQuiz($entryQuizRepo, $accessService);
        $quizBank = new QuizBank($entryQuizRepo, $topicService);
        $quizBankCtl = new QuizBankController($quizBank, $this->session, $this->view);
        $reviewService = new ReviewService($db, $applicationRepo, $intakeRepo, $users, new StudentRepository($db), $documentService, $audit);
        $apply = new ApplyController($applicationService, $documentService, $entryQuiz, $this->session, $this->context, $this->view, $formGuard, $this->mail($db)->enabled(), $drawingService);
        $letterLinks = new LetterLinks($this->signer, $this->config->string('app.url'));
        $admissions = new AdmissionsController($reviewService, $applicationService, $documentService, $entryQuiz, $quizBank, $this->context, $this->session, $this->view, $letterLinks, $this->mail($db), $this->config->string('app.url'), $this->engagement($db)['templates'], $drawingService);
        $welcome = new WelcomeController($this->accountSetup($db, $users, $audit), $this->session, $this->context, $this->view, $this->returnTo, $formGuard);
        $docs = new DocumentController($documentService, $this->context, $this->session, $this->view, $this->config->string('app.url'), $letterLinks, (new SettingsService(new SettingsRepository($db)))->tutorWhatsapp(...));
        $onboarded = new RequireOnboarded($this->context);
        $student = new RequireRole($this->context, $this->returnTo, ['student']);
        $partnerService = new PartnerService($db, $users, new PartnerRepository($db), new SchoolRepository($db), new StudentRepository($db), $documentService, $audit);
        $calendarService = new CalendarService(new CalendarRepository($db));
        $schoolService = new SchoolService(new SchoolRepository($db), new CoverageRepository($db), new TextbookRepository($db), $topicService, $accessService, $calendarService);
        $gradeService = new GradeService(new GradeRepository($db), $calendarService, $accessService, $documentService, $this->notifications($db));
        $calendarCtl = new CalendarController($calendarService, $partnerService, $this->context, $this->session, $this->view);
        $messageService = new MessageService(new MessageRepository($db), $this->notifications($db), $accessService->allStudents(...));
        $supportService = new SupportService(new MessageRepository($db), $messageService, $this->notifications($db));
        $overviewService = new StudentOverviewService(new OverviewRepository($db), $gradeService, $calendarService, new EnglishRepository($db), new PlaygroundRepository($db));
        $messagesCtl = new MessageController($messageService, $this->context, $this->session, $this->view);
        $supportCtl = new SupportController($supportService, $overviewService, $this->context, $this->session, $this->view);
        $studentsCtl = new StudentsController($overviewService, $this->context, $this->session, $this->view, $topicService, $classTicks);
        $studentRepo = new StudentRepository($db);
        $studentForm = static function (int $userId) use ($studentRepo): ?int {
            $p = $studentRepo->profile($userId);

            return $p !== null && $p['status'] === 'active' ? (int) $p['form'] : null;
        };
        $manebCtl = new ManebController(new ManebService(new ManebRepository($db), $studentRepo, $accessService, $this->notifications($db)),
            $studentRepo->profile(...), $this->context, $this->session, $this->view);
        $bridgeOn = $this->features->on('alumni_bridge');
        $this->view->share('alumniBridge', $bridgeOn);
        $bridgeSettings = new SettingsService(new SettingsRepository($db));
        $bridge = new AlumniBridgeService(new AlumniBridgeRepository($db), $this->notifications($db), $auditLog, $bridgeSettings->coordinatorId(...));
        $alumniService = new AlumniService(new AlumniRepository($db), new CommunityRepository($db), $this->notifications($db), $bridgeOn ? $bridge->voice(...) : null);
        $alumniCtl = new AlumniController($alumniService, new YearEndService(new AlumniRepository($db), $this->notifications($db), $audit, $classTicks),
            $studentForm, $this->context, $this->session, $this->view,
            $bridgeOn ? static fn (int $id): array => ['j' => $bridge->journey($id), 'coordinator' => $bridgeSettings->coordinator()] : null);
        $officeIds = static function (string $audience) use ($accessService, $messageService): array {
            if ($audience === 'alumni') {
                return array_map(static fn (array $p): int => (int) $p['id'], $messageService->alumni());
            }
            $form = str_starts_with($audience, 'form:') ? (int) substr($audience, 5) : null;

            return array_values(array_map(static fn (array $s): int => (int) $s['user_id'],
                array_filter($accessService->allStudents(), static fn (array $s): bool => $form === null || (int) $s['form'] === $form)));
        };
        $officeCtl = new OfficeHoursController(new OfficeHoursService(new OfficeHoursRepository($db), $this->notifications($db), $officeIds),
            $studentForm, $this->context, $this->session, $this->view);
        $settingsService = new SettingsService(new SettingsRepository($db));
        $siteAssetCtl = new SiteAssetController(new SiteAssetService(new SettingsRepository($db), $this->storage('')), $this->session);
        $teamCtl = new TeamController($this->team($db, $users, $audit), $this->context, $this->session, $this->view);
        $adminCtl = new AdminController($settingsService, new PracticeService(new PracticeRepository($db), $audit, $this->features->on('youth_cast')),
            new BackupService(new BackupRepository($db), $audit), $this->context, $this->session, $this->view);
        $guardianCtl = new GuardianController(new GuardianService(new GuardianRepository($db), new OverviewRepository($db), $this->notifications($db),
            $this->config->string('app.url'), $settingsService->tutorWhatsapp(...), $this->engagement($db)['templates']), $this->context, $this->session, $this->view, $this->mail($db), $formGuard);
        $profileCtl = new ProfileController(new AvatarService($users, $this->storage('')), $users->avatarAt(...), $this->context, $this->session, $this->view, new EmailSettings($users), new \SmartCircle\Application\Profile\TitleService($users), new TeamPageService(new \SmartCircle\Data\Repositories\TeamPageRepository($db)));
        $contributionService = new ContributionService(new ContributionRepository($db), $calendarService, $topicService, $this->notifications($db),
            $this->storage(''), $settingsService->tutorWhatsapp(...), $auditLog);
        $contribCtl = new ContributionController($contributionService, $partnerService, $this->context, $this->session, $this->view);
        $learningRepo = new LearningRepository($db);
        $feedbackService = new FeedbackService($learningRepo, $calendarService);
        $quick5Service = new Quick5Service($learningRepo, new StudentRepository($db), $accessService);
        $journeyService = new JourneyService(new JourneyRepository($db), new EntryQuizRepository($db), new CorrectionRepository($db));
        $learningCtl = new LearningController($quick5Service, $feedbackService, new ImpactService($learningRepo, $gradeService, $calendarService),
            $studentForm, $this->context, $this->session, $this->view, $journeyService);
        $gradesCtl = new GradesController($gradeService, $calendarService, $this->context, $this->session, $this->view, $journeyService);
        $assessmentService = new AssessmentService(new QuestionRepository($db), new AssessmentRepository($db), new SubmissionRepository($db), $this->notifications($db), $accessService, $topicService);
        $recheckService = new RecheckService(new RecheckRepository($db), new SubmissionRepository($db), new AssessmentRepository($db), $this->notifications($db));
        $writingService = new WritingService(new WritingGuides(dirname(__DIR__, 2) . '/database/writing'), new WritingRepository($db), $this->notifications($db));
        $memberSummary = function () use ($writingService, $assessmentService, $recheckService, $messageService, $accessService, $gradeService): ?array {
            $uid = $this->context->userId();
            if ($uid === null) {
                return null;
            }
            $role = (string) $this->context->role();
            $toMark = array_filter($assessmentService->toMark(), fn (array $r): bool => $this->context->canTeach((string) $r['subject']));
            $student = $role === 'student' ? $gradeService->student($uid) : null;
            $english = in_array($role, ['tutor', 'team'], true) && $this->context->canTeach('english');

            return [
                'role' => $role,
                'user' => $this->context->user(),
                'unread' => $messageService->unread($uid),
                'to_mark' => in_array($role, ['tutor', 'team'], true) ? count($toMark) + ($english ? $writingService->countToMark() : 0) : 0,
                'rechecks' => $role === 'tutor' ? $recheckService->countOpen() + $writingService->countOpenRechecks() : 0,
                'subjects' => $this->context->subjects(),
                'revision' => $student !== null ? $accessService->revision((int) $student['form']) : null,
                'form' => $student !== null ? (int) $student['form'] : null,
            ];
        };
        $pages->setMemberHome($memberSummary);
        $bookletService = new BookletService(new BookletRepository($db), new NoteRepository($db), $this->storage(''), new RateLimiter(new RateLimitRepository($db)), $this->features->on('booklet_metadata'));
        $noteService = new NoteService(new NoteRepository($db), new AssessmentRepository($db), new SubmissionRepository($db), new TopicRepository($db),
            new StudentRepository($db), $accessService, $examService, $this->notifications($db), $this->storage(''), $bookletService, $this->features->on('full_text_search'));
        $studioAssess = new StudioAssessmentController($assessmentService, new QuestionSectionService(new QuestionSectionRepository($db), $assessmentService, $topicService), $topicService, $this->context, $this->session, $this->view, $recheckService, $drawingService);
        $assessCtl = new AssessmentController($examService, $this->context, $this->session, $this->view, $recheckService, $drawingService);
        $noteReviews = new NoteReviewService(new ReviewRepository($db), $this->notifications($db), $this->storage(''));
        $noteComments = $this->features->on('partner_note_review') ? new NoteCommentService(new NoteCommentRepository($db), new ReviewRepository($db), $this->notifications($db)) : null;
        $reviewCtl = new ReviewController($noteReviews, $this->context, $this->session, $this->view, $lessonReviews, $noteComments);
        $libraryService = new LibraryService(new LibraryRepository($db), $this->storage(''), $bookletService);
        $libraryCtl = new LibraryController($libraryService, $this->view, $this->features->on('pdf_booklets'), $noteReviews, $this->context);
        $englishService = new EnglishService(new EnglishCorpus(dirname(__DIR__, 2) . '/database/english'), new EnglishRepository($db));
        $englishCtl = new EnglishController($englishService, $this->context, $this->session, $this->view, $this->features->on('english_corpus_edge'));
        $playgroundCtl = new PlaygroundController($playground, $topicService, $this->context, $this->session, $this->view, $this->features->on('practice_generators'));
        $writingCtl = new WritingController($writingService, $settingsService, $this->context, $this->session, $this->view, $this->config->string('app.url'));
        $studioAssess->setWriting($writingService);
        $studioLibrary = new StudioLibraryController($libraryService, $this->session);
        $board = new BoardController($noteService, $this->context, $this->view, new RateLimiter(new RateLimitRepository($db)));
        $studioNotes = new StudioNoteController($noteService, $topicService, $this->context, $this->session, $this->view, $noteReviews, new NoteImport($noteService), $noteComments);
        $readyNotes = new ReadyNotesController(new ReadyNotes($this->root . '/database/notes', new NoteRepository($db), $noteService, new TopicRepository($db), new AssessmentRepository($db),
            new QuestionRepository($db), $bookletService, $libraryService), $this->context, $this->session, $this->view);
        $notesCtl = new NoteController($noteService, $this->context, $this->session, $this->view, $noteReviews, $discussionService, $watchService, $drawingService, $this->features->on('pdf_booklets'), $correctionService);
        $bookletCtl = new BookletController($bookletService, $libraryService, $noteService, $noteReviews, $settingsService, $this->context, $this->session, $this->view, $this->features, $this->config->string('app.url'), $this->root . '/public');
        $studioNotes->setBooklets($bookletService, $this->features->on('pdf_booklets'));
        $honesty = new HonestyController($accessService, $schoolService, $this->context, $this->session, $this->view);
        $partnersCtl = new PartnerController($partnerService, $schoolService, $this->context, $this->session, $this->view,
            new ContributionCertificateService(new ContributionStatsRepository($db), new PartnerRepository($db), $documentService, $this->notifications($db)));
        $schoolsCtl = new SchoolController($schoolService, $partnerService, $this->context, $this->session, $this->view, $classTicks);
        $classCtl = new ClassController($classService, $partnerService, $topicService, $accessService, $this->context, $this->session, $this->view);
        $partner = new RequireRole($this->context, $this->returnTo, ['partner']);
        $guestInvites = $this->features->on('partner_guest_presenter');
        $dashboard = new DashboardController($this->context, $this->view, $installer, $this->session, static function (int $userId) use ($partnerService, $schoolService, $classTicks, $noteReviews, $noteComments, $guestTeachers, $guestInvites): ?array {
            $p = $partnerService->find($userId);
            if ($p === null || empty($p['school_id'])) {
                return null;
            }
            $schoolId = (int) $p['school_id'];

            return [
                'partner' => $p,
                'progress' => $schoolService->progress($schoolId),
                'students' => $schoolService->studentsByForm($schoolId),
                'top' => $schoolService->topRequests($schoolId, $p['subject_list']),
                'books' => count($schoolService->textbooks($schoolId)),
                'letters' => $partnerService->letters($userId),
                'fresh' => $schoolService->freshness($schoolId),
                'work' => ['classes' => $classTicks?->mine($userId), 'waiting' => count($noteReviews->queue($userId)['waiting']), 'comments' => $noteComments?->mine($userId) ?? [],
                    'invitations' => $guestInvites ? array_values(array_filter($guestTeachers->invitations($userId), static fn (array $i): bool => $i['state'] === 'invited')) : []],
            ];
        }, fn (int $userId): ?array => $this->accountSetup($db, $users, $audit)->latestPledge($userId),
            static fn (int $userId): array => $examService->recentResults($userId),
            static function (int $userId, string $role) use ($calendarService, $gradeService, $accessService): array {
                $student = $role === 'student' ? $gradeService->student($userId) : null;

                return ['today' => $calendarService->today(), 'maneb' => $student !== null ? $calendarService->maneb((int) $student['form']) : [],
                    'form' => $student !== null ? (int) $student['form'] : null,
                    'revision' => $student !== null ? $accessService->revision((int) $student['form']) : null];
            });
        $dashboard->setLearning(static fn (int $userId): array => ['ask_feedback' => $feedbackService->shouldAsk($userId)]);
        $dashboard->setSummary($memberSummary);
        $home = $this->features->on('greeting_pool') ? new HomeService(new GreetingRepository($db), $settingsService, $accessService) : null;
        if ($home !== null) {
            $dashboard->setGreeting($home->greeting(...));
        }
        $this->view->share('shapesOn', $this->features->on('shape_library'));
        $this->view->share('liveOn', $this->features->on('realtime_stream') && $this->context->practiceAdmin() === null);
        $this->view->share('cardsOn', $this->features->on('dashboard_adaptive'));
        if ($this->features->on('explore_popup')) {
            $explore = new ExploreService($settingsService, $this->features->on('alumni_bridge'), $this->features->on('tour_page'));
            $this->view->share('explore', fn (string $path): ?array => $explore->forPage($path, (string) ($this->context->role() ?? '')));
        }
        $dashboard->setRooms(static fn (int $userId): array => (new MessageRepository($db))->inbox($userId, 'support'));
        $pages->setQuote($settingsService->philosophyQuote(...));
        $pages->setOpenIntake($applicationService->openIntake(...));

        // Public
        $r->get('/', $pages->home(...));
        $r->get('/about', $pages->about(...));
        $r->get('/philosophy', $pages->philosophy(...));
        $storyCtl = new StoryController($settingsService, $this->features, $this->view, $this->config->string('app.url'), $this->root . '/public', $this->storage('cache'));
        if ($this->features->on('tour_page')) {
            $r->get('/tour', $storyCtl->tour(...));
            $r->get('/tour/map', $storyCtl->map(...));
            $r->get('/tour/map.pdf', $storyCtl->mapPdf(...));
        }
        if ($this->features->on('join_page')) {
            $r->get('/join', $storyCtl->join(...));
        }
        $r->get('/safeguarding', $pages->safeguarding(...));

        // Accounts
        $r->get('/login', $authCtl->showLogin(...), [$guest]);
        $r->post('/login', $authCtl->login(...), [$csrf, $guest]);
        $r->post('/logout', $authCtl->logout(...), [$csrf]);

        // Admissions (public)
        $r->get('/apply', $apply->show(...));
        $r->post('/apply', $apply->submit(...), [$csrf]);
        $r->get('/apply/quiz', $apply->quiz(...));
        $r->post('/apply/quiz/start', $apply->startQuiz(...), [$csrf]);
        $r->post('/apply/quiz', $apply->submitQuiz(...), [$csrf]);
        $r->post('/apply/quiz/draw/{question}', $apply->drawQuiz(...), [$csrf]);
        $r->get('/apply/quiz/drawings/{drawing}', $apply->quizDrawing(...));
        $r->get('/apply/quiz/drawings/{drawing}/strokes', $apply->quizStrokes(...));
        $r->post('/apply/quiz/drawings/{drawing}/remove', $apply->removeQuizDrawing(...), [$csrf]);

        // Drawings: the page to draw on, and what students add to their answers and questions
        $r->get('/sketch', $drawingCtl->pad(...));
        $r->get('/apply/done', $apply->done(...));
        $r->get('/apply/status', $apply->statusForm(...));
        $r->post('/apply/status', $apply->status(...), [$csrf]);
        $r->get('/letters/{code}', $docs->letter(...));
        $r->get('/verify', $docs->verifyForm(...));
        $r->get('/verify/{code}', $docs->verify(...));

        // New students: setup code -> password -> agreement
        $r->get('/welcome', $welcome->codeForm(...));
        $r->post('/welcome', $welcome->checkCode(...), [$csrf]);
        $r->get('/welcome/password', $welcome->passwordForm(...));
        $r->post('/welcome/password', $welcome->setPassword(...), [$csrf]);
        $r->get('/welcome/onboarding', $welcome->onboardingForm(...), [$student]);
        $r->post('/welcome/onboarding', $welcome->completeOnboarding(...), [$csrf, $student]);

        // Logged in
        $r->get('/dashboard', $dashboard->index(...), [$member, $onboarded]);

        $r->post('/dashboard/database-update', $dashboard->updateDatabase(...), [$csrf, $tutor]);

        // Lessons: watching (students see published lessons; tutor sees all)
        $r->get('/lessons', $lessons->index(...), [$learner, $onboarded]);
        $r->get('/lessons/{id}', $lessons->show(...), [$learner, $onboarded]);
        $r->get('/lessons/{id}/file', $lessons->file(...), [$learner, $onboarded]);

        // Topics: the syllabus, and asking for help on a topic
        $r->get('/topics', $topicsCtl->index(...), [$learner, $onboarded]);
        $r->get('/topics/{id}', $topicsCtl->show(...), [$learner, $onboarded]);
        $r->post('/topics/{id}/request', $topicsCtl->ask(...), [$csrf, $student, $onboarded]);
        $r->post('/topics/{id}/report', $topicsCtl->report(...), [$csrf, $student, $onboarded]);

        // Notifications (the bell)
        $r->get('/notifications', $notificationsCtl->index(...), [$member]);
        $r->post('/notifications/read', $notificationsCtl->markRead(...), [$csrf, $member]);
        if ($this->features->on('realtime_stream')) {
            $r->get('/notifications/stream', $notificationsCtl->stream(...), [$member]);
        }
        $pushCtl = new PushController($this->push($db), $this->context);
        $r->post('/push', $pushCtl->add(...), [$csrf, $member]);
        $r->post('/push/remove', $pushCtl->remove(...), [$csrf]);
        $this->view->share('pushKey', $this->push($db)->key());

        // Tutor: ranked topic requests and the topic catalogue
        $r->get('/studio/requests', $studioTopics->requests(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/requests/{id}', $studioTopics->request(...), [$teacher, $onboarded, $guard('request')]);
        $r->post('/studio/requests/{id}/status', $studioTopics->setStatus(...), [$csrf, $teacher, $onboarded, $guard('request')]);
        $r->get('/studio/checks', $honesty->checks(...), [$tutor]);
        $r->post('/studio/checks/exception', $honesty->decideException(...), [$csrf, $tutor]);
        $r->post('/studio/checks/report', $honesty->reviewReport(...), [$csrf, $tutor]);
        $r->get('/studio/honesty', $honesty->report(...), [$tutor]);
        $r->get('/topic-options', $studioTopics->options(...), [new RequireRole($this->context, $this->returnTo, ['tutor', 'team', 'partner'])]);
        $r->get('/studio/topics', $studioTopics->topics(...), [$tutor]);
        $r->post('/studio/topics', $studioTopics->addTopic(...), [$csrf, $tutor]);
        $r->post('/studio/topics/import', $studioTopics->importTopics(...), [$csrf, $tutor]);
        $r->get('/studio/topics/{id}', $studioTopics->editTopic(...), [$tutor]);
        $r->post('/studio/topics/{id}', $studioTopics->updateTopic(...), [$csrf, $tutor]);

        // School partners: their own school's coverage and textbooks
        $r->get('/partner/coverage', $schoolsCtl->coverage(...), [$partner]);
        $r->post('/partner/coverage', $schoolsCtl->saveCoverage(...), [$csrf, $partner]);
        $r->post('/partner/coverage/checked', $schoolsCtl->markChecked(...), [$csrf, $partner]);
        if ($classTicks !== null) {
            $inSchool = new SchoolGuard($this->context);
            $ownClass = new SchoolGuard($this->context, $classService->schoolOf(...), 'class');
            $r->get('/partner/classes', $classCtl->index(...), [$partner, $inSchool]);
            $r->post('/partner/classes', $classCtl->add(...), [$csrf, $partner, $inSchool]);
            $r->get('/partner/classes/{class}', $classCtl->show(...), [$partner, $ownClass]);
            $r->post('/partner/classes/{class}', $classCtl->save(...), [$csrf, $partner, $ownClass]);
            $r->post('/partner/classes/{class}/leave', $classCtl->leave(...), [$csrf, $partner, $ownClass]);
            $r->get('/studio/classes/{class}', $classCtl->show(...), [$tutor]);
            $r->post('/studio/classes/{class}', $classCtl->save(...), [$csrf, $tutor]);
            $r->post('/studio/classes/{class}/end', $classCtl->end(...), [$csrf, $tutor]);
            $r->post('/studio/students/{id}/class', $classCtl->place(...), [$csrf, $tutor]);
            $r->post('/my-class', $classCtl->choose(...), [$csrf, $student, $onboarded]);
        }
        $r->post('/studio/students/{id}/open-early', $classCtl->openEarly(...), [$csrf, $tutor]);
        $r->get('/partner/textbooks', $schoolsCtl->textbooks(...), [$partner]);
        $r->post('/partner/textbooks', $schoolsCtl->addTextbook(...), [$csrf, $partner]);
        $r->get('/partner/textbooks/{book}', $schoolsCtl->refs(...), [$partner]);
        $r->post('/partner/textbooks/{book}', $schoolsCtl->saveRefs(...), [$csrf, $partner]);
        $r->post('/partner/textbooks/{book}/remove', $schoolsCtl->removeTextbook(...), [$csrf, $partner]);

        // Tutor: partners and schools (the tutor can also enter a school's reports)
        $r->get('/studio/partners', $partnersCtl->index(...), [$tutor]);
        $r->post('/studio/partners', $partnersCtl->invite(...), [$csrf, $tutor]);
        $r->get('/studio/partners/{id}', $partnersCtl->show(...), [$tutor]);
        $r->post('/studio/partners/{id}/code', $partnersCtl->newCode(...), [$csrf, $tutor]);
        $r->post('/studio/partners/{id}/code/hide', $partnersCtl->hideCode(...), [$csrf, $tutor]);
        $r->post('/studio/partners/{id}/status', $partnersCtl->setStatus(...), [$csrf, $tutor]);
        $r->get('/studio/schools/{school}', $schoolsCtl->summary(...), [$tutor]);
        $r->get('/studio/schools/{school}/coverage', $schoolsCtl->coverage(...), [$tutor]);
        $r->post('/studio/schools/{school}/coverage', $schoolsCtl->saveCoverage(...), [$csrf, $tutor]);
        $r->post('/studio/schools/{school}/coverage/checked', $schoolsCtl->markChecked(...), [$csrf, $tutor]);
        $r->get('/studio/schools/{school}/textbooks', $schoolsCtl->textbooks(...), [$tutor]);
        $r->post('/studio/schools/{school}/textbooks', $schoolsCtl->addTextbook(...), [$csrf, $tutor]);
        $r->get('/studio/schools/{school}/textbooks/{book}', $schoolsCtl->refs(...), [$tutor]);
        $r->post('/studio/schools/{school}/textbooks/{book}', $schoolsCtl->saveRefs(...), [$csrf, $tutor]);
        $r->post('/studio/schools/{school}/textbooks/{book}/remove', $schoolsCtl->removeTextbook(...), [$csrf, $tutor]);

        // Exams, assignments and exercises: students
        $r->get('/assessments', $assessCtl->index(...), [$student, $onboarded]);
        $r->get('/assessments/{id}', $assessCtl->show(...), [$student, $onboarded]);
        $r->post('/assessments/{id}/start', $assessCtl->start(...), [$csrf, $student, $onboarded]);
        $r->get('/assessments/{id}/take', $assessCtl->take(...), [$student, $onboarded]);
        $r->post('/assessments/{id}/save', $assessCtl->save(...), [$csrf, $student, $onboarded]);
        $r->get('/assessments/{id}/result', $assessCtl->result(...), [$student, $onboarded]);

        $r->post('/assessments/{id}/drawings/{question}', $drawingCtl->save(...), [$csrf, $student, $onboarded]);
        $r->post('/assessments/{id}/photos/{question}', $drawingCtl->photo(...), [$csrf, $student, $onboarded]);
        $r->post('/drawings/{id}/remove', $drawingCtl->remove(...), [$csrf, $student, $onboarded]);
        $r->get('/drawings/{id}', $drawingCtl->show(...), [$member, $onboarded]);
        $r->get('/drawings/{id}/marks', $drawingCtl->marks(...), [$member, $onboarded]);
        $r->get('/drawings/{id}/strokes', $drawingCtl->strokes(...), [$member, $onboarded]);
        $r->post('/assessments/{id}/recheck', $assessCtl->recheck(...), [$csrf, $student, $onboarded]);

        // Notes and slides: students read up to each checkpoint
        $r->get('/notes', $notesCtl->index(...), [$student, $onboarded]);
        $r->get('/notes/{id}', $notesCtl->show(...), [$student, $onboarded]);
        $r->get('/notes/{id}/slides', $notesCtl->slides(...), [$student, $onboarded]);
        $r->post('/notes/{id}/checkpoint/{block}', $notesCtl->submit(...), [$csrf, $student, $onboarded]);
        $r->get('/notes/{id}/booklet', $bookletCtl->studentPrint(...), [$student, $onboarded]);
        $r->get('/notes/{id}/booklet.pdf', $bookletCtl->studentPdf(...), [$student, $onboarded]);
        $r->get('/notes/{id}/images/{block}', $notesCtl->image(...), [$student, $onboarded]);

        // Tutor: notes and slides
        $r->get('/studio/notes', $studioNotes->index(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/notes/new', $studioNotes->create(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/notes', $studioNotes->create(...), [$csrf, $teacher, $onboarded, $guard()]);
        $r->get('/studio/notes/import', $studioNotes->import(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/notes/import', $studioNotes->import(...), [$csrf, $teacher, $onboarded, $guard()]);
        $r->get('/studio/notes/ready', $readyNotes->index(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/notes/ready', $readyNotes->publish(...), [$csrf, new RequireRole($this->context, $this->returnTo, ['tutor', 'team']), $onboarded, $guard()]);
        $r->post('/studio/notes/ready/renew', $readyNotes->renew(...), [$csrf, new RequireRole($this->context, $this->returnTo, ['tutor', 'team']), $onboarded, $guard()]);
        $r->get('/studio/notes/ready/pictures/{name}', $readyNotes->picture(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/notes/ready/{key}/draft', $readyNotes->draft(...), [$csrf, new RequireRole($this->context, $this->returnTo, ['tutor', 'team']), $onboarded, $guard()]);
        $r->get('/studio/notes/ready/{key}', $readyNotes->show(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/notes/guide', $studioNotes->guide(...), [new RequireRole($this->context, $this->returnTo, ['tutor', 'team', 'partner'])]);
        $r->post('/studio/notes/preview', $studioNotes->preview(...), [$csrf, new RequireRole($this->context, $this->returnTo, ['tutor', 'team', 'partner'])]);
        $r->get('/studio/notes/board-list', $board->notes(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/notes/board-search', $board->search(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/notes/{id}', $studioNotes->edit(...), [$teacher, $onboarded, $guard('note')]);
        $r->get('/studio/notes/{id}/board', $board->note(...), [$teacher, $onboarded, $guard('note')]);
        $r->post('/studio/board/picture', $board->picture(...), [$csrf, ...$recorder, $onboarded]);
        $r->get('/studio/notes/{id}/booklet', $bookletCtl->studioPrint(...), [$teacher, $onboarded, $guard('note')]);
        $r->get('/studio/notes/{id}/booklet.pdf', $bookletCtl->studioPdf(...), [$teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/booklet', $bookletCtl->save(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/booklet/skip', $bookletCtl->skip(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/booklet/again', $bookletCtl->again(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}', $studioNotes->update(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->get('/studio/notes/{id}/slides', $studioNotes->slides(...), [$teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/slides', $studioNotes->updateSlide(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/order', $studioNotes->reorder(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/text', $studioNotes->addText(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/image', $studioNotes->addImage(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/checkpoint', $studioNotes->addCheckpoint(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->get('/studio/notes/{id}/images/{block}', $studioNotes->image(...), [$teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/blocks/{block}', $studioNotes->updateBlock(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/blocks/{block}/align', $studioNotes->alignBlock(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/blocks/{block}/delete', $studioNotes->deleteBlock(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/blocks/{block}/move', $studioNotes->moveBlock(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/review', $reviewCtl->request(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        $r->post('/studio/notes/{id}/library/{action}', $studioLibrary->note(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        if ($noteComments !== null) {
            $r->post('/studio/notes/{id}/comments', $reviewCtl->comment(...), [$csrf, $teacher, $onboarded, $guard('note')]);
            $r->post('/studio/notes/{id}/comments/{comment}/resolve', $reviewCtl->resolveComment(...), [$csrf, $teacher, $onboarded, $guard('note')]);
        }
        $r->post('/studio/notes/{id}/{action}', $studioNotes->action(...), [$csrf, $teacher, $onboarded, $guard('note')]);

        // Community: lesson discussions, exit tickets, challenges, the wall, tags, badges
        $talker = new RequireRole($this->context, $this->returnTo, ['tutor', 'student']);
        $r->post('/lessons/{id}/comments', $communityCtl->comment(...), [$csrf, $talker, $onboarded]);
        $r->post('/lessons/{id}/follow', $communityCtl->follow(...), [$csrf, $talker, $onboarded]);
        $r->post('/notes/{id}/comments', $communityCtl->comment(...), [$csrf, $student, $onboarded]);
        $r->post('/notes/{id}/follow', $communityCtl->follow(...), [$csrf, $student, $onboarded]);
        $r->post('/ask', $questionsCtl->ask(...), [$csrf, $talker, $onboarded]);
        $r->post('/lessons/{id}/progress', $questionsCtl->progress(...), [$csrf, $student, $onboarded]);
        $r->get('/session/token', $questionsCtl->token(...), [$member]);
        $r->post('/lessons/{id}/corrections', $correctionsCtl->send(...), [$csrf, $student, $onboarded]);
        $r->post('/notes/{id}/corrections', $correctionsCtl->send(...), [$csrf, $student, $onboarded]);
        $r->get('/studio/corrections', $correctionsCtl->index(...), [$teacher, $onboarded]);
        $r->post('/studio/corrections/{id}', $correctionsCtl->answer(...), [$csrf, $teacher, $onboarded]);
        $r->get('/studio/asked', $questionsCtl->index(...), [$teacher, $onboarded]);
        $r->post('/studio/asked/{id}', $questionsCtl->reply(...), [$csrf, $teacher, $onboarded]);
        $r->post('/lessons/{id}/exit-ticket', $communityCtl->exitTicket(...), [$csrf, $student, $onboarded]);
        $r->post('/comments/{id}/react', $communityCtl->react(...), [$csrf, $talker, $onboarded]);
        $r->post('/comments/{id}/report', $communityCtl->report(...), [$csrf, $student, $onboarded]);
        $r->post('/comments/{id}/{action}', $communityCtl->moderateComment(...), [$csrf, $tutor]);
        $r->get('/community', $communityCtl->hub(...), [$student, $onboarded]);
        $r->get('/community/challenges/{id}', $communityCtl->challenge(...), [$talker, $onboarded]);
        $r->post('/community/challenges/{id}', $communityCtl->answer(...), [$csrf, $student, $onboarded]);
        $r->get('/community/wall', $communityCtl->wall(...), [$talker, $onboarded]);
        $r->post('/community/wall', $communityCtl->postWall(...), [$csrf, $student, $onboarded]);
        $r->get('/community/wall/{id}/photo', $communityCtl->wallPhoto(...), [$talker, $onboarded]);
        $r->post('/community/wall/{id}/report', $communityCtl->reportWall(...), [$csrf, $student, $onboarded]);
        $r->get('/community/tags/{tag}', $communityCtl->tag(...), [$talker, $onboarded]);
        $moderation = new ModerationController(new ModerationService(new ModerationRepository($db), $audit), new MemberRemovalService(new MemberRepository($db), $audit, $this->storage('')), $this->context, $this->session, $this->view);
        $r->get('/studio/moderation', $moderation->index(...), [$tutor]);
        $r->post('/studio/moderation/remove', $moderation->removeMessage(...), [$csrf, $tutor]);
        $r->post('/studio/moderation/{id}/restore', $moderation->restoreMessage(...), [$csrf, $tutor]);
        $r->get('/studio/members/{id}/remove', $moderation->confirmRemoval(...), [$tutor]);
        $r->post('/studio/members/{id}/remove', $moderation->removeMember(...), [$csrf, $tutor]);
        $r->post('/studio/members/{id}/restore', $moderation->restoreMember(...), [$csrf, $tutor]);
        $r->get('/studio/members/{id}/erase', $moderation->confirmErase(...), [$tutor]);
        $r->post('/studio/members/{id}/erase', $moderation->eraseMember(...), [$csrf, $tutor]);
        $r->get('/studio/community', $communityCtl->studio(...), [$tutor]);
        $r->post('/studio/community/challenges', $communityCtl->createChallenge(...), [$csrf, $tutor]);
        $r->post('/studio/community/challenges/{id}/explain', $communityCtl->explain(...), [$csrf, $tutor]);
        $r->post('/studio/community/challenges/{id}/delete', $communityCtl->deleteChallenge(...), [$csrf, $tutor]);
        $r->post('/studio/community/wall/{id}/{action}', $communityCtl->moderateWall(...), [$csrf, $tutor]);
        $r->post('/studio/community/reports/{id}/keep', $communityCtl->keepReport(...), [$csrf, $tutor]);

        // Question Contributor and Guest Teacher
        $rolesCtl = new TeacherRolesController(new QuestionSuggestionService(new QuestionSuggestionRepository($db), new QuestionRepository($db), new ReviewRepository($db), new TopicRepository($db), $this->notifications($db)),
            $guestTeachers, $topicService, $this->context, $this->session, $this->view);
        $r->get('/partner/questions', $rolesCtl->questions(...), [$partner]);
        $r->post('/partner/questions', $rolesCtl->suggest(...), [$csrf, $partner]);
        $r->get('/studio/question-suggestions', $rolesCtl->review(...), [$tutor]);
        $r->post('/studio/question-suggestions/{id}', $rolesCtl->decide(...), [$csrf, $tutor]);
        $r->post('/studio/partners/{id}/guest', $rolesCtl->setGuest(...), [$csrf, $tutor]);
        $r->post('/studio/partners/{id}/certificate', $partnersCtl->certificate(...), [$csrf, $tutor]);
        $invitationsCtl = new InvitationController(new InvitationService($documentService, $settingsService->tutorWhatsapp(...), $this->mail($db), $this->config->string('app.url')), $this->context, $this->view, $this->session);
        $r->get('/studio/invitations', $invitationsCtl->index(...), [$tutor]);
        $r->post('/studio/invitations', $invitationsCtl->issue(...), [$csrf, $tutor]);

        // Partner teachers: syllabus topics, progress of their students, invitations to present a lesson
        $workCtl = new PartnerWorkController($partnerService, $topicService, $contributionService, $requestService,
            $schoolProgress = new SchoolProgressService(new SchoolProgressRepository($db), new CoverageRepository($db)), $guestTeachers, $this->context, $this->session, $this->view);
        $ownSchool = new SchoolGuard($this->context);
        // The school in numbers: the tutor can always print or send it; head teachers see their own school
        $headCtl = new HeadTeacherController(new HeadTeacherService($db, $users, new HeadTeacherRepository($db), new SchoolRepository($db), new StudentRepository($db), $schoolProgress,
            $schoolService, $auditLog, new RateLimiter(new RateLimitRepository($db)), $classTicks !== null), $schoolService, $this->context, $this->session, $this->view,
            $this->config->string('app.url'), $this->root . '/public');
        $r->get('/studio/schools/{school}/report', $headCtl->summary(...), [$tutor]);
        $r->get('/studio/schools/{school}/report.pdf', $headCtl->pdf(...), [$tutor]);
        if ($this->features->on('head_teacher_view')) {
            $headTeacher = new RequireRole($this->context, $this->returnTo, ['head_teacher']);
            $this->view->share('headTeachers', true);
            $dashboard->setSchool($headCtl->dashboard(...));
            $r->get('/school/summary', $headCtl->summary(...), [$headTeacher, $ownSchool]);
            $r->get('/school/summary.pdf', $headCtl->pdf(...), [$headTeacher, $ownSchool]);
            $r->get('/studio/head-teachers', $headCtl->index(...), [$tutor]);
            $r->post('/studio/head-teachers', $headCtl->invite(...), [$csrf, $tutor]);
            $r->post('/studio/head-teachers/{id}/code', $headCtl->newCode(...), [$csrf, $tutor]);
            $r->post('/studio/head-teachers/{id}/status', $headCtl->setStatus(...), [$csrf, $tutor]);
        }
        $r->get('/partner/progress', $workCtl->progress(...), [$partner, $ownSchool]);
        if ($this->features->on('partner_syllabus')) {
            $r->get('/partner/topics', $workCtl->topics(...), [$partner, $ownSchool]);
            $r->post('/partner/topics', $workCtl->addTopic(...), [$csrf, $partner, $ownSchool]);
            $r->get('/partner/topics/{id}', $workCtl->topic(...), [$partner, $ownSchool]);
            $r->post('/partner/topics/{id}', $workCtl->changeTopic(...), [$csrf, $partner, $ownSchool]);
            $r->post('/partner/topics/{id}/request', $workCtl->askLesson(...), [$csrf, $partner, $ownSchool]);
        }
        if ($guestInvites) {
            $partnersCtl->setGuestData(static function (array $p) use ($guestTeachers, $requestService, $topicService): array {
                $topics = ['Asked for' => []];
                foreach ($requestService->ranked(['status' => 'active']) as $q) {
                    if (in_array($q['subject'], $p['subject_list'], true)) {
                        $topics['Asked for'][(int) $q['topic_id']] = 'Form ' . $q['form'] . ': ' . $q['topic_title'] . ' (' . $q['votes'] . ')';
                    }
                }
                foreach ($p['subject_list'] as $s) {
                    for ($f = 1; $f <= 4; $f++) {
                        $topics['Form ' . $f . ' ' . (Subjects::NAMES[$s] ?? $s)] = array_column($topicService->optionsFor($f, $s), 'label', 'id');
                    }
                }

                return ['invitations' => $guestTeachers->invitations((int) $p['id']), 'topics' => array_filter($topics)];
            });
            $r->post('/partner/invitations/{id}', $workCtl->answerInvitation(...), [$csrf, $partner]);
            $r->get('/partner/guest-agreement', $workCtl->agreement(...), [$partner]);
            $r->post('/partner/guest-agreement', $workCtl->agree(...), [$csrf, $partner]);
            $r->post('/studio/partners/{id}/invite', $workCtl->invite(...), [$csrf, $tutor]);
            $r->post('/studio/partners/{id}/invitations/{invitation}/revoke', $workCtl->revoke(...), [$csrf, $tutor]);
        }

        // Partner teachers check notes and sign
        if ($noteComments !== null) {
            $r->post('/partner/reviews/{id}/comments', $reviewCtl->comment(...), [$csrf, $partner]);
            $r->post('/partner/reviews/{id}/comments/{comment}/resolve', $reviewCtl->resolveComment(...), [$csrf, $partner]);
        }
        $r->get('/partner/reviews', $reviewCtl->queue(...), [$partner]);
        $r->get('/partner/reviews/{id}', $reviewCtl->show(...), [$partner]);
        $r->post('/partner/reviews/{id}', $reviewCtl->decide(...), [$csrf, $partner]);
        $r->get('/partner/reviews/{id}/images/{block}', $reviewCtl->image(...), [$partner]);
        $r->get('/partner/signature', $reviewCtl->signatureForm(...), [$partner]);
        $r->post('/partner/signature', $reviewCtl->saveSignature(...), [$csrf, $partner]);
        $r->get('/partner/signature/image', $reviewCtl->mySignature(...), [$partner]);
        $r->get('/reviews/{id}/signature', $reviewCtl->signature(...));
        $r->get('/partner/reviews/lessons/{id}', $lessonReviewCtl->show(...), [$partner]);
        $r->post('/partner/reviews/lessons/{id}', $lessonReviewCtl->decide(...), [$csrf, $partner]);
        $r->get('/partner/reviews/lessons/{id}/file', $lessonReviewCtl->file(...), [$partner]);
        $r->get('/partner/reviews/lessons/{id}/handout', $lessonReviewCtl->handout(...), [$partner]);
        $r->get('/reviews/lessons/{id}/signature', $lessonReviewCtl->signature(...));
        $r->post('/studio/lessons/{id}/review', $lessonReviewCtl->request(...), [$csrf, $teacher, $onboarded, $guard('lesson')]);

        // The free public library: no account needed
        $r->get('/library', $libraryCtl->index(...));
        $r->get('/go/{type}/{id}', $libraryCtl->go(...));
        $r->get('/library/notes/{id}', $libraryCtl->note(...));
        $r->get('/library/notes/{id}/slides', $libraryCtl->slides(...));
        $r->get('/library/notes/{id}/print', $bookletCtl->libraryPrint(...));
        $r->get('/library/notes/{id}/booklet.pdf', $bookletCtl->libraryPdf(...));
        $r->get('/library/notes/{id}/images/{block}', $libraryCtl->image(...));
        $r->get('/library/lessons/{id}/handout', $libraryCtl->handout(...));

        // The practice library and playground: public where the tutor allows it; students see what their school has taught
        $r->get('/playground', $playgroundCtl->index(...));
        $r->post('/playground/progress', $playgroundCtl->save(...), [$csrf, $student]);
        $r->get('/playground/{id}', $playgroundCtl->topic(...));
        $r->get('/playground/{id}/items', $playgroundCtl->items(...));
        $r->get('/studio/playground', $playgroundCtl->studio(...), [$teacher, $onboarded]);
        $r->post('/studio/playground/drafts', $playgroundCtl->publishDrafts(...), [$csrf, $teacher, $onboarded]);
        $r->get('/studio/playground/{id}', $playgroundCtl->edit(...), [$teacher, $onboarded]);
        $r->post('/studio/playground/{id}', $playgroundCtl->update(...), [$csrf, $teacher, $onboarded]);
        // English: word lists, guides and the playground (no account needed), and corrections to the lists
        $r->get('/english', $englishCtl->index(...));
        $r->post('/english/progress', $englishCtl->save(...), [$csrf, $student]);
        // The writing studio: guides and the writer for everyone; drafts and sending for students; answers by teachers of English
        $r->get('/english/writing', $writingCtl->index(...));
        $r->get('/english/writing/drafts', $writingCtl->drafts(...), [$student]);
        $r->post('/english/writing/drafts', $writingCtl->saveDraft(...), [$csrf, $student]);
        $r->post('/english/writing/drafts/delete', $writingCtl->deleteDraft(...), [$csrf, $student]);
        $r->post('/english/writing/send', $writingCtl->send(...), [$csrf, $student]);
        $r->get('/english/writing/sent/{id}', $writingCtl->sent(...), [$student]);
        $r->post('/english/writing/sent/{id}/recheck', $writingCtl->askRecheck(...), [$csrf, $student]);
        $r->get('/english/writing/{kind}', $writingCtl->kind(...));
        $r->get('/english/writing/{kind}/write', $writingCtl->write(...));
        $r->get('/studio/writing/{id}', $writingCtl->read(...), [$teacher, $onboarded]);
        $r->post('/studio/writing/{id}', $writingCtl->mark(...), [$csrf, $teacher, $onboarded]);
        $r->post('/studio/writing/{id}/recheck', $writingCtl->decideRecheck(...), [$csrf, $teacher, $onboarded]);
        $r->get('/english/{topic}', $englishCtl->topic(...));
        $r->get('/english/{topic}/guide', $englishCtl->guide(...));
        $r->get('/english/{topic}/practise', $englishCtl->practise(...));
        $r->get('/english/{topic}/data/{n}', $englishCtl->data(...));
        $r->get('/studio/english', $englishCtl->review(...), [$teacher, $onboarded]);
        $r->get('/studio/english/{topic}/{id}', $englishCtl->edit(...), [$teacher, $onboarded]);
        $r->post('/studio/english/{topic}/{id}', $englishCtl->update(...), [$csrf, $teacher, $onboarded]);

        // Messages, the private room and the student overview
        $r->get('/messages', $messagesCtl->index(...), [$member, $onboarded]);
        $r->get('/messages/new', $messagesCtl->create(...), [$member, $onboarded]);
        $r->post('/messages', $messagesCtl->store(...), [$csrf, $member, $onboarded]);
        $r->post('/messages/announce', $messagesCtl->announce(...), [$csrf, $teacher, $onboarded]);
        $r->get('/messages/{id}', $messagesCtl->show(...), [$member, $onboarded]);
        $r->post('/messages/{id}/reply', $messagesCtl->reply(...), [$csrf, $member, $onboarded]);
        $r->get('/support', $supportCtl->mine(...), [$student, $onboarded]);
        $r->post('/support', $supportCtl->send(...), [$csrf, $student, $onboarded]);
        $r->get('/studio/support', $supportCtl->index(...), [$tutor]);
        $r->get('/studio/support/{id}', $supportCtl->show(...), [$teacher, $onboarded]);
        $r->post('/studio/support/{id}', $supportCtl->reply(...), [$csrf, $teacher, $onboarded]);
        $r->post('/studio/support/{id}/members', $supportCtl->addMember(...), [$csrf, $tutor]);
        $r->post('/studio/support/{id}/guardian', $supportCtl->guardianNotified(...), [$csrf, $tutor]);
        $r->get('/studio/students', $studentsCtl->index(...), [$tutor]);
        $r->get('/studio/students/{id}', $studentsCtl->show(...), [$tutor]);
        $r->post('/studio/students/{id}/contact', $studentsCtl->logContact(...), [$csrf, $tutor]);
        $r->post('/studio/students/{id}/invite', $supportCtl->invite(...), [$csrf, $tutor]);

        // MANEB, alumni and office hours
        $r->get('/results', $manebCtl->public(...));
        $r->get('/revision', $manebCtl->revision(...), [$student, $onboarded]);
        $r->get('/results/mine', $manebCtl->results(...), [$booker, $onboarded]);
        $r->post('/results/mine', $manebCtl->saveResults(...), [$csrf, $booker, $onboarded]);
        $r->get('/studio/results', $manebCtl->studio(...), [$tutor]);
        $r->post('/studio/results/{id}/verify', $manebCtl->verify(...), [$csrf, $tutor]);
        if ($bridgeOn) {
            $bridgeCtl = new AlumniBridgeController($bridge, $bridgeSettings, new AvatarService($users, $this->storage('')), $this->team($db, $users, $auditLog), $studentForm, $this->context, $this->session, $this->view);
            $dashboard->setBridge(static fn (string $role, int $id): ?array => match ($role) {
                'alumni' => $bridge->journey($id),
                'student' => ($studentForm($id) ?? 0) >= 3 ? ['story' => $bridge->storyOfTheWeek()] : null,
                'team' => $bridge->isStaff($role, $id) ? ['coordinates' => true] : null,
                default => null,
            });
            $r->get('/alumni-bridge', $bridgeCtl->about(...));
            $r->get('/alumni-bridge/photo/{id}', $bridgeCtl->photo(...));
            $r->post('/alumni/stage', $bridgeCtl->saveStage(...), [$csrf, $alumnus]);
            $r->post('/alumni/steps', $bridgeCtl->saveSteps(...), [$csrf, $alumnus]);
            $r->post('/alumni/settled', $bridgeCtl->askSettled(...), [$csrf, $alumnus]);
            $r->get('/alumni/story', $bridgeCtl->story(...), [$alumnus]);
            $r->post('/alumni/story', $bridgeCtl->saveStory(...), [$csrf, $alumnus]);
            $r->post('/alumni/story/remove', $bridgeCtl->removeStory(...), [$csrf, $alumnus]);
            $r->get('/alumni/stories', $bridgeCtl->stories(...), [$member, $onboarded]);
            $r->post('/alumni/stories/{id}/review', $bridgeCtl->reviewStory(...), [$csrf, $member, $onboarded]);
            $r->get('/alumni/guides', $bridgeCtl->guides(...), [$member, $onboarded]);
            $r->post('/alumni/guides', $bridgeCtl->addGuide(...), [$csrf, $member, $onboarded]);
            $r->get('/alumni/guides/{id}', $bridgeCtl->guide(...), [$member, $onboarded]);
            $r->post('/alumni/guides/{id}/edit', $bridgeCtl->editGuide(...), [$csrf, $teacher, $onboarded]);
            $r->post('/alumni/guides/{id}/review', $bridgeCtl->reviewGuide(...), [$csrf, $member, $onboarded]);
            $r->get('/alumni/questions', $bridgeCtl->questions(...), [$member, $onboarded]);
            $r->post('/alumni/questions', $bridgeCtl->ask(...), [$csrf, $member, $onboarded]);
            $r->get('/alumni/questions/{id}', $bridgeCtl->question(...), [$member, $onboarded]);
            $r->post('/alumni/questions/{id}/answer', $bridgeCtl->answer(...), [$csrf, $member, $onboarded]);
            $r->post('/alumni/questions/{id}/show', $bridgeCtl->showQuestion(...), [$csrf, $teacher, $onboarded]);
            $r->post('/alumni/answers/{id}/review', $bridgeCtl->reviewAnswer(...), [$csrf, $member, $onboarded]);
            $r->get('/studio/alumni-bridge', $bridgeCtl->desk(...), [$teacher, $onboarded]);
            $r->post('/studio/alumni-bridge/coordinator', $bridgeCtl->saveCoordinator(...), [$csrf, $tutor]);
            $r->post('/studio/alumni-bridge/stories/{id}', $bridgeCtl->reviewStory(...), [$csrf, $teacher, $onboarded]);
            $r->get('/studio/alumni-bridge/{id}', $bridgeCtl->person(...), [$teacher, $onboarded]);
            $r->post('/studio/alumni-bridge/{id}', $bridgeCtl->savePerson(...), [$csrf, $teacher, $onboarded]);
            $r->post('/studio/alumni-bridge/{id}/steps', $bridgeCtl->savePersonSteps(...), [$csrf, $teacher, $onboarded]);
        }
        $r->get('/alumni', $alumniCtl->home(...), [$alumnus]);
        $r->post('/alumni', $alumniCtl->saveProfile(...), [$csrf, $alumnus]);
        $r->get('/alumni/community', $alumniCtl->community(...), [$member, $onboarded]);
        $r->post('/alumni/community', $alumniCtl->createPost(...), [$csrf, $member, $onboarded]);
        $r->get('/alumni/community/{id}', $alumniCtl->post(...), [$member, $onboarded]);
        $r->post('/alumni/community/{id}/reply', $alumniCtl->reply(...), [$csrf, $member, $onboarded]);
        $r->post('/alumni/community/{id}/moderate', $alumniCtl->moderate(...), [$csrf, $tutor]);
        $r->get('/studio/alumni', $alumniCtl->studio(...), [$tutor]);
        $r->get('/studio/year-end', $alumniCtl->yearEnd(...), [$tutor]);
        $r->post('/studio/year-end', $alumniCtl->applyYearEnd(...), [$csrf, $tutor]);
        $r->get('/office-hours', $officeCtl->index(...), [$booker, $onboarded]);
        $r->post('/office-hours/{id}/book', $officeCtl->book(...), [$csrf, $booker, $onboarded]);
        $r->post('/office-hours/{id}/cancel', $officeCtl->cancel(...), [$csrf, $booker, $onboarded]);
        $r->get('/studio/office-hours', $officeCtl->studio(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/office-hours', $officeCtl->create(...), [$csrf, $teacher, $onboarded, $guard()]);
        $r->get('/studio/office-hours/{id}', $officeCtl->slot(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/office-hours/{id}/cancel', $officeCtl->cancelSlot(...), [$csrf, $teacher, $onboarded, $guard()]);
        $r->post('/studio/office-hours/bookings/{id}', $officeCtl->markBooking(...), [$csrf, $teacher, $onboarded, $guard()]);

        // The SMART Circle Team, "Try as", settings and backup (admin)
        $teamOnly = new RequireRole($this->context, $this->returnTo, ['team']);
        $r->get('/studio/team', $teamCtl->index(...), [$tutor]);
        $r->post('/studio/team', $teamCtl->invite(...), [$csrf, $tutor]);
        $r->get('/studio/team/{id}', $teamCtl->show(...), [$tutor]);
        $r->post('/studio/team/{id}/code', $teamCtl->newCode(...), [$csrf, $tutor]);
        $r->post('/studio/team/{id}/code/hide', $teamCtl->hideCode(...), [$csrf, $tutor]);
        $r->post('/studio/team/{id}/subjects', $teamCtl->subjects(...), [$csrf, $tutor]);
        $r->post('/studio/team/{id}/status', $teamCtl->status(...), [$csrf, $tutor]);
        $teamPage = new TeamPageService(new \SmartCircle\Data\Repositories\TeamPageRepository($db));
        $teamPageCtl = new TeamPageController($teamPage, new AvatarService($users, $this->storage('')), $settingsService, $this->view);
        $r->get('/team', $teamPageCtl->show(...));
        $r->get('/team/photo/{id}', $teamPageCtl->photo(...));
        $r->get('/team/agreement', $teamCtl->agreement(...), [$teamOnly]);
        $r->post('/team/agreement', $teamCtl->agree(...), [$csrf, $teamOnly]);
        $r->get('/studio/settings', $adminCtl->settings(...), [$tutor]);
        $mailCtl = new MailController($this->mail($db), $this->context, $this->session, $this->view, $this->engagement($db)['jobs']);
        $engagementCtl = new EngagementController($this->engagement($db)['seats'], $this->engagement($db)['templates'], $this->engagement($db)['jobs'], $this->context, $this->session, $this->view);
        $r->get('/studio/seats', $engagementCtl->seats(...), [$tutor]);
        $r->post('/studio/seats/{id}/nudge', $engagementCtl->nudge(...), [$csrf, $tutor]);
        $r->post('/studio/seats/{id}/pause', $engagementCtl->pause(...), [$csrf, $tutor]);
        $r->post('/studio/seats/{id}/release', $engagementCtl->release(...), [$csrf, $tutor]);
        $r->get('/studio/templates', $engagementCtl->templates(...), [$tutor]);
        $r->get('/studio/templates/{key}', $engagementCtl->template(...), [$tutor]);
        $r->post('/studio/templates/{key}', $engagementCtl->saveTemplate(...), [$csrf, $tutor]);
        $r->post('/studio/templates/{key}/reset', $engagementCtl->resetTemplate(...), [$csrf, $tutor]);
        $r->post('/studio/digest/send', $engagementCtl->digestNow(...), [$csrf, $tutor]);
        // What waits for the tutor, and the links in the emails about it
        $actionsCtl = new TutorActionController($this->tutorActions($db), $this->context, $this->session, $this->view, $this->config->string('security.timer_key'), fn () => $this->mail($db)->sendDue(5, 6.0));
        if ($this->features->on('action_queue_admin')) {
            $dashboard->setActions($this->tutorActions($db)->card(...));
            $r->get('/studio/actions', $actionsCtl->index(...), [$tutor]);
            $r->post('/studio/actions/done', $actionsCtl->allDone(...), [$csrf, $tutor]);
            $r->post('/studio/actions/mute', $actionsCtl->mute(...), [$csrf, $tutor]);
            $r->post('/studio/actions/urgent', $actionsCtl->urgent(...), [$csrf, $tutor]);
            $r->post('/studio/actions/{id}/done', $actionsCtl->done(...), [$csrf, $tutor]);
        }
        $r->get('/studio/actions', static fn (Request $q): Response => Response::redirect('/dashboard')); // with the queue page off
        $r->get('/go/action', $actionsCtl->go(...));
        if ($this->features->on('tutor_action_email_edge')) {
            $r->post('/hooks/actions', $actionsCtl->timer(...)); // no form and no session: signed by our own timer
        }
        $r->get('/studio/mail', $mailCtl->index(...), [$tutor]);
        $reportCtl = new ReportController(new \SmartCircle\Application\Admin\ActivityReportService(new \SmartCircle\Data\Repositories\ReportRepository($db), new VisitRepository($db), $this->features->on('analytics_pipeline')), $this->view);
        $r->get('/studio/report', $reportCtl->show(...), [$tutor]);
        $r->get('/studio/report.csv', $reportCtl->csv(...), [$tutor]);
        $r->post('/studio/mail/send', $mailCtl->sendNow(...), [$csrf, $tutor]);
        $r->post('/studio/mail/compose', $mailCtl->compose(...), [$csrf, $tutor]);
        $r->post('/studio/mail/test', $mailCtl->test(...), [$csrf, $tutor]);
        $r->post('/studio/mail/retry', $mailCtl->retry(...), [$csrf, $tutor]);
        $r->post('/studio/guardians/{id}/email', $guardianCtl->email(...), [$csrf, $tutor]);
        $r->post('/studio/settings/{kind}/upload', $siteAssetCtl->upload(...), [$csrf, $tutor]);
        $r->post('/studio/settings/{kind}/remove', $siteAssetCtl->remove(...), [$csrf, $tutor]);
        $r->get('/site/{kind}', $siteAssetCtl->show(...));
        $r->post('/studio/settings', $adminCtl->saveSettings(...), [$csrf, $tutor]);
        $r->get('/studio/practice', $adminCtl->practice(...), [$tutor]);
        $r->post('/studio/practice/enter', $adminCtl->enter(...), [$csrf, $tutor]);
        $r->post('/studio/practice/reset', $adminCtl->reset(...), [$csrf, $tutor]);
        $r->post('/practice/leave', $adminCtl->leave(...), [$csrf, $member]);
        $r->post('/studio/practice/visitor', $adminCtl->enterVisitor(...), [$csrf, $tutor]);
        $r->post('/practice/visitor/leave', $adminCtl->leaveVisitor(...), [$csrf]);
        $r->post('/studio/backup', $adminCtl->backup(...), [$csrf, $tutor]);

        // Guardians, profiles and photos
        $r->get('/g/{token}', $guardianCtl->link(...));
        $r->post('/g/{token}', $guardianCtl->answer(...), [$csrf]);
        $r->get('/studio/guardians', $guardianCtl->index(...), [$tutor]);
        $r->get('/studio/guardians/{id}', $guardianCtl->show(...), [$tutor]);
        $r->post('/studio/guardians/{id}', $guardianCtl->update(...), [$csrf, $tutor]);
        $r->post('/studio/guardians/{id}/confirm', $guardianCtl->confirm(...), [$csrf, $tutor]);
        $r->post('/studio/guardians/{id}/sent', $guardianCtl->sent(...), [$csrf, $tutor]);
        $r->get('/profile', $profileCtl->show(...), [$member, $onboarded]);
        if ($this->features->on('api_v1')) {
            $profileCtl->setDevices($this->tokens($db));
            $r->post('/profile/devices/{id}/sign-out', $profileCtl->closeDevice(...), [$csrf, $member]);
        }
        $r->post('/profile/photo', $profileCtl->savePhoto(...), [$csrf, $member, $onboarded]);
        $r->post('/profile/email', $profileCtl->saveEmail(...), [$csrf, $member, $onboarded]);
        if ($home !== null) {
            $profileCtl->setHome($home);
            $r->post('/profile/greeting', $profileCtl->saveGreeting(...), [$csrf, $member, $onboarded]);
        }
        $r->post('/profile/title', $profileCtl->saveTitle(...), [$csrf, $member, $onboarded]);
        $r->post('/profile/bio', $profileCtl->saveBio(...), [$csrf, $member, $onboarded]);
        $r->post('/studio/people/{id}/title', $profileCtl->setTitleFor(...), [$csrf, $tutor]);
        $r->post('/profile/photo/remove', $profileCtl->removePhoto(...), [$csrf, $member, $onboarded]);
        $r->get('/avatars/{id}', $profileCtl->photo(...), [$member]);

        // Partner teachers' contributions
        $r->get('/partner/contribute', $contribCtl->page(...), [$partner]);
        $r->post('/partner/contribute/calendar', $contribCtl->calendar(...), [$csrf, $partner]);
        $r->post('/partner/contribute/resource', $contribCtl->share(...), [$csrf, $partner]);
        $r->post('/partner/contribute/suggest', $contribCtl->suggest(...), [$csrf, $partner]);
        $r->get('/partner/resources/{id}/file', $contribCtl->partnerFile(...), [$partner]);
        $r->get('/studio/contributions', $contribCtl->review(...), [$tutor]);
        $r->post('/studio/contributions/resources/{id}/reviewed', $contribCtl->reviewed(...), [$csrf, $tutor]);
        $r->get('/studio/resources/{id}/file', $contribCtl->adminFile(...), [$tutor]);
        $r->post('/studio/contributions/suggestions/{id}', $contribCtl->decide(...), [$csrf, $tutor]);
        $r->post('/studio/contributions/calendar/{id}/resolve', $contribCtl->resolve(...), [$csrf, $tutor]);

        // Quick 5, termly feedback and impact
        $r->get('/quick5', $learningCtl->quick5(...), [$student, $onboarded]);
        $r->post('/quick5', $learningCtl->check(...), [$csrf, $student, $onboarded]);
        $r->get('/feedback', $learningCtl->feedbackForm(...), [$student, $onboarded]);
        $r->post('/feedback', $learningCtl->sendFeedback(...), [$csrf, $student, $onboarded]);
        $r->get('/studio/impact', $learningCtl->impact(...), [$tutor]);
        $r->get('/studio/feedback', $learningCtl->feedbackReport(...), [$tutor]);

        // Grades and the academic calendar
        $r->get('/journey', $learningCtl->journey(...), [$student, $onboarded]);
        $r->get('/grades', $gradesCtl->mine(...), [$student, $onboarded]);
        $r->get('/studio/grades', $gradesCtl->book(...), [$tutor]);
        $r->get('/studio/grades/settings', $gradesCtl->settings(...), [$tutor]);
        $r->post('/studio/grades/settings', $gradesCtl->saveSettings(...), [$csrf, $tutor]);
        $r->post('/studio/grades/issue', $gradesCtl->issue(...), [$csrf, $tutor]);
        $r->get('/studio/grades/student/{id}', $gradesCtl->student(...), [$tutor]);
        $r->get('/studio/calendar', $calendarCtl->show(...), [$tutor]);
        $r->post('/studio/calendar/year', $calendarCtl->saveYear(...), [$csrf, $tutor]);
        $r->post('/studio/calendar/events', $calendarCtl->addEvent(...), [$csrf, $tutor]);
        $r->post('/studio/calendar/events/{id}/delete', $calendarCtl->deleteEvent(...), [$csrf, $tutor]);
        $r->get('/partner/calendar', $calendarCtl->show(...), [$partner]);
        $r->post('/partner/calendar/events', $calendarCtl->addEvent(...), [$csrf, $partner]);
        $r->post('/partner/calendar/events/{id}/delete', $calendarCtl->deleteEvent(...), [$csrf, $partner]);

        // Tutor: marking queue and re-checks
        $r->get('/studio/marking', $studioAssess->queue(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/rechecks', $studioAssess->rechecks(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/rechecks/{id}', $studioAssess->recheck(...), [$teacher, $onboarded, $guard('recheck')]);
        $r->post('/studio/rechecks/{id}', $studioAssess->resolveRecheck(...), [$csrf, $teacher, $onboarded, $guard('recheck')]);

        // Tutor: question bank, assessment builder, marking
        $r->get('/studio/questions', $studioAssess->bank(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/questions/new', $studioAssess->newQuestion(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/questions', $studioAssess->saveQuestion(...), [$csrf, $teacher, $onboarded, $guard()]);
        $r->get('/studio/section-options', $studioAssess->sectionOptions(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/questions/section', $studioAssess->batch(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/questions/section', $studioAssess->saveBatch(...), [$csrf, $teacher, $onboarded, $guard()]);
        $r->get('/studio/questions/sections/{id}', $studioAssess->section(...), [$teacher, $onboarded, $guard('section')]);
        $r->post('/studio/questions/sections/{id}', $studioAssess->saveSection(...), [$csrf, $teacher, $onboarded, $guard('section')]);
        $r->post('/studio/questions/sections/{id}/delete', $studioAssess->deleteSection(...), [$csrf, $teacher, $onboarded, $guard('section')]);
        $r->get('/studio/questions/{id}', $studioAssess->editQuestion(...), [$teacher, $onboarded, $guard('question')]);
        $r->post('/studio/questions/{id}', $studioAssess->saveQuestion(...), [$csrf, $teacher, $onboarded, $guard('question')]);
        $r->post('/studio/questions/{id}/delete', $studioAssess->deleteQuestion(...), [$csrf, $teacher, $onboarded, $guard('question')]);
        $r->get('/studio/assessments', $studioAssess->index(...), [$teacher, $onboarded, $guard()]);
        $r->get('/studio/assessments/new', $studioAssess->create(...), [$teacher, $onboarded, $guard()]);
        $r->post('/studio/assessments', $studioAssess->create(...), [$csrf, $teacher, $onboarded, $guard()]);
        $r->get('/studio/assessments/{id}', $studioAssess->show(...), [$teacher, $onboarded, $guard('assessment')]);
        $r->post('/studio/assessments/{id}', $studioAssess->update(...), [$csrf, $teacher, $onboarded, $guard('assessment')]);
        $r->post('/studio/assessments/{id}/questions', $studioAssess->addQuestion(...), [$csrf, $teacher, $onboarded, $guard('assessment')]);
        $r->post('/studio/assessments/{id}/questions/{question}/remove', $studioAssess->removeQuestion(...), [$csrf, $teacher, $onboarded, $guard('assessment')]);
        $r->post('/studio/assessments/{id}/questions/{question}/move', $studioAssess->moveQuestion(...), [$csrf, $teacher, $onboarded, $guard('assessment')]);
        $r->get('/studio/assessments/{id}/submissions', $studioAssess->submissions(...), [$teacher, $onboarded, $guard('assessment')]);
        $r->post('/studio/assessments/{id}/{action}', $studioAssess->action(...), [$csrf, $teacher, $onboarded, $guard('assessment')]);
        $r->get('/studio/submissions/{id}', $studioAssess->markForm(...), [$teacher, $onboarded, $guard('submission')]);
        $r->post('/studio/submissions/{id}/drawings/{drawing}', $drawingCtl->saveMarks(...), [$csrf, $teacher, $onboarded, $guard('submission')]);
        $r->post('/studio/submissions/{id}/drawings/{drawing}/clear', $drawingCtl->clearMarks(...), [$csrf, $teacher, $onboarded, $guard('submission')]);
        $r->post('/studio/submissions/{id}', $studioAssess->mark(...), [$csrf, $teacher, $onboarded, $guard('submission')]);

        // Tutor: recording studio and lesson management
        $r->get('/studio/lab', $studio->lab(...), [...$recorder, $onboarded, $guard()]);
        $referenceCtl = new ReferenceController();
        $r->get('/studio/reference', $referenceCtl->index(...), [...$recorder]);
        $r->get('/studio/reference/{key}', $referenceCtl->show(...), [...$recorder]);
        $r->get('/studio/lessons', $lessons->manage(...), [...$recorder, $onboarded, $guard()]);
        $r->get('/studio/lessons/{id}', $lessons->edit(...), [...$recorder, $onboarded, $guard('lesson')]);
        $r->post('/studio/lessons/{id}', $lessons->update(...), [$csrf, ...$recorder, $onboarded, $guard('lesson')]);
        $r->post('/studio/lessons/{id}/timeline', $lessons->timeline(...), [$csrf, ...$recorder, $onboarded, $guard('lesson')]);
        $r->get('/studio/lessons/{id}/handout', $studioLibrary->download(...), [...$recorder, $onboarded, $guard('lesson')]);
        $r->post('/studio/lessons/{id}/handout', $studioLibrary->upload(...), [$csrf, ...$recorder, $onboarded, $guard('lesson')]);
        $r->post('/studio/lessons/{id}/handout/{action}', $studioLibrary->handout(...), [$csrf, ...$recorder, $onboarded, $guard('lesson')]);
        $r->post('/studio/lessons/{id}/unpublish', $lessons->unpublish(...), [$csrf, $teacher, $onboarded, $guard('lesson')]);
        $r->post('/studio/lessons/{id}/delete', $lessons->delete(...), [$csrf, ...$recorder, $onboarded, $guard('lesson')]);

        // Tutor: admissions
        $r->get('/studio/quiz', $quizBankCtl->index(...), [$tutor]);
        $r->get('/studio/quiz/new', $quizBankCtl->create(...), [$tutor]);
        $r->post('/studio/quiz', $quizBankCtl->save(...), [$csrf, $tutor]);
        $r->post('/studio/quiz/approve', $quizBankCtl->approve(...), [$csrf, $tutor]);
        $r->get('/studio/quiz/{id}', $quizBankCtl->edit(...), [$tutor]);
        $r->post('/studio/quiz/{id}', $quizBankCtl->save(...), [$csrf, $tutor]);
        $r->post('/studio/quiz/{id}/delete', $quizBankCtl->delete(...), [$csrf, $tutor]);
        $r->get('/studio/admissions', $admissions->index(...), [$tutor]);
        $r->get('/studio/admissions/intake', $admissions->intakeForm(...), [$tutor]);
        $r->post('/studio/admissions/intake', $admissions->intakeSave(...), [$csrf, $tutor]);
        $r->get('/studio/admissions/{id}/drawings/{drawing}', $admissions->quizDrawing(...), [$tutor]);
        $r->get('/studio/admissions/{id}', $admissions->show(...), [$tutor]);
        $r->post('/studio/admissions/{id}/decision', $admissions->decide(...), [$csrf, $tutor]);
        $r->post('/studio/admissions/{id}/code', $admissions->newCode(...), [$csrf, $tutor]);
        $r->post('/studio/admissions/{id}/code/hide', $admissions->forgetCode(...), [$csrf, $tutor]);
        $r->post('/studio/admissions/{id}/code/email', $admissions->emailCode(...), [$csrf, $tutor]);
        $r->get('/studio/admissions/{id}/report', $admissions->report(...), [$tutor]);

        // Tutor: resumable lesson upload API (JSON; CSRF token in X-CSRF-Token header)
        $r->post('/studio/uploads', $uploads->start(...), [...$recorder, $csrf, $onboarded, $guard()]);
        $r->post('/studio/uploads/{id}/chunk', $uploads->chunk(...), [...$recorder, $csrf, $onboarded, $guard('upload')]);
        $r->post('/studio/uploads/{id}/finish', $uploads->finish(...), [...$recorder, $csrf, $onboarded, $guard('upload')]);

        // One-time setup
        $r->get('/install', $installCtl->show(...));
        $r->post('/install', $installCtl->run(...), [$csrf]);

        if ($this->features->on('api_v1') && self::isApi($request)) {
            $this->apiRoutes($r, $db, [
                'learn' => static fn (): array => [$topicService, $requestService, $accessService, $lessonService, $watchService, $noteService, $examService, $recheckService],
                'people' => fn (): array => [$libraryService, new GuardianService(new GuardianRepository($db), new OverviewRepository($db), $this->notifications($db),
                    $this->config->string('app.url'), $settingsService->tutorWhatsapp(...), $this->engagement($db)['templates']), $partnerService, $schoolService, $classService,
                    new HeadTeacherService($db, $users, new HeadTeacherRepository($db), new SchoolRepository($db), new StudentRepository($db), $schoolProgress,
                        $schoolService, $auditLog, new RateLimiter(new RateLimitRepository($db)), $classTicks !== null), $bridge, $topicService],
                'staff' => fn (): array => [$this->tutorActions($db), $requestService, $overviewService, new ModerationService(new ModerationRepository($db), $audit)],
            ], $auth);
        }

        return $r;
    }

    private ?NotificationService $notifications = null;

    private function team(Database $db, UserRepository $users, AuditLogRepository $audit): TeamService
    {
        return new TeamService($db, $users, new TeamRepository($db), new StudentRepository($db), $audit);
    }

    private function notifications(Database $db): NotificationService
    {
        return $this->notifications ??= new NotificationService(new NotificationRepository($db), new UserRepository($db), $this->mail($db),
            $this->features->on('tutor_action_email') ? $this->actionEmail() : '', $this->features->on('tutor_action_email') ? TutorActionNotifier::COVERS : []);
    }

    private ?PushService $push = null;

    /** Messages to phones while the site is closed (flag realtime_push, keys in secrets.php). */
    private function push(Database $db): PushService
    {
        $mail = $this->config->string('mail.from_email') ?: $this->config->string('mail.username');

        return $this->push ??= new PushService(new PushRepository($db), $this->features->on('realtime_push') && $this->features->on('offline_app'),
            $this->config->string('push.public_key'), $this->config->string('push.private_key'), $mail !== '' ? 'mailto:' . $mail : $this->config->string('app.url'));
    }

    private ?TutorActionNotifier $tutorActions = null;

    private function tutorActions(Database $db): TutorActionNotifier
    {
        return $this->tutorActions ??= new TutorActionNotifier(new TutorActionRepository($db), new SettingsRepository($db), $this->mail($db), new RateLimiter(new RateLimitRepository($db)),
            new AuditLogRepository($db), Signer::fromConfig($this->config), $this->actionEmail(), $this->config->string('app.url'), $this->features->on('tutor_action_email'));
    }

    /** Where emails about waiting work go: tutor_action_email in secrets.php, else the SMART Circle mailbox. */
    private function actionEmail(): string
    {
        $v = trim($this->config->string('tutor_action_email'));

        return filter_var($v, FILTER_VALIDATE_EMAIL) !== false ? $v : $this->contactEmail();
    }

    /** New code waits for "Update database": tell the tutor once (the queue's own table may be part of that update). @param list<string> $pending */
    private function tellOfUpdate(Database $db, array $pending): void
    {
        try {
            if ((new MailRepository($db))->claimJob('actions')) {
                $this->tutorActions($db)->run($pending);
            }
            $this->mail($db)->runIfDue();
        } catch (PDOException) {
            // an older database without these tables: the update page itself tells the tutor
        }
    }

    private ?MailService $mailService = null;

    private function mail(Database $db): MailService
    {
        $password = $this->config->string('mail.password');
        $transport = $password === '' ? null : new SmtpTransport(
            $this->config->string('mail.host', 'smtp.zoho.com'),
            $this->config->int('mail.port', 465),
            $this->config->string('mail.encryption', 'ssl'),
            $this->config->string('mail.username'),
            $password,
            $this->contactEmail(),
            $this->config->string('mail.from_name', 'SMART Circle'),
        );

        return $this->mailService ??= new MailService(new MailRepository($db), $transport, $this->config->string('app.url'), $this->config->int('mail.batch_size', 10));
    }

    /** @var array{seats: SeatCheckService, templates: TemplateService, jobs: JobRunner}|null */
    private ?array $engagement = null;

    /** @return array{seats: SeatCheckService, templates: TemplateService, jobs: JobRunner} */
    private function engagement(Database $db): array
    {
        if ($this->engagement === null) {
            $repo = new EngagementRepository($db);
            $templates = new TemplateService(new TemplateRepository($db));
            $seats = new SeatCheckService($repo, $this->notifications($db), $templates, new AuditLogRepository($db));
            $access = new AccessService(new AccessRepository($db), new TopicRepository($db), new CoverageRepository($db), $this->notifications($db), new RevisionMode(new CalendarRepository($db)), $this->features->on('partner_topic_ticks'));
            $digest = new DigestService($repo, new StudentRepository($db), $access, $this->notifications($db), $seats);
            $this->engagement = ['seats' => $seats, 'templates' => $templates, 'jobs' => new JobRunner(new MailRepository($db), $seats, $digest, $this->mail($db),
                $this->features->on('tutor_action_email') || $this->features->on('action_queue_admin') ? $this->tutorActions($db) : null,
                $this->push($db), $this->features->on('analytics_pipeline') ? new VisitRepository($db) : null)];
        }

        return $this->engagement;
    }

    /** /api/v1: whether a token came with the request, and the device it belongs to. */
    private bool $apiToken = false;
    private ?int $apiDevice = null;

    /** Work that runs after the page has been sent (no cron on InfinityFree): seat checks, the digest, queued emails. */
    private ?\Closure $afterResponse = null;
    /** Set when the site is installed and up to date: page visits are counted. */
    private ?Database $visitDb = null;

    /** From bin/jobs.php: the waiting work, started by the server's own timer (flag background_jobs). */
    public function runJobs(): bool
    {
        if (!$this->features->on('background_jobs')) {
            fwrite(STDERR, "background_jobs is off: visits to the site do this work.\n");

            return false;
        }
        $db = new Database($this->config->string('db.host'), $this->config->int('db.port', 3306), $this->config->string('db.name'), $this->config->string('db.user'), $this->config->string('db.password'));
        try {
            if ((new Migrator($db, $this->root . '/database/migrations'))->pending() !== []) {
                fwrite(STDERR, "The site waits for \"Update database\".\n");

                return false;
            }
            $this->engagement($db)['jobs']->runFromTimer();
        } catch (Throwable $e) {
            $this->logger->exception($e);

            return false;
        }

        return true;
    }

    public function afterResponse(): void
    {
        if ($this->afterResponse === null) {
            return;
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            @ob_flush();
            flush();
        }
        try {
            ($this->afterResponse)();
        } catch (Throwable $e) {
            $this->logger->exception($e);
        }
    }

    private ?AccountSetupService $accountSetup = null;

    private function accountSetup(Database $db, UserRepository $users, AuditLogRepository $audit): AccountSetupService
    {
        return $this->accountSetup ??= new AccountSetupService(
            $users,
            new StudentRepository($db),
            $audit,
            new PledgeRepository($db),
            new DocumentService(new DocumentRepository($db)),
        );
    }

    private function isInstalled(InstallService $installer): bool
    {
        $lock = $this->storage('installed.lock');
        if (is_file($lock)) {
            return true;
        }
        if ($installer->isInstalled()) {
            @file_put_contents($lock, date('c') . "\n");
            return true;
        }

        return false;
    }

    /**
     * Before installation the sessions table does not exist yet, so the installer
     * uses a private file session in storage/ (never web-reachable).
     */
    private function startSession(Request $request, ?DatabaseSessionHandler $handler): void
    {
        $handler ??= (function (): \SessionHandler {
            $dir = $this->storage('sessions');
            if (!is_dir($dir)) {
                @mkdir($dir, 0700, true);
            }
            session_save_path($dir);

            return new \SessionHandler();
        })();

        $this->session->start(
            $handler,
            $this->config->string('session.name', 'smartcircle'),
            $request->isHttps(),
            $this->config->int('session.idle_timeout', 28800),
        );
    }

    /** The address the site sends from and that people write to: from_email, else the Zoho login, else the old address. */
    private function contactEmail(): string
    {
        foreach (['mail.from_email', 'mail.username'] as $key) {
            $v = trim($this->config->string($key));
            if ($v !== '' && filter_var($v, FILTER_VALIDATE_EMAIL) !== false) {
                return $v;
            }
        }

        return 'smartcircle@zohomail.com';
    }

    private function shareViewHelpers(): void
    {
        $this->view->share('appName', $this->config->string('app.name', 'SMART Circle'));
        $this->view->share('tagline', $this->config->string('app.tagline'));
        $this->view->share('ctx', $this->context);
        $this->view->share('csrf', $this->csrf);
        $this->view->share('contactEmail', $this->contactEmail());
        $this->view->share('tourOn', $this->features->on('tour_page'));
        $this->view->share('joinOn', $this->features->on('join_page'));
        $drawn = $this->features->on('character_system') && $this->features->on('character_empty_states');
        $this->view->share('figure', static fn (string $who, string $pose = 'rest', string $mood = 'smile'): string => $drawn ? Figures::picture($who, $pose, $mood) : '');
        $this->view->share('siteUrl', rtrim($this->config->string('app.url'), '/'));
        $this->view->share('shareLink', fn (string $path, string $title = ''): string
            => ShareLinks::url($this->config->string('app.share_url'), $this->config->string('app.url'), $path, $title));
        $this->view->share('flashes', fn (): array => session_status() === PHP_SESSION_ACTIVE ? $this->session->takeFlashes() : []);
        $this->view->share('asset', function (string $path): string {
            $file = $this->root . '/public/assets/' . ltrim($path, '/');
            $version = is_file($file) ? (string) filemtime($file) : '1';

            return '/assets/' . ltrim($path, '/') . '?v=' . $version;
        });
    }

    private function errorPage(int $status, string $message, string $detail = ''): Response
    {
        try {
            $html = $this->view->render('errors/error', [
                'title' => $status === 404 ? 'Page not found' : 'Something went wrong',
                'status' => $status,
                'message' => $message,
                'detail' => $detail,
            ]);
        } catch (Throwable) {
            $html = '<!doctype html><title>Error</title><p>' . e($message) . '</p>';
        }

        return Response::html($html, $status);
    }

    private static function isApi(Request $request): bool
    {
        return str_starts_with($request->path, '/api/');
    }

    private ?TokenService $tokens = null;

    private function tokens(Database $db): TokenService
    {
        return $this->tokens ??= new TokenService(new ApiRepository($db), new AuditLogRepository($db), $this->signer->derive('api'));
    }

    /** The member behind an app's token. Null also before "Update database", when the table is not there yet. */
    private function tokenOwner(Database $db, Request $request): ?int
    {
        if (!$this->features->on('api_v1')) {
            return null;
        }
        try {
            $who = $this->tokens($db)->who($request->bearer());
        } catch (PDOException) {
            return null;
        }
        $this->apiDevice = $who['device'] ?? null;

        return $who['user'] ?? null;
    }

    /**
     * Registers /api/v1 from the list in ApiRoutes.
     * @param array{learn: \Closure(): array<int, mixed>, people: \Closure(): array<int, mixed>, staff: \Closure(): array<int, mixed>} $services
     */
    private function apiRoutes(Router $r, Database $db, array $services, AuthService $auth): void
    {
        $repo = new ApiRepository($db);
        $gate = new ApiGate($this->context, $this->csrf, new RateLimiter(new RateLimitRepository($db)), new WriteLog($repo, new AuditLogRepository($db)), $this->apiToken,
            $this->config->int('guard.per_ip', 1));
        $make = function (string $group) use ($db, $repo, $services, $auth): object {
            if ($group === 'staff') {
                return new StaffApi(...[...$services['staff'](), $this->context]);
            }
            if ($group === 'people') {
                return new PeopleApi(...[...$services['people'](), $this->context, $this->features->on(...)]);
            }
            [$topics, $requests, $access, $lessons, $watch, $notes, $exams, $rechecks] = $services['learn']();
            $feed = new MemberFeed($topics, $access, $requests, $lessons, $notes, $exams, $this->notifications($db));

            return $group === 'learn' ? new LearnApi($feed, $topics, $requests, $access, $lessons, $watch, $notes, $exams, $rechecks, $this->context)
                : new AccountApi($auth, $this->tokens($db), new SyncService($repo), $feed, $this->notifications($db), $this->context, $this->csrf, $this->apiDevice,
                    $this->config->int('session.idle_timeout', 28800), static fn (): bool => session_write_close());
        };
        foreach (ApiRoutes::ALL as $route) {
            if (isset($route['flag']) && !$this->features->on($route['flag'])) {
                continue;
            }
            [$group, $action] = explode('.', $route[2]);
            $r->add($route[0], ApiRoutes::BASE . $route[1], static fn (Request $q): Response => $gate->run($route, $q, static fn (Request $q): Response|array => $make($group)->$action($q)));
        }
    }

    /**
     * While database updates are pending, pages may need tables that do not exist yet. Only signing
     * in and out and the update itself run normally; the admin sees the update button, everyone
     * else a short "being updated" notice (503, so search engines come back later).
     * @param list<string> $pending
     */
    private function updateGate(Request $request, array $pending): ?Response
    {
        $allowed = in_array($request->path, ['/login', '/logout'], true)
            || ($request->path === '/dashboard/database-update' && $request->isPost());
        if ($allowed) {
            return null;
        }
        if (self::isApi($request)) {
            return ApiException::forStatus(503, 'The site is being updated. Please try again in a few minutes.')->withHeader('Retry-After', '600');
        }
        if ($this->context->isAdmin()) {
            return Response::html($this->view->render('errors/update_needed', [
                'title' => 'Update the database',
                'pending' => $pending,
            ], 'layouts/minimal'), 503);
        }

        return Response::html($this->view->render('errors/updating', [
            'title' => 'Being updated',
            'guest' => $this->context->isGuest(),
        ], 'layouts/minimal'), 503)->withHeader('Retry-After', '600');
    }

    private function setupNeededPage(string $message): Response
    {
        return Response::html($this->view->render('errors/setup', [
            'title' => 'Setup needed',
            'message' => $message,
        ], 'layouts/minimal'), 503);
    }

    /** Seconds a device may keep this page to read without internet; 0 for never. */
    private function offlineSeconds(Request $request): int
    {
        if ($request->method !== 'GET' || !$this->features->on('offline_app') || $this->context->practiceAdmin() !== null || $this->context->visitorPreview() !== null) {
            return 0;
        }

        return OfflineRules::keepFor($request->path, (string) ($this->context->role() ?? ''), $this->config->int('session.idle_timeout', 28800));
    }

    /**
     * What the offline helper (/sw.js) and the browser need to know about a page: the version of the site's files, whether a copy may
     * be kept, and, for visitors who are not signed in, a fingerprint, so that an unchanged page is not sent again.
     */
    private function forDevices(Request $request, Response $response): Response
    {
        if ($request->method !== 'GET' || !str_starts_with((string) $response->header('Content-Type'), 'text/html')) {
            return $response;
        }
        $response = $response->withHeader('X-Build', $this->features->on('offline_app') ? AssetBuild::id($this->root . '/public/assets', $this->storage('cache/build.txt')) : 'off');
        if ($response->status !== 200) {
            return $response;
        }
        $seconds = $this->offlineSeconds($request);
        if ($seconds > 0) {
            $response = $response->withHeader('X-Offline-Copy', (string) $seconds);
        }
        $shared = $this->forEveryone($request, $response);
        if (($shared || $seconds > 0) && $this->context->isGuest() && $response->header('Cache-Control') === null && $response->body !== '') {
            $tag = substr(hash('sha256', $response->body), 0, 24);
            // Shared: nobody's session goes with it (Response::send). Browsers ask again; the network in front of the site answers for 5 minutes.
            $response = $response->withHeader('Cache-Control', $shared ? 'public, max-age=0, s-maxage=300, stale-while-revalidate=60' : 'private, no-cache')->withHeader('ETag', 'W/"' . $tag . '"');
            if (str_contains($request->header('If-None-Match'), $tag)) {
                return $response->notModified();
            }
        }

        return $response;
    }

    /** May a shared cache give this page to other visitors (flag edge_cache)? Only public pages without a form, asked for by a browser without our cookies. */
    private function forEveryone(Request $request, Response $response): bool
    {
        return $this->features->on('edge_cache') && $request->method === 'GET' && $response->status === 200 && $response->body !== ''
            && $this->context->isGuest() && $this->context->visitorPreview() === null
            && $request->cookie($this->config->string('session.name', 'smartcircle')) === '' && $request->cookie('sc_v') === ''
            && str_starts_with((string) $response->header('Content-Type'), 'text/html') && OfflineRules::keepFor($request->path, '', 0) > 0
            && !str_contains($response->body, 'name="_token"') && !str_contains($response->body, 'name="csrf-token"');
    }

    private function withSecurityHeaders(Response $response, bool $https = false): Response
    {
        // Cloudflare's check may load only on the pages that show it, and only while it is switched on.
        // Only the drawing page may be shown inside another page, and only inside ours.
        $framed = $response->header('X-Frame-Options') === 'SAMEORIGIN';
        $challenge = $this->formGuard?->challengeShown() === true ? ' https://challenges.cloudflare.com' : '';
        if ($https) {
            // Browsers then always use https for this site (no downgrade on public Wi-Fi).
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($response->header('Cache-Control') === null && str_starts_with((string) $response->header('Content-Type'), 'text/html')) {
            // Pages can hold a student's private work: never keep them in shared or back-button caches.
            $response = $response->withHeader('Cache-Control', 'private, no-store');
        }

        return $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->withHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->withHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->withHeader('X-Frame-Options', $framed ? 'SAMEORIGIN' : 'DENY')
            ->withHeader('Referrer-Policy', 'same-origin')
            ->withHeader('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=()')
            ->withHeader(
                'Content-Security-Policy',
                "default-src 'self'; img-src 'self' data: blob:; media-src 'self' blob:; "
                . "style-src 'self'; script-src 'self'$challenge; frame-src 'self'$challenge; font-src 'self'; connect-src 'self'; "
                . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors " . ($framed ? "'self'" : "'none'")
            );
    }

    private function storage(string $path): string
    {
        return rtrim($this->config->string('paths.storage', $this->root . '/storage'), '/') . '/' . $path;
    }
}
