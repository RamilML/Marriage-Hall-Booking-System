<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDOException;
use Tests\TestCase;

final class SchemaMigrationTest extends TestCase
{
    public function testSqliteCreatesOnlyFourExpectedTablesWithVenueId(): void
    {
        $tables = $this->pdo
            ->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
            ->fetchAll(\PDO::FETCH_COLUMN);

        $this->assertSame(['admin_logs', 'notifications', 'reviews', 'users'], $tables);

        $cols = $this->pdo->query('PRAGMA table_info(reviews)')->fetchAll(\PDO::FETCH_ASSOC);
        $colNames = array_map(static fn(array $c): string => (string) $c['name'], $cols);
        $this->assertTrue(in_array('venue_id', $colNames, true), 'reviews table must have venue_id');
        $this->assertFalse(in_array('restaurant_id', $colNames, true), 'reviews table must not have restaurant_id');
    }

    public function testMysqlSchemaDefinesOnlyFourExpectedTables(): void
    {
        $sql = file_get_contents($this->basePath . '/database/migrations/mysql_schema.sql');
        $this->assertTrue(is_string($sql) && $sql !== '');

        preg_match_all('/CREATE TABLE IF NOT EXISTS\s+([a-z_]+)/i', (string) $sql, $matches);
        $tables = $matches[1] ?? [];
        sort($tables);

        $this->assertSame(['admin_logs', 'notifications', 'reviews', 'users'], $tables);
        $this->assertContainsString('venue_id', (string) $sql);
        $this->assertNotContainsString('CREATE TABLE IF NOT EXISTS venues', (string) $sql);
        $this->assertNotContainsString('CREATE TABLE IF NOT EXISTS bookings', (string) $sql);
    }

    public function testConstraintsAndCyrillicSearchWorkInSqlite(): void
    {
        $ids = $this->seedBasicUsers();

        // Duplicate email must fail
        $this->assertThrows(PDOException::class, function (): void {
            $this->users->create([
                'full_name' => 'Дубликат',
                'email' => 'client1@toizal.kg',
                'password_hash' => 'hash',
            ]);
        });

        // Invalid rating must fail CHECK constraint
        $this->assertThrows(PDOException::class, function () use ($ids): void {
            $this->reviews->create([
                'user_id' => $ids['client1'],
                'venue_id' => 1,
                'booking_id' => 999,
                'rating' => 6,
                'comment' => 'Invalid rating',
            ]);
        });

        // Cyrillic case-insensitive search works via registered LOWER()
        $search = $this->users->searchPaginated('айгерим');
        $this->assertSame(1, $search['total']);
        $this->assertSame('client1@toizal.kg', $search['items'][0]['email']);
    }
}
