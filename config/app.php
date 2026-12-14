<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'ТойЗал',
    'env' => $_ENV['APP_ENV'] ?? 'local',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Asia/Bishkek',
    'default_lang' => $_ENV['APP_DEFAULT_LANG'] ?? 'ru',
    'base_url' => $_ENV['APP_BASE_URL'] ?? '',
    // Полный адрес сайта для ссылок в письмах (сброс пароля, подтверждение email)
    'url' => $_ENV['APP_URL'] ?? 'http://127.0.0.1:8000',
    // Секретный ключ для подписи ссылок в письмах. Если пуст — создаётся storage/app.key
    'key' => $_ENV['APP_KEY'] ?? '',
    'cancellation_min_hours' => max(1, (int) ($_ENV['CANCELLATION_MIN_HOURS'] ?? 72)),
];
