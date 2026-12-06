<?php

declare(strict_types=1);

use App\Autoloader;
use App\Core\Config;
use App\Core\Database;
use App\Integration\Stub\StubStore;
use App\Repositories\AdminLogRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;

$basePath = dirname(__DIR__);
require_once $basePath . '/src/Autoloader.php';
Autoloader::register($basePath);

$fresh = in_array('--fresh', $argv, true);
$config = new Config($basePath);
date_default_timezone_set((string) $config->get('app.timezone', 'Asia/Bishkek'));

$dbConfig = (array) $config->get('database', []);
$driver = (string) ($dbConfig['driver'] ?? 'sqlite');
$pdo = Database::connect($dbConfig, $basePath);
Database::migrate($pdo, $driver, $basePath . '/database/migrations');

if ($fresh) {
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    }
    $pdo->exec('DELETE FROM admin_logs');
    $pdo->exec('DELETE FROM notifications');
    $pdo->exec('DELETE FROM reviews');
    $pdo->exec('DELETE FROM users');
    if ($driver === 'sqlite') {
        $pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ('users','reviews','notifications','admin_logs')");
    } elseif ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }
}

$usersRepo = new UserRepository($pdo);
$reviewsRepo = new ReviewRepository($pdo);
$notifRepo = new NotificationRepository($pdo);
$logsRepo = new AdminLogRepository($pdo);

$demoUsers = [
    'admin' => [
        'full_name' => 'Администратор Системы',
        'email' => 'admin@toizal.kg',
        'phone' => '+996555000001',
        'password' => 'Admin1234!',
        'role' => 'admin',
        'status' => 'active',
        'blocked_reason' => null,
    ],
    'client1' => [
        'full_name' => 'Айгерим Асанова',
        'email' => 'client1@toizal.kg',
        'phone' => '+996555112233',
        'password' => 'Client1234!',
        'role' => 'client',
        'status' => 'active',
        'blocked_reason' => null,
    ],
    'client2' => [
        'full_name' => 'Нурбек Токтогулов',
        'email' => 'client2@toizal.kg',
        'phone' => '+996700223344',
        'password' => 'Client1234!',
        'role' => 'client',
        'status' => 'active',
        'blocked_reason' => null,
    ],
    'owner1' => [
        'full_name' => 'Тимур Бектуров',
        'email' => 'owner1@toizal.kg',
        'phone' => '+996772334455',
        'password' => 'Owner1234!',
        'role' => 'restaurant_owner',
        'status' => 'active',
        'blocked_reason' => null,
    ],
    'owner2' => [
        'full_name' => 'Жылдыз Осмонова',
        'email' => 'owner2@toizal.kg',
        'phone' => '+996500445566',
        'password' => 'Owner1234!',
        'role' => 'restaurant_owner',
        'status' => 'active',
        'blocked_reason' => null,
    ],
    'blocked' => [
        'full_name' => 'Марат Тестов',
        'email' => 'blocked@toizal.kg',
        'phone' => '+996555556677',
        'password' => 'Blocked1234!',
        'role' => 'client',
        'status' => 'blocked',
        'blocked_reason' => 'Нарушение правил платформы (тестовая блокировка).',
    ],
];

$userIds = [];
foreach ($demoUsers as $key => $u) {
    $existing = $usersRepo->findByEmail($u['email']);
    if ($existing !== null) {
        $userIds[$key] = (int) $existing['id'];
        continue;
    }

    $userIds[$key] = $usersRepo->create([
        'full_name' => $u['full_name'],
        'email' => $u['email'],
        'phone' => $u['phone'],
        'password_hash' => password_hash($u['password'], PASSWORD_DEFAULT),
        'role' => $u['role'],
        'status' => $u['status'],
        'blocked_reason' => $u['blocked_reason'],
        'email_verified_at' => date('Y-m-d H:i:s'),
    ]);
}

$stubRel = (string) $config->get('integration.stub_path', 'storage/stub_data.json');
$stubPath = str_starts_with($stubRel, '/') ? $stubRel : $basePath . '/' . ltrim($stubRel, '/');
$stubStore = new StubStore($stubPath, $basePath . '/database/stub_fixtures.php');
$stubStore->reset($userIds);

