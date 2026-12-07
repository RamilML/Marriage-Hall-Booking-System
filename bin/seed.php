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

$allTablesReverse = [
    'admin_logs',
    'notifications',
    'reviews',
    'favorites',
    'payments',
    'bookings',
    'venue_availability',
    'venue_photos',
    'venue_owners',
    'venues',
    'venue_categories',
    'users',
];

if ($fresh) {
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    }
    foreach ($allTablesReverse as $table) {
        $pdo->exec("DELETE FROM {$table}");
    }
    if ($driver === 'sqlite') {
        $quoted = implode(',', array_map(static fn(string $t): string => "'{$t}'", $allTablesReverse));
        $pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ({$quoted})");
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

// 1. Seed venue_categories
if ((int) $pdo->query('SELECT COUNT(*) FROM venue_categories')->fetchColumn() === 0) {
    $catStmt = $pdo->prepare(
        'INSERT INTO venue_categories (id, slug, name_ru, name_kg, description_ru, description_kg)
         VALUES (:id, :slug, :name_ru, :name_kg, :desc_ru, :desc_kg)'
    );
    $categories = [
        [1, 'wedding-hall', 'Свадебный зал', 'Тойкана', 'Торжественные залы для свадеб и кыз узатуу', 'Үйлөнүү той жана кыз узатуу үчүн салтанаттуу залдар'],
        [2, 'banquet-complex', 'Банкетный комплекс', 'Банкет комплекси', 'Многозальные комплексы для крупных торжеств', 'Чоң майрамдар үчүн көп залдуу комплекстер'],
        [3, 'restaurant', 'Ресторан', 'Ресторан', 'Рестораны с банкетным обслуживанием', 'Банкеттик тейлөөсү бар ресторандар'],
        [4, 'summer-terrace', 'Летняя терраса', 'Жайкы веранда', 'Открытые площадки для камерных мероприятий', 'Чакан иш-чаралар үчүн ачык аянтчалар'],
    ];
    foreach ($categories as $cat) {
        $catStmt->execute([
            ':id' => $cat[0],
            ':slug' => $cat[1],
            ':name_ru' => $cat[2],
            ':name_kg' => $cat[3],
            ':desc_ru' => $cat[4],
            ':desc_kg' => $cat[5],
        ]);
    }
}

// Build bilingual fixtures from stub_fixtures.php for venues & bookings
$fixturesBuilder = require $basePath . '/database/stub_fixtures.php';
$fixtures = $fixturesBuilder($userIds);

// 2. Seed venues & venue_owners
if ((int) $pdo->query('SELECT COUNT(*) FROM venues')->fetchColumn() === 0) {
    $venueStmt = $pdo->prepare(
        'INSERT INTO venues (id, category_id, owner_id, name_ru, name_kg, description_ru, description_kg, city, district, address, phone, capacity_min, capacity_max, price_per_person, deposit_amount, status, rejection_reason, moderated_by, moderated_at, created_at, updated_at)
         VALUES (:id, :category_id, :owner_id, :name_ru, :name_kg, :description_ru, :description_kg, :city, :district, :address, :phone, :capacity_min, :capacity_max, :price_per_person, :deposit_amount, :status, :rejection_reason, :moderated_by, :moderated_at, :created_at, :updated_at)'
    );
    $ownerStmt = $pdo->prepare(
        'INSERT INTO venue_owners (venue_id, user_id, is_primary) VALUES (:venue_id, :user_id, 1)'
    );

    foreach ($fixtures['venues'] as $v) {
        $vid = (int) $v['id'];
        $categoryId = $vid === 5 ? 4 : ($vid === 2 ? 2 : 1);
        $venueStmt->execute([
            ':id' => $vid,
            ':category_id' => $categoryId,
            ':owner_id' => $v['owner_id'],
            ':name_ru' => $v['name_ru'],
            ':name_kg' => $v['name_kg'],
            ':description_ru' => $v['description_ru'],
            ':description_kg' => $v['description_kg'],
            ':city' => $v['city'],
            ':district' => $v['district'],
            ':address' => $v['address'],
            ':phone' => '+99655510000' . $vid,
            ':capacity_min' => $v['capacity_min'],
            ':capacity_max' => $v['capacity_max'],
            ':price_per_person' => $v['price_per_person'],
            ':deposit_amount' => 30000,
            ':status' => $v['status'],
            ':rejection_reason' => $v['rejection_reason'],
            ':moderated_by' => $v['moderated_by'],
            ':moderated_at' => $v['moderated_at'],
            ':created_at' => $v['created_at'],
            ':updated_at' => $v['updated_at'],
        ]);

        if (!empty($v['owner_id'])) {
            $ownerStmt->execute([
                ':venue_id' => $vid,
                ':user_id' => (int) $v['owner_id'],
            ]);
        }
    }
}

// 3. Seed venue_photos
if ((int) $pdo->query('SELECT COUNT(*) FROM venue_photos')->fetchColumn() === 0) {
    $photoStmt = $pdo->prepare(
        'INSERT INTO venue_photos (venue_id, file_path, caption_ru, caption_kg, is_main, sort_order)
         VALUES (:venue_id, :file_path, :caption_ru, :caption_kg, :is_main, :sort_order)'
    );
    $photoStmt->execute([
        ':venue_id' => 1,
        ':file_path' => 'uploads/venues/ala_too_main.jpg',
        ':caption_ru' => 'Главный зал Ала-Тоо Гранд Холл',
        ':caption_kg' => 'Ала-Тоо Гранд Холл негизги залы',
        ':is_main' => 1,
        ':sort_order' => 1,
    ]);
    $photoStmt->execute([
        ':venue_id' => 2,
        ':file_path' => 'uploads/venues/altyn_ordo_main.jpg',
        ':caption_ru' => 'Ханский зал Алтын Ордо',
        ':caption_kg' => 'Алтын Ордо Хан залы',
        ':is_main' => 1,
        ':sort_order' => 1,
    ]);
}

// 4. Seed venue_availability
if ((int) $pdo->query('SELECT COUNT(*) FROM venue_availability')->fetchColumn() === 0) {
    $availStmt = $pdo->prepare(
        'INSERT INTO venue_availability (venue_id, available_date, status, note)
         VALUES (:venue_id, :available_date, :status, :note)'
    );
    $now = new DateTimeImmutable('now');
    $availStmt->execute([
        ':venue_id' => 1,
        ':available_date' => $now->modify('+14 days')->format('Y-m-d'),
        ':status' => 'booked',
        ':note' => 'Занято по брони #101',
    ]);
    $availStmt->execute([
        ':venue_id' => 1,
        ':available_date' => $now->modify('+15 days')->format('Y-m-d'),
        ':status' => 'available',
        ':note' => null,
    ]);
    $availStmt->execute([
        ':venue_id' => 2,
        ':available_date' => $now->modify('+20 days')->format('Y-m-d'),
        ':status' => 'available',
        ':note' => null,
    ]);
}

// 5. Seed bookings
if ((int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn() === 0) {
    $bookingStmt = $pdo->prepare(
        'INSERT INTO bookings (id, user_id, venue_id, venue_name_ru, venue_name_kg, hall_name, event_date, guests_count, total_price, deposit_amount, status, notes, cancellation_reason, cancelled_at, created_at, updated_at)
         VALUES (:id, :user_id, :venue_id, :venue_name_ru, :venue_name_kg, :hall_name, :event_date, :guests_count, :total_price, :deposit_amount, :status, :notes, :cancellation_reason, :cancelled_at, :created_at, :updated_at)'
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
            ':deposit_amount' => 30000,
            ':status' => $b['status'],
            ':notes' => $b['notes'],
            ':cancellation_reason' => $b['cancellation_reason'],
            ':cancelled_at' => $b['cancelled_at'],
            ':created_at' => $b['created_at'],
            ':updated_at' => $b['updated_at'],
        ]);
    }
}

