<?php

declare(strict_types=1);

use App\Autoloader;
use App\Core\Config;
use App\Core\Database;
use App\Core\Translator;
use App\Repositories\BookingRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;
use App\Security\RateLimiter;
use App\Services\BookingService;
use App\Services\NotificationService;

$basePath = dirname(__DIR__);
require_once $basePath . '/src/Autoloader.php';
Autoloader::register($basePath);

$config = new Config($basePath);
date_default_timezone_set((string) $config->get('app.timezone', 'Asia/Bishkek'));

$pdo = Database::connect((array) $config->get('database', []), $basePath);
$translator = new Translator($basePath . DIRECTORY_SEPARATOR . 'lang', (string) $config->get('app.default_lang', 'ru'));
$notifications = new NotificationService(new NotificationRepository($pdo), new UserRepository($pdo), $translator);

$service = new BookingService(
    new BookingRepository($pdo),
    $notifications,
    new RateLimiter($basePath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'rate_limits'),
    $translator
);

echo 'Снято просроченных заявок: ' . $service->expireStale() . "\n";