if ($reviewsRepo->findByUserAndBooking($userIds['client1'], 104) === null) {
    $reviewsRepo->create([
        'user_id' => $userIds['client1'],
        'venue_id' => 1,
        'booking_id' => 104,
        'rating' => 5,
        'title' => 'Безупречная организация свадьбы!',
        'comment' => 'Ала-Тоо Гранд Холл превзошёл ожидания: просторный танцпол, вежливые официанты и вкуснейший бешбармак.',
        'status' => 'published',
    ]);
}

if ($reviewsRepo->findByUserAndBooking($userIds['client2'], 202) === null) {
    $reviewsRepo->create([
        'user_id' => $userIds['client2'],
        'venue_id' => 2,
        'booking_id' => 202,
        'rating' => 4,
        'title' => 'Красивый зал и хороший сервис',
        'comment' => 'Ханский зал в «Алтын Ордо» отлично подошёл для 180 гостей. Все прошло чётко по таймингу.',
        'status' => 'published',
    ]);
}

if ($notifRepo->countAll() === 0) {
    $notifRepo->create([
        'user_id' => $userIds['client1'],
        'type' => 'booking_status',
        'title' => 'Бронирование #101 подтверждено',
        'message' => 'Администрация Ала-Тоо Гранд Холл подтвердила вашу заявку на Золотой зал.',
        'related_entity_type' => 'booking',
        'related_entity_id' => 101,
        'action_url' => '/booking/my_bookings.php?id=101',
        'is_read' => 0,
    ]);
    $notifRepo->create([
        'user_id' => $userIds['client1'],
        'type' => 'booking_status',
        'title' => 'Заявка #102 ожидает подтверждения',
        'message' => 'Заявка на Ханский зал в «Алтын Ордо» передана менеджеру.',
        'related_entity_type' => 'booking',
        'related_entity_id' => 102,
        'action_url' => '/booking/my_bookings.php?id=102',
        'is_read' => 0,
    ]);
    $notifRepo->create([
        'user_id' => $userIds['client1'],
        'type' => 'review_prompt',
        'title' => 'Оставьте отзыв о «Алтын Ордо»',
        'message' => 'Ваше мероприятие по заявке #105 завершено. Поделитесь впечатлениями!',
        'related_entity_type' => 'venue',
        'related_entity_id' => 2,
        'action_url' => '/client/reviews.php?venue_id=2',
        'is_read' => 1,
        'read_at' => date('Y-m-d H:i:s'),
    ]);
    $notifRepo->create([
        'user_id' => $userIds['owner1'],
        'type' => 'venue_moderation',
        'title' => 'Ресторан «Ала-Тоо Гранд Холл» одобрен',
        'message' => 'Площадка успешно прошла проверку и опубликована в каталоге.',
        'related_entity_type' => 'venue',
        'related_entity_id' => 1,
        'action_url' => '/client/reviews.php?venue_id=1',
        'is_read' => 0,
    ]);
}

if ($logsRepo->findFiltered(null, null, null, 1, 1)['total'] === 0) {
    $logsRepo->create([
        'admin_id' => $userIds['admin'],
        'action' => 'venue_approved',
        'target_type' => 'venue',
        'target_id' => 1,
        'details' => ['venue_name' => 'Ала-Тоо Гранд Холл', 'new_status' => 'approved'],
        'ip_address' => '127.0.0.1',
        'user_agent' => 'CLI Seeder',
    ]);
    $logsRepo->create([
        'admin_id' => $userIds['admin'],
        'action' => 'venue_rejected',
        'target_type' => 'venue',
        'target_id' => 5,
        'details' => ['venue_name' => 'Ысык-Көл Терраса', 'reason' => 'Не приложены документы'],
        'ip_address' => '127.0.0.1',
        'user_agent' => 'CLI Seeder',
    ]);
    $logsRepo->create([
        'admin_id' => $userIds['admin'],
        'action' => 'user_blocked',
        'target_type' => 'user',
        'target_id' => $userIds['blocked'],
        'details' => ['email' => 'blocked@toizal.kg'],
        'ip_address' => '127.0.0.1',
        'user_agent' => 'CLI Seeder',
    ]);
}

echo "Сидинг завершён. Пользователей: " . count($userIds) . ".\n";
echo "Stub-данные сохранены в {$stubPath}.\n";
