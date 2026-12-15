<?php

declare(strict_types=1);

namespace App\Core;
use App\Controllers\OwnerController;
use App\Repositories\OwnerRepository;
use App\Services\OwnerBookingService;
use App\Services\OwnerVenueService;
use App\Services\VenuePhotoService;
use App\Contracts\BookingGatewayInterface;
use App\Contracts\VenueGatewayInterface;
use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Controllers\CabinetController;
use App\Controllers\CatalogController;
use App\Controllers\NotificationController;
use App\Controllers\ReviewController;
use App\Controllers\TeamController;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Integration\ModuleBridge;
use App\Integration\Pdo\PdoBookingGateway;
use App\Integration\Pdo\PdoVenueGateway;
use App\Integration\Stub\StubBookingGateway;
use App\Integration\Stub\StubStore;
use App\Integration\Stub\StubVenueGateway;
use App\Mail\ArrayMailer;
use App\Mail\LogMailer;
use App\Mail\MailerInterface;
use App\Mail\NativeMailer;
use App\Repositories\AdminLogRepository;
use App\Repositories\BookingRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Repositories\VenueCatalogRepository;
use App\Security\Csrf;
use App\Security\NativeSession;
use App\Security\RateLimiter;
use App\Security\SessionInterface;
use App\Security\SignedToken;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\BookingCancellationService;
use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\ReviewService;
use PDO;

final class Application
{
    private const LANG_SESSION_KEY = '_app_lang';

    private Config $config;
    private PDO $pdo;
    private SessionInterface $session;
    private Csrf $csrf;
    private Flash $flash;
    private Translator $translator;
    private View $view;
    private Router $router;
    private RateLimiter $rateLimiter;
    private ModuleBridge $bridge;
    private MailerInterface $mailer;
    private string $baseUrl;

    private AuthService $authServiceRef;
    private NotificationService $notificationServiceRef;

    public function __construct(
        private readonly string $basePath,
        array $configOverrides = [],
        ?SessionInterface $session = null,
        ?PDO $pdo = null,
        ?RateLimiter $rateLimiter = null,
    ) {
        $this->config = new Config($basePath, $configOverrides);
        date_default_timezone_set((string) $this->config->get('app.timezone', 'Asia/Bishkek'));

        $this->baseUrl = $this->detectBaseUrl((string) $this->config->get('app.base_url', ''));
        $this->pdo = $pdo ?? Database::connect((array) $this->config->get('database', []), $basePath);
        $this->session = $session ?? new NativeSession();
        $this->csrf = new Csrf($this->session);
        $this->flash = new Flash($this->session);
        $this->translator = new Translator(
            $basePath . DIRECTORY_SEPARATOR . 'lang',
            (string) $this->config->get('app.default_lang', 'ru')
        );
        $this->view = new View(
            $basePath . DIRECTORY_SEPARATOR . 'views',
            $this->csrf,
            $this->flash,
            $this->translator,
            $this->baseUrl
        );
        $this->router = new Router();
        $this->rateLimiter = $rateLimiter ?? new RateLimiter($basePath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'rate_limits');

        $userRepo = new UserRepository($this->pdo);
        $reviewRepo = new ReviewRepository($this->pdo);
        $notificationRepo = new NotificationRepository($this->pdo);
        $adminLogRepo = new AdminLogRepository($this->pdo);

        $integrationMode = (string) $this->config->get('integration.mode', 'stub');
        if ($integrationMode === 'database') {
            $venueGateway = new PdoVenueGateway(
                $this->pdo,
                (array) $this->config->get('integration.tables.venues', [])
            );
            $bookingGateway = new PdoBookingGateway(
                $this->pdo,
                (array) $this->config->get('integration.tables.bookings', [])
            );
        } else {
            $stubRel = (string) $this->config->get('integration.stub_path', 'storage/stub_data.json');
            $stubPath = str_starts_with($stubRel, '/')
                ? $stubRel
                : $basePath . DIRECTORY_SEPARATOR . ltrim($stubRel, '/\\');
            $fixturesPath = $basePath . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'stub_fixtures.php';
            $stubStore = new StubStore($stubPath, $fixturesPath);
            $venueGateway = new StubVenueGateway($stubStore);
            $bookingGateway = new StubBookingGateway($stubStore);
        }

        $this->mailer = $this->createMailer();
        $appUrl = rtrim((string) $this->config->get('app.url', ''), '/');
        $notificationService = new NotificationService(
            $notificationRepo,
            $userRepo,
            $this->translator,
            (bool) $this->config->get('mail.notifications', true) ? $this->mailer : null,
            $appUrl
        );
        $authService = new AuthService(
            $userRepo,
            $this->session,
            $this->rateLimiter,
            $notificationService,
            $this->translator,
            $this->mailer,
            new SignedToken($this->resolveAppKey()),
            $appUrl
        );
        $cancellationService = new BookingCancellationService(
            $bookingGateway,
            $venueGateway,
            $notificationService,
            $this->rateLimiter,
            (int) $this->config->get('app.cancellation_min_hours', 72),
            $this->translator
        );
        $reviewService = new ReviewService(
            $reviewRepo,
            $bookingGateway,
            $venueGateway,
            $notificationService,
            $userRepo,
            $this->rateLimiter,
            $this->translator
        );
        $this->bridge = new ModuleBridge($authService, $notificationService, $reviewService, $this->translator);

        $adminService = new AdminService(
            $userRepo,
            $reviewRepo,
            $notificationRepo,
            $adminLogRepo,
            $venueGateway,
            $bookingGateway,
            $notificationService,
            $this->bridge,
            $integrationMode,
            $this->translator
        );

        $this->view->share('appName', (string) $this->config->get('app.name', 'ТойЗал'));
        $this->view->share('integrationMode', $integrationMode);
        $this->view->share('minCancelHours', (int) $this->config->get('app.cancellation_min_hours', 72));
        $this->view->share('basePath', $basePath);

        $this->registerRoutes(
            $authService,
            $notificationService,
            $cancellationService,
            $reviewService,
            $adminService,
            $userRepo,
            $reviewRepo,
            $adminLogRepo,
            $venueGateway,
            $bookingGateway,
            $integrationMode
        );
    }

