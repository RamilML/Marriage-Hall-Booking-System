<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    public static function connect(array $dbConfig, string $basePath): PDO
    {
        $driver = (string) ($dbConfig['driver'] ?? 'sqlite');
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($driver === 'sqlite') {
            $rawPath = (string) ($dbConfig['sqlite_path'] ?? 'storage/database.sqlite');
            $path = $rawPath === ':memory:' || str_starts_with($rawPath, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $rawPath) === 1
                ? $rawPath
                : rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . ltrim($rawPath, '/\\');

            if ($path !== ':memory:') {
                $dir = dirname($path);
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
            }

            $dsn = 'sqlite:' . $path;
            $pdo = class_exists(\Pdo\Sqlite::class)
                ? \Pdo\Sqlite::connect($dsn, null, null, $options)
                : new PDO($dsn, null, null, $options);

            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA busy_timeout = 5000;');

            if (method_exists($pdo, 'createFunction')) {
                $pdo->createFunction('LOWER', static function (?string $value): ?string {
                    return $value === null ? null : mb_strtolower($value, 'UTF-8');
                }, 1);
            } elseif (method_exists($pdo, 'sqliteCreateFunction')) {
                $pdo->sqliteCreateFunction('LOWER', static function (?string $value): ?string {
                    return $value === null ? null : mb_strtolower($value, 'UTF-8');
                }, 1);
            }

            return $pdo;
        }

        if ($driver === 'mysql') {
            $mysql = $dbConfig['mysql'] ?? [];
            $host = (string) ($mysql['host'] ?? '127.0.0.1');
            $port = (int) ($mysql['port'] ?? 3306);
            $database = (string) ($mysql['database'] ?? 'marriage_hall_booking');
            $username = (string) ($mysql['username'] ?? 'root');
            $password = (string) ($mysql['password'] ?? '');
            $charset = (string) ($mysql['charset'] ?? 'utf8mb4');

            if (preg_match('/^[a-zA-Z0-9_]+$/', $charset) !== 1) {
                throw new RuntimeException('Invalid MySQL charset configured.');
            }

            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);
            $pdo = class_exists(\Pdo\Mysql::class)
                ? \Pdo\Mysql::connect($dsn, $username, $password, $options)
                : new PDO($dsn, $username, $password, $options);

            $pdo->exec('SET NAMES ' . $charset);

            return $pdo;
        }

        throw new RuntimeException('Unsupported DB driver: ' . $driver);
    }

    public static function migrate(PDO $pdo, string $driver, string $migrationsDir): void
    {
        $fileName = match ($driver) {
            'sqlite' => 'sqlite_schema.sql',
            'mysql' => 'mysql_schema.sql',
            default => throw new RuntimeException('Unsupported migration driver: ' . $driver),
        };

        $filePath = rtrim($migrationsDir, '/\\') . DIRECTORY_SEPARATOR . $fileName;
        if (!is_file($filePath)) {
            throw new RuntimeException('Migration file not found: ' . $filePath);
        }

        $sql = file_get_contents($filePath);
        if ($sql === false) {
            throw new RuntimeException('Unable to read migration file: ' . $filePath);
        }

        $lines = preg_split('/\R/', $sql) ?: [];
        $cleanLines = array_filter(
            $lines,
            static fn(string $line): bool => !str_starts_with(ltrim($line), '--')
        );
        $cleanSql = implode("\n", $cleanLines);

        $statements = array_filter(
            array_map('trim', explode(';', $cleanSql)),
            static fn(string $stmt): bool => $stmt !== ''
        );

        foreach ($statements as $statement) {
            $pdo->exec($statement);
        }
    }
}
