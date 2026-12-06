<?php

declare(strict_types=1);

return [
    'driver' => $_ENV['DB_DRIVER'] ?? 'sqlite',
    'sqlite_path' => $_ENV['DB_SQLITE_PATH'] ?? 'storage/database.sqlite',
    'mysql' => [
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => (int) ($_ENV['DB_PORT'] ?? 8889),
        'database' => $_ENV['DB_NAME'] ?? 'marriage_hall',
        'username' => $_ENV['DB_USER'] ?? 'root',
        'password' => $_ENV['DB_PASS'] ?? 'root',
        'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
    ],
];