    public function handle(Request $request): Response
    {
        $isApi = str_starts_with($request->path(), '/api/');

        try {
            $this->session->start();
            $this->resolveLanguage($request);

            if (!in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
                $submittedToken = $request->post('_csrf') ?? $request->header('X-CSRF-Token');
                if (!$this->csrf->verify(is_string($submittedToken) ? $submittedToken : null)) {
                    throw new ForbiddenException($this->translator->t('error.csrf'));
                }
            }

            $match = $this->router->match($request->method(), $request->path());
            if ($match === null) {
                throw new NotFoundException($this->translator->t('error.not_found'));
            }

            $currentUser = $this->authServiceRef->currentUser();
            $unreadCount = $currentUser !== null
                ? $this->notificationServiceRef->countUnread((int) $currentUser['id'])
                : 0;

            $this->view->share('currentUser', $currentUser);
            $this->view->share('unreadNotificationsCount', $unreadCount);
            $this->view->share('currentPath', $request->path());
            $this->view->share('currentQuery', $request->allQuery());

            foreach ($match['guards'] as $guard) {
                if ($guard === 'guest' && $currentUser !== null) {
                        $target = match ($currentUser['role'] ?? '') {
                        'admin' => '/admin/dashboard.php',
                        'restaurant_owner' => '/owner/dashboard.php',
                        default => '/client/profile.php',
                    };
                    return Response::redirect($this->url($target));
                }

                if ($guard === 'auth' && $currentUser === null) {
                    if ($isApi) {
                        return Response::json(['ok' => false, 'error' => $this->translator->t('auth.login_required')], 401);
                    }
                    $this->flash->warning($this->translator->t('auth.login_required'));
                    return Response::redirect($this->url('/auth/login.php?redirect=' . urlencode($request->path())));
                }
                if ($guard === 'owner') {
                    if ($currentUser === null) {
                        if ($isApi) {
                            return Response::json(['ok' => false, 'error' => $this->translator->t('auth.login_required')], 401);
                        }
                        $this->flash->warning($this->translator->t('auth.login_required'));
                        return Response::redirect($this->url('/auth/login.php?redirect=' . urlencode($request->path())));
                    }
                    if (($currentUser['role'] ?? '') !== 'restaurant_owner') {
                        throw new ForbiddenException($this->translator->t('error.owner_only'));
                    }
                }
                if ($guard === 'admin') {
                    if ($currentUser === null) {
                        if ($isApi) {
                            return Response::json(['ok' => false, 'error' => $this->translator->t('auth.admin_login_required')], 401);
                        }
                        $this->flash->warning($this->translator->t('auth.admin_login_required'));
                        return Response::redirect($this->url('/auth/login.php?redirect=' . urlencode($request->path())));
                    }
                    if (($currentUser['role'] ?? '') !== 'admin') {
                        throw new ForbiddenException($this->translator->t('error.admin_only'));
                    }
                }
            }

            $response = ($match['handler'])($request, $match['params']);
            if (!$response instanceof Response) {
                return Response::html((string) $response);
            }

            return $response;
        } catch (HttpException $e) {
            if ($isApi) {
                return Response::json(['ok' => false, 'error' => $e->getMessage()], $e->getStatusCode());
            }
            return $this->renderError($e->getStatusCode(), $e->getMessage());
        } catch (\Throwable $e) {
            $debug = (bool) $this->config->get('app.debug', false);
            $msg = $debug ? $e->getMessage() : $this->translator->t('error.server');
            if ($isApi) {
                return Response::json(['ok' => false, 'error' => $msg], 500);
            }
            return $this->renderError(500, $msg);
        }
    }