// 6. Seed payments (demo scenario: paid, pending, failed; no card details)
if ((int) $pdo->query('SELECT COUNT(*) FROM payments')->fetchColumn() === 0) {
    $payStmt = $pdo->prepare(
        'INSERT INTO payments (booking_id, user_id, amount, currency, payment_type, payment_method, status, transaction_ref, paid_at)
         VALUES (:booking_id, :user_id, :amount, :currency, :payment_type, :payment_method, :status, :transaction_ref, :paid_at)'
    );
    $payStmt->execute([
        ':booking_id' => 101,
        ':user_id' => $userIds['client1'],
        ':amount' => 30000,
        ':currency' => 'KGS',
        ':payment_type' => 'deposit',
        ':payment_method' => 'mbank_demo',
        ':status' => 'paid',
        ':transaction_ref' => 'DEMO-TX-101',
        ':paid_at' => date('Y-m-d H:i:s'),
    ]);
    $payStmt->execute([
        ':booking_id' => 102,
        ':user_id' => $userIds['client1'],
        ':amount' => 30000,
        ':currency' => 'KGS',
        ':payment_type' => 'deposit',
        ':payment_method' => 'elcart_demo',
        ':status' => 'pending',
        ':transaction_ref' => 'DEMO-TX-102',
        ':paid_at' => null,
    ]);
    $payStmt->execute([
        ':booking_id' => 106,
        ':user_id' => $userIds['client1'],
        ':amount' => 30000,
        ':currency' => 'KGS',
        ':payment_type' => 'deposit',
        ':payment_method' => 'elcart_demo',
        ':status' => 'failed',
        ':transaction_ref' => 'DEMO-TX-106',
        ':paid_at' => null,
    ]);
}

// 7. Seed favorites
if ((int) $pdo->query('SELECT COUNT(*) FROM favorites')->fetchColumn() === 0) {
    $favStmt = $pdo->prepare('INSERT INTO favorites (user_id, venue_id) VALUES (:user_id, :venue_id)');
    $favStmt->execute([':user_id' => $userIds['client1'], ':venue_id' => 1]);
    $favStmt->execute([':user_id' => $userIds['client1'], ':venue_id' => 2]);
}

// Keep optional stub JSON synchronized as well
$stubRel = (string) $config->get('integration.stub_path', 'storage/stub_data.json');
$stubPath = str_starts_with($stubRel, '/') ? $stubRel : $basePath . '/' . ltrim($stubRel, '/');
$stubStore = new StubStore($stubPath, $basePath . '/database/stub_fixtures.php');
$stubStore->reset($userIds);

// 8. Seed reviews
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

// 9. Seed notifications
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

// 10. Seed admin_logs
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

echo "Сидинг завершён (все 12 таблиц заполнены). Пользователей: " . count($userIds) . ".\n";
