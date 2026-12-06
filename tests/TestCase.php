<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Application;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Integration\Stub\StubBookingGateway;
use App\Integration\Stub\StubStore;
use App\Integration\Stub\StubVenueGateway;
use App\Repositories\AdminLogRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Security\ArraySession;
use App\Security\Csrf;
use App\Security\RateLimiter;
use PDO;
use RuntimeException;

abstract class TestCase
{
    protected string $basePath;
    protected string $tempDir;
    protected PDO $pdo;
    protected ArraySession $session;
    protected RateLimiter $rateLimiter;
    protected StubStore $stubStore;
    protected UserRepository $users;
    protected ReviewRepository $reviews;
    protected NotificationRepository $notifications;
    protected AdminLogRepository $logs;
    protected StubVenueGateway $venueGateway;
    protected StubBookingGateway $bookingGateway;

    public function setUp(): void
    {
        $this->basePath = dirname(__DIR__);
        $this->tempDir = sys_get_temp_dir() . '/toizal_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0775, true);

        $dbPath = $this->tempDir . '/test.sqlite';
        $this->pdo = Database::connect([
            'driver' => 'sqlite',
            'sqlite_path' => $dbPath,
        ], $this->basePath);
        Database::migrate($this->pdo, 'sqlite', $this->basePath . '/database/migrations');

        $this->session = new ArraySession();
        $this->rateLimiter = new RateLimiter();
        $this->stubStore = new StubStore(
            $this->tempDir . '/stub_data.json',
            $this->basePath . '/database/stub_fixtures.php'
        );

        $this->users = new UserRepository($this->pdo);
        $this->reviews = new ReviewRepository($this->pdo);
        $this->notifications = new NotificationRepository($this->pdo);
        $this->logs = new AdminLogRepository($this->pdo);
        $this->venueGateway = new StubVenueGateway($this->stubStore);
        $this->bookingGateway = new StubBookingGateway($this->stubStore);
    }

    public function tearDown(): void
    {
        unset($this->pdo);
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*') ?: [];
            foreach ($files as $file) {
                @unlink($file);
            }
            @rmdir($this->tempDir);
        }
    }

    protected function createApp(): Application
    {
        return new Application(
            $this->basePath,
            [
                'integration' => [
                    'mode' => 'stub',
                    'stub_path' => $this->tempDir . '/stub_data.json',
                ],
            ],
            $this->session,
            $this->pdo,
            $this->rateLimiter
        );
    }

    protected function csrfToken(): string
    {
        return (new Csrf($this->session))->token();
    }

    protected function httpGet(Application $app, string $path, array $query = []): Response
    {
        return $app->handle(new Request('GET', $path, $query, [], ['REMOTE_ADDR' => '127.0.0.1']));
    }

    protected function httpPost(Application $app, string $path, array $post = [], bool $withCsrf = true, array $headers = []): Response
    {
        if ($withCsrf && !isset($post['_csrf']) && !isset($headers['x-csrf-token'])) {
            $post['_csrf'] = $this->csrfToken();
        }
        return $app->handle(new Request('POST', $path, [], $post, ['REMOTE_ADDR' => '127.0.0.1'], $headers));
    }

    /**
     * @return array<string, int>
     */
    protected function seedBasicUsers(): array
    {
        $ids = [
            'admin' => $this->users->create([
                'full_name' => 'Админ',
                'email' => 'admin@toizal.kg',
                'password_hash' => password_hash('Admin1234!', PASSWORD_DEFAULT),
                'role' => 'admin',
                'status' => 'active',
            ]),
            'client1' => $this->users->create([
                'full_name' => 'Айгерим Асанова',
                'email' => 'client1@toizal.kg',
                'password_hash' => password_hash('Client1234!', PASSWORD_DEFAULT),
                'role' => 'client',
                'status' => 'active',
            ]),
            'client2' => $this->users->create([
                'full_name' => 'Нурбек Токтогулов',
                'email' => 'client2@toizal.kg',
                'password_hash' => password_hash('Client1234!', PASSWORD_DEFAULT),
                'role' => 'client',
                'status' => 'active',
            ]),
            'owner1' => $this->users->create([
                'full_name' => 'Тимур Бектуров',
                'email' => 'owner1@toizal.kg',
                'password_hash' => password_hash('Owner1234!', PASSWORD_DEFAULT),
                'role' => 'restaurant_owner',
                'status' => 'active',
            ]),
            'owner2' => $this->users->create([
                'full_name' => 'Жылдыз Осмонова',
                'email' => 'owner2@toizal.kg',
                'password_hash' => password_hash('Owner1234!', PASSWORD_DEFAULT),
                'role' => 'restaurant_owner',
                'status' => 'active',
            ]),
            'blocked' => $this->users->create([
                'full_name' => 'Марат Тестов',
                'email' => 'blocked@toizal.kg',
                'password_hash' => password_hash('Blocked1234!', PASSWORD_DEFAULT),
                'role' => 'client',
                'status' => 'blocked',
                'blocked_reason' => 'Нарушение правил.',
            ]),
        ];

        $this->stubStore->reset($ids);
        return $ids;
    }

    protected function assertTrue(bool $condition, string $message = 'Expected true'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    protected function assertFalse(bool $condition, string $message = 'Expected false'): void
    {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    protected function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected != $actual) {
            throw new RuntimeException(
                ($message !== '' ? $message . ': ' : '')
                . 'Expected ' . var_export($expected, true)
                . ', got ' . var_export($actual, true)
            );
        }
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                ($message !== '' ? $message . ': ' : '')
                . 'Expected ' . var_export($expected, true)
                . ', got ' . var_export($actual, true)
            );
        }
    }

    protected function assertContainsString(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException(
                ($message !== '' ? $message . ': ' : '')
                . "String does not contain '{$needle}'"
            );
        }
    }

    protected function assertNotContainsString(string $needle, string $haystack, string $message = ''): void
    {
        if (str_contains($haystack, $needle)) {
            throw new RuntimeException(
                ($message !== '' ? $message . ': ' : '')
                . "String unexpectedly contains '{$needle}'"
            );
        }
    }

    protected function assertThrows(string $exceptionClass, callable $fn, string $message = ''): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            if ($e instanceof $exceptionClass) {
                return;
            }
            throw new RuntimeException(
                ($message !== '' ? $message . ': ' : '')
                . "Expected {$exceptionClass}, got " . get_class($e) . ": {$e->getMessage()}"
            );
        }

        throw new RuntimeException(($message !== '' ? $message . ': ' : '') . "Expected {$exceptionClass} to be thrown");
    }
}
