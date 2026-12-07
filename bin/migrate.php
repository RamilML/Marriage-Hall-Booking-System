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

$pdo = Database::connect($dbConfig, $basePath);
Database::migrate($pdo, $driver, $basePath . '/database/migrations');

echo "Миграция успешно выполнена (драйвер: {$driver}).\n";
echo "Таблицы (12): users, venue_categories, venues, venue_owners, venue_photos, venue_availability, bookings, payments, favorites, reviews, notifications, admin_logs.\n";
