<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Application;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Integration\Pdo\PdoBookingGateway;
use App\Integration\Pdo\PdoVenueGateway;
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
    protected UserRepository $users;
    protected ReviewRepository $reviews;
    protected NotificationRepository $notifications;
    protected AdminLogRepository $logs;
    protected PdoVenueGateway $venueGateway;
    protected PdoBookingGateway $bookingGateway;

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

        $this->users = new UserRepository($this->pdo);
        $this->reviews = new ReviewRepository($this->pdo);
        $this->notifications = new NotificationRepository($this->pdo);
        $this->logs = new AdminLogRepository($this->pdo);
        $this->venueGateway = new PdoVenueGateway($this->pdo);
        $this->bookingGateway = new PdoBookingGateway($this->pdo);
    }

        public function tearDown(): void
    {
        unset(
            $this->users,
            $this->reviews,
            $this->notifications,
            $this->logs,
            $this->venueGateway,
            $this->bookingGateway,
            $this->pdo
        );
        gc_collect_cycles();

        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*') ?: [];
            foreach ($files as $file) {
                try {
                    unlink($file);
                } catch (\Throwable) {
                }
            }
            try {
                rmdir($this->tempDir);
            } catch (\Throwable) {
            }
        }
    }

    protected function createApp(): Application
    {
        return new Application(
            $this->basePath,
            [
                'integration' => [
                    'mode' => 'database',
                ],
                'app' => [
                    'key' => 'test-secret-key-0123456789abcdef',
                    'url' => 'http://toizal.test',
                ],
                'mail' => [
                    'driver' => 'null',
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

        $this->pdo->exec("INSERT INTO venue_categories (id, slug, name_ru, name_kg) VALUES (1, 'wedding-hall', 'Свадебный зал', 'Тойкана')");

        $fixturesBuilder = require $this->basePath . '/database/stub_fixtures.php';
        $fixtures = $fixturesBuilder($ids);

        $venueStmt = $this->pdo->prepare(
            'INSERT INTO venues (id, category_id, owner_id, name_ru, name_kg, description_ru, description_kg, city, district, address, capacity_min, capacity_max, price_per_person, status, rejection_reason, moderated_by, moderated_at, created_at, updated_at)
             VALUES (:id, 1, :owner_id, :name_ru, :name_kg, :description_ru, :description_kg, :city, :district, :address, :capacity_min, :capacity_max, :price_per_person, :status, :rejection_reason, :moderated_by, :moderated_at, :created_at, :updated_at)'
        );
        $ownerStmt = $this->pdo->prepare('INSERT INTO venue_owners (venue_id, user_id, is_primary) VALUES (:venue_id, :user_id, 1)');
        foreach ($fixtures['venues'] as $v) {
            $venueStmt->execute([
                ':id' => (int) $v['id'],
                ':owner_id' => $v['owner_id'],
                ':name_ru' => $v['name_ru'],
                ':name_kg' => $v['name_kg'],
                ':description_ru' => $v['description_ru'],
                ':description_kg' => $v['description_kg'],
                ':city' => $v['city'],
                ':district' => $v['district'],
                ':address' => $v['address'],
                ':capacity_min' => $v['capacity_min'],
                ':capacity_max' => $v['capacity_max'],
                ':price_per_person' => $v['price_per_person'],
                ':status' => $v['status'],
                ':rejection_reason' => $v['rejection_reason'],
                ':moderated_by' => $v['moderated_by'],
                ':moderated_at' => $v['moderated_at'],
                ':created_at' => $v['created_at'],
                ':updated_at' => $v['updated_at'],
            ]);
            if (!empty($v['owner_id'])) {
                $ownerStmt->execute([':venue_id' => (int) $v['id'], ':user_id' => (int) $v['owner_id']]);
            }
        }

        $bookingStmt = $this->pdo->prepare(
            'INSERT INTO bookings (id, user_id, venue_id, venue_name_ru, venue_name_kg, hall_name, event_date, guests_count, total_price, status, notes, cancellation_reason, cancelled_at, created_at, updated_at)
             VALUES (:id, :user_id, :venue_id, :venue_name_ru, :venue_name_kg, :hall_name, :event_date, :guests_count, :total_price, :status, :notes, :cancellation_reason, :cancelled_at, :created_at, :updated_at)'
        );
        foreach ($fixtures['bookings'] as $b) {
            $bookingStmt->execute([
                ':id' => (int) $b['id'],
                ':user_id' => (int) $b['user_id'],
                ':venue_id' => (int) $b['venue_id'],
                ':venue_name_ru' => $b['venue_name_ru'],
                ':venue_name_kg' => $b['venue_name_kg'],
                ':hall_name' => $b['hall_name'],
                ':event_date' => $b['event_date'],
                ':guests_count' => (int) $b['guests_count'],
                ':total_price' => $b['total_price'],
                ':status' => $b['status'],
                ':notes' => $b['notes'],
                ':cancellation_reason' => $b['cancellation_reason'],
                ':cancelled_at' => $b['cancelled_at'],
                ':created_at' => $b['created_at'],
                ':updated_at' => $b['updated_at'],
            ]);
        }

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
