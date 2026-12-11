<?php

declare(strict_types=1);

use App\Autoloader;
use App\Core\Config;
use App\Core\Database;

$basePath = dirname(__DIR__);
require_once $basePath . '/src/Autoloader.php';
Autoloader::register($basePath);

$config = new Config($basePath);
$dbConfig = (array) $config->get('database', []);
$driver = (string) ($dbConfig['driver'] ?? 'sqlite');

if ($driver !== 'mysql') {
    echo "Защита нужна только для MySQL, сейчас драйвер: {$driver}.\n";
    exit(0);
}

$pdo = Database::connect($dbConfig, $basePath);

$columnExists = static function (PDO $pdo, string $column): bool {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
    );
    $stmt->execute([':t' => 'bookings', ':c' => $column]);
    return (int) $stmt->fetchColumn() > 0;
};

$indexExists = static function (PDO $pdo, string $index): bool {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND INDEX_NAME = :i'
    );
    $stmt->execute([':t' => 'bookings', ':i' => $index]);
    return (int) $stmt->fetchColumn() > 0;
};

try {
    if (!$columnExists($pdo, 'event_day')) {
        $pdo->exec('ALTER TABLE bookings ADD COLUMN event_day DATE GENERATED ALWAYS AS (DATE(event_date)) STORED');
    }

    if (!$columnExists($pdo, 'active_slot')) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN active_slot TINYINT GENERATED ALWAYS AS (IF(status IN ('pending', 'confirmed'), 1, NULL)) STORED");
    }

    if (!$indexExists($pdo, 'uq_bookings_active_day')) {
        $pdo->exec('ALTER TABLE bookings ADD UNIQUE KEY uq_bookings_active_day (venue_id, event_day, active_slot)');
    }

    echo "Защита от двойной брони включена.\n";
} catch (PDOException $e) {
    echo 'Ошибка: ' . $e->getMessage() . "\n";
    exit(1);
}