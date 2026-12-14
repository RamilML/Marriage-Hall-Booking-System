<?php

declare(strict_types=1);

/**
 * Миграция участника № 3 (кабинет владельца).
 *
 * Добавляет в таблицу `venues` необязательные поля `instagram` и `website`
 * (по ТЗ клиент должен видеть Instagram и сайт заведения).
 * Для свежей установки поля уже есть в database/migrations/*_schema.sql,
 * этот скрипт нужен только для УЖЕ существующей базы. Безопасно запускать повторно.
 *
 * Запуск: php bin/migrate_owner.php
 */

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

// Если таблиц ещё нет — создаём их (в схеме поля уже присутствуют).
Database::migrate($pdo, $driver, $basePath . '/database/migrations');

$columnExists = static function (PDO $pdo, string $driver, string $table, string $column): bool {
    if ($driver === 'mysql') {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
        );
        $stmt->execute([':t' => $table, ':c' => $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll() as $col) {
        if (($col['name'] ?? '') === $column) {
            return true;
        }
    }
    return false;
};

$columns = [
    'instagram' => $driver === 'mysql' ? 'VARCHAR(190) NULL' : 'TEXT NULL',
    'website' => $driver === 'mysql' ? 'VARCHAR(255) NULL' : 'TEXT NULL',
];

try {
    foreach ($columns as $name => $definition) {
        if ($columnExists($pdo, $driver, 'venues', $name)) {
            echo "Поле venues.{$name} уже существует — пропускаю.\n";
            continue;
        }
        $pdo->exec("ALTER TABLE venues ADD COLUMN {$name} {$definition}");
        echo "Добавлено поле venues.{$name}.\n";
    }
    echo "Готово: миграция кабинета владельца применена.\n";
} catch (PDOException $e) {
    echo 'Ошибка: ' . $e->getMessage() . "\n";
    exit(1);
}