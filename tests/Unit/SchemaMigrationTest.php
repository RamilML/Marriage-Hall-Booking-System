<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDOException;
use Tests\TestCase;

final class SchemaMigrationTest extends TestCase
{
    private const EXPECTED_TABLES = [
        'admin_logs',
        'bookings',
        'favorites',
        'notifications',
        'payments',
        'reviews',
        'users',
        'venue_availability',
        'venue_categories',
        'venue_owners',
        'venue_photos',
        'venues',
    ];

    public function testSqliteCreatesAllTwelveTeamTablesWithVenueId(): void
    {
        $tables = $this->pdo
            ->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
            ->fetchAll(\PDO::FETCH_COLUMN);

        $this->assertSame(self::EXPECTED_TABLES, $tables);

        $cols = $this->pdo->query('PRAGMA table_info(reviews)')->fetchAll(\PDO::FETCH_ASSOC);
        $colNames = array_map(static fn(array $c): string => (string) $c['name'], $cols);
        $this->assertTrue(in_array('venue_id', $colNames, true), 'reviews table must have venue_id');
        $this->assertFalse(in_array('restaurant_id', $colNames, true), 'reviews table must not have restaurant_id');
    }

    public function testMysqlSchemaDefinesAllTwelveTeamTables(): void
    {
        $sql = file_get_contents($this->basePath . '/database/migrations/mysql_schema.sql');
        $this->assertTrue(is_string($sql) && $sql !== '');

        preg_match_all('/CREATE TABLE IF NOT EXISTS\s+([a-z_]+)/i', (string) $sql, $matches);
        $tables = $matches[1] ?? [];
        sort($tables);

        $this->assertSame(self::EXPECTED_TABLES, $tables);
        $this->assertContainsString('fk_reviews_venue', (string) $sql);
        $this->assertContainsString('fk_reviews_booking', (string) $sql);
    }

    public function testConstraintsPdoGatewaysAndCyrillicSearchWork(): void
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
                'booking_id' => 104,
                'rating' => 6,
                'comment' => 'Invalid rating',
            ]);
        });

        // Invalid payment status must fail CHECK constraint
        $this->assertThrows(PDOException::class, function () use ($ids): void {
            $stmt = $this->pdo->prepare("INSERT INTO payments (booking_id, user_id, amount, status) VALUES (101, :uid, 1000, 'invalid_status')");
            $stmt->execute([':uid' => $ids['client1']]);
        });

        // PdoVenueGateway bilingual search & owner resolution
        $foundVenues = $this->venueGateway->findAll('approved', 'ала-тоо', 200);
        $this->assertSame(1, count($foundVenues));
        $this->assertSame($ids['owner1'], (int) $foundVenues[0]['owner_id']);

        // PdoBookingGateway fallback to venues.name_ru when bookings.venue_name_ru is NULL
        $stmt = $this->pdo->prepare(
            "INSERT INTO bookings (id, user_id, venue_id, hall_name, event_date, guests_count, total_price, status)
             VALUES (999, :uid, 2, 'VIP', '2027-05-01 18:00:00', 100, 190000, 'pending')"
        );
        $stmt->execute([':uid' => $ids['client1']]);
        $joined = $this->bookingGateway->findById(999);
        $this->assertSame('Алтын Ордо', $joined['venue_name_ru']);

        // Cyrillic case-insensitive search works via registered LOWER()
        $search = $this->users->searchPaginated('айгерим');
        $this->assertSame(1, $search['total']);
        $this->assertSame('client1@toizal.kg', $search['items'][0]['email']);
    }
}