    public function bridge(): ModuleBridge
    {
        return $this->bridge;
    }

    public function mailer(): MailerInterface
    {
        return $this->mailer;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    public function translator(): Translator
    {
        return $this->translator;
    }

    public function url(string $path = '/'): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }

    private function resolveLanguage(Request $request): void
    {
        $queryLang = $request->query('lang');
        if (is_string($queryLang) && in_array(strtolower($queryLang), Translator::SUPPORTED, true)) {
            $lang = strtolower($queryLang);
            $this->session->set(self::LANG_SESSION_KEY, $lang);
            $this->translator->setLocale($lang);
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                setcookie('toizal_lang', $lang, time() + 86400 * 30, '/');
            }
            return;
        }

        $sessionLang = $this->session->get(self::LANG_SESSION_KEY);
        if (is_string($sessionLang) && in_array($sessionLang, Translator::SUPPORTED, true)) {
            $this->translator->setLocale($sessionLang);
            return;
        }

        $cookieLang = $_COOKIE['toizal_lang'] ?? null;
        if (is_string($cookieLang) && in_array($cookieLang, Translator::SUPPORTED, true)) {
            $this->translator->setLocale($cookieLang);
        }
    }

    private function createMailer(): MailerInterface
    {
        $driver = (string) $this->config->get('mail.driver', 'log');

        return match ($driver) {
            'mail' => new NativeMailer(
                (string) $this->config->get('mail.from_address', 'no-reply@toizal.kg'),
                (string) $this->config->get('mail.from_name', 'ТойЗал')
            ),
            'null', 'array' => new ArrayMailer(),
            default => new LogMailer($this->absolutePath((string) $this->config->get('mail.log_path', 'storage/mail.log'))),
        };
    }

    /**
     * Секрет для подписи ссылок в письмах: APP_KEY из .env, иначе ключ, один раз созданный в storage/app.key.
     */
    private function resolveAppKey(): string
    {
        $configured = trim((string) $this->config->get('app.key', ''));
        if ($configured !== '') {
            return $configured;
        }

        $keyFile = $this->basePath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app.key';
        if (is_file($keyFile)) {
            $stored = trim((string) file_get_contents($keyFile));
            if (strlen($stored) >= 32) {
                return $stored;
            }
        }

        $key = bin2hex(random_bytes(32));
        $dir = dirname($keyFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($keyFile, $key, LOCK_EX);
        @chmod($keyFile, 0600);

        return $key;
    }

    private function absolutePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $path) === 1) {
            return $path;
        }

        return $this->basePath . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }

    private function detectBaseUrl(string $configured): string
    {
        $clean = trim($configured);
        if ($clean !== '') {
            return '/' . trim($clean, '/');
        }

        if (PHP_SAPI === 'cli' || empty($_SERVER['SCRIPT_NAME'])) {
            return '';
        }

        $scriptName = str_replace('\\', '/', (string) $_SERVER['SCRIPT_NAME']);
        $knownDirs = ['/auth/', '/client/', '/booking/', '/owner/', '/admin/', '/api/'];
        foreach ($knownDirs as $dir) {
            $pos = strpos($scriptName, $dir);
            if ($pos !== false) {
                return substr($scriptName, 0, $pos);
            }
        }

        $dirName = rtrim(dirname($scriptName), '/');
        return $dirName === '.' ? '' : $dirName;
    }

    private function registerRoutes(
        AuthService $authService,
        NotificationService $notificationService,
        BookingCancellationService $cancellationService,
        ReviewService $reviewService,
        AdminService $adminService,
        UserRepository $userRepo,
        ReviewRepository $reviewRepo,
        AdminLogRepository $adminLogRepo,
        VenueGatewayInterface $venueGateway,
        BookingGatewayInterface $bookingGateway,
        string $integrationMode,
    ): void {
        $this->authServiceRef = $authService;
        $this->notificationServiceRef = $notificationService;

        $auth = new AuthController($this->view, $this->flash, $authService, $this->translator, $this->baseUrl);
        $cabinet = new CabinetController(
            $this->view,
            $this->flash,
            $authService,
            $bookingGateway,
            $venueGateway,
            $cancellationService,
            $reviewService,
            $notificationService,
            $this->translator,
            $this->baseUrl
        );
        $notif = new NotificationController($this->view, $this->flash, $authService, $notificationService, $this->translator, $this->baseUrl);
        $reviews = new ReviewController(
            $this->view,
            $this->flash,
            $authService,
            $reviewService,
            $reviewRepo,
            $venueGateway,
            $this->translator,
            $this->baseUrl
        );
        $admin = new AdminController(
            $this->view,
            $this->flash,
            $authService,
            $adminService,
            $userRepo,
            $reviewRepo,
            $adminLogRepo,
            $venueGateway,
            $bookingGateway,
            $integrationMode,
            $this->translator,
            $this->baseUrl
        );
        $api = new ApiController(
            $authService,
            $notificationService,
            $cancellationService,
            $reviewService,
            $this->translator
        );
        $bookingRepo = new BookingRepository($this->pdo);
        $bookingService = new BookingService($bookingRepo, $notificationService, $this->rateLimiter, $this->translator);
        $booking = new BookingController(
            $this->view,
            $this->flash,
            $authService,
            $bookingService,
            $bookingRepo,
            $this->translator,
            $this->baseUrl
        );

        // Catalog & Home (Participant 1)
        $catalogRepo = new VenueCatalogRepository($this->pdo);
        $catalog = new CatalogController($this->view, $catalogRepo, $this->translator, $this->baseUrl);
        $this->router->get('/', [$catalog, 'home']);
        $this->router->get('/index.php', [$catalog, 'home']);
        $this->router->get('/client/venues.php', [$catalog, 'index']);
        $this->router->get('/client/venue_detail.php', [$catalog, 'show']);
        $this->router->get('/api/venues.php', [$catalog, 'apiSearch']);

        // Команда проекта
        $team = new TeamController($this->view, $this->translator);
        $this->router->get('/team.php', [$team, 'index']);

                // Кабинет владельца (участник № 3)
        $ownerRepo = new OwnerRepository($this->pdo);
        $ownerVenueService = new OwnerVenueService($ownerRepo, $notificationService, $this->rateLimiter, $this->translator);
        $ownerPhotoService = new VenuePhotoService(
            $ownerRepo,
            $ownerVenueService,
            $this->translator,
            $this->basePath . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'venues',
            'assets/uploads/venues'
        );
        $ownerBookingService = new OwnerBookingService($ownerRepo, $notificationService, $this->translator);
        $owner = new OwnerController(
            $this->view,
            $this->flash,
            $authService,
            $ownerVenueService,
            $ownerPhotoService,
            $ownerBookingService,
            $ownerRepo,
            $this->translator,
            $this->baseUrl
        );
        // Public
        $this->router->get('/client/reviews.php', [$reviews, 'index']);
        $this->router->post('/client/reviews.php', [$reviews, 'handlePost'], ['auth']);

        // Auth
        $this->router->get('/auth/login.php', [$auth, 'showLogin'], ['guest']);
        $this->router->post('/auth/login.php', [$auth, 'login'], ['guest']);
        $this->router->get('/auth/register.php', [$auth, 'showRegister'], ['guest']);
        $this->router->post('/auth/register.php', [$auth, 'register'], ['guest']);
        $this->router->post('/auth/logout.php', [$auth, 'logout'], ['auth']);
        $this->router->get('/auth/forgot.php', [$auth, 'showForgot'], ['guest']);
        $this->router->post('/auth/forgot.php', [$auth, 'forgot'], ['guest']);
        $this->router->get('/auth/reset.php', [$auth, 'showReset'], ['guest']);
        $this->router->post('/auth/reset.php', [$auth, 'reset'], ['guest']);
        $this->router->get('/auth/verify.php', [$auth, 'verify']);
        $this->router->post('/auth/verify.php', [$auth, 'resendVerification'], ['auth']);

                // Owner cabinet
        $this->router->get('/owner/register.php', [$owner, 'showRegister'], ['guest']);
        $this->router->post('/owner/register.php', [$owner, 'register'], ['guest']);
        $this->router->get('/owner/dashboard.php', [$owner, 'dashboard'], ['owner']);
        $this->router->get('/owner/venues.php', [$owner, 'venues'], ['owner']);
        $this->router->get('/owner/venue_edit.php', [$owner, 'venueForm'], ['owner']);
        $this->router->post('/owner/venue_edit.php', [$owner, 'saveVenue'], ['owner']);
        $this->router->get('/owner/photos.php', [$owner, 'photos'], ['owner']);
        $this->router->post('/owner/photos.php', [$owner, 'handlePhotoPost'], ['owner']);
        $this->router->get('/owner/bookings.php', [$owner, 'bookings'], ['owner']);
        $this->router->post('/owner/bookings.php', [$owner, 'handleBookingPost'], ['owner']);
        $this->router->get('/owner/calendar.php', [$owner, 'calendar'], ['owner']);
        $this->router->post('/owner/calendar.php', [$owner, 'handleCalendarPost'], ['owner']);
        // Client Profile, Settings, Bookings & Notifications
        $this->router->get('/client/profile.php', [$cabinet, 'dashboard'], ['auth']);
        $this->router->post('/client/profile.php', [$cabinet, 'handleProfilePost'], ['auth']);
        $this->router->get('/client/settings.php', [$cabinet, 'settings'], ['auth']);
        $this->router->post('/client/settings.php', [$cabinet, 'handleProfilePost'], ['auth']);
        $this->router->get('/booking/my_bookings.php', [$cabinet, 'bookings'], ['auth']);
        $this->router->post('/booking/my_bookings.php', [$cabinet, 'handleBookingPost'], ['auth']);
        $this->router->get('/client/notifications.php', [$notif, 'index'], ['auth']);
        $this->router->post('/client/notifications.php', [$notif, 'handlePost'], ['auth']);

        // Admin Panel
        $this->router->get('/admin/dashboard.php', [$admin, 'dashboard'], ['admin']);
        $this->router->get('/admin/venues.php', [$admin, 'venues'], ['admin']);
        $this->router->post('/admin/venues.php', [$admin, 'moderateVenue'], ['admin']);
        $this->router->get('/admin/users.php', [$admin, 'users'], ['admin']);
        $this->router->post('/admin/users.php', [$admin, 'handleUserPost'], ['admin']);
        $this->router->get('/admin/reviews.php', [$admin, 'reviews'], ['admin']);
        $this->router->post('/admin/reviews.php', [$admin, 'moderateReview'], ['admin']);
        $this->router->get('/admin/logs.php', [$admin, 'logs'], ['admin']);
        $this->router->get('/admin/integration.php', [$admin, 'integration'], ['admin']);
        $this->router->post('/admin/integration.php', [$admin, 'simulateBookingStatus'], ['admin']);

        // AJAX / Fetch JSON API
        $this->router->get('/api/notifications.php', [$api, 'notifications'], ['auth']);
        $this->router->post('/api/notifications.php', [$api, 'notifications'], ['auth']);
        $this->router->post('/api/bookings.php', [$api, 'bookings'], ['auth']);
        $this->router->get('/api/reviews.php', [$api, 'reviews']);
        $this->router->get('/api/availability.php', [$booking, 'availability']);
        $this->router->get('/booking/calendar.php', [$booking, 'calendar']);
        $this->router->post('/booking/calendar.php', [$booking, 'create'], ['auth']);
        $this->router->get('/booking/deposit.php', [$booking, 'deposit'], ['auth']);
        $this->router->post('/booking/deposit.php', [$booking, 'payDeposit'], ['auth']);
    }

    private function renderError(int $status, string $message): Response
    {
        try {
            $currentUser = $this->authServiceRef->currentUser();
            $this->view->share('currentUser', $currentUser);
            $this->view->share(
                'unreadNotificationsCount',
                $currentUser !== null ? $this->notificationServiceRef->countUnread((int) $currentUser['id']) : 0
            );
            $this->view->share('currentPath', '');
            $this->view->share('currentQuery', []);

            $html = $this->view->render('errors/error', [
                'pageTitle' => $this->translator->t('error.title', ['status' => $status]),
                'status' => $status,
                'message' => $message,
            ]);
            return Response::html($html, $status);
        } catch (\Throwable) {
            return Response::html(
                '<h1>Error ' . $status . '</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>',
                $status
            );
        }
    }
}
