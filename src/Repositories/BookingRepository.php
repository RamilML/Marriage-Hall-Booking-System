<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BookingRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findVenue(int $venueId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, owner_id, name_ru, name_kg, capacity_min, capacity_max, price_per_person, deposit_amount, status
             FROM venues
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $venueId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function activeBookingDays(int $venueId, string $fromDay, string $toDayExclusive): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(event_date) AS booked_day, status
             FROM bookings
             WHERE venue_id = :venue_id
               AND status IN ('pending', 'confirmed')
               AND event_date >= :from_day
               AND event_date < :to_day"
        );
        $stmt->execute([
            ':venue_id' => $venueId,
            ':from_day' => $fromDay,
            ':to_day' => $toDayExclusive,
        ]);
        return $stmt->fetchAll();
    }

    public function blockedDays(int $venueId, string $fromDay, string $toDayExclusive): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT available_date
             FROM venue_availability
             WHERE venue_id = :venue_id
               AND status IN ('blocked', 'booked')
               AND available_date >= :from_day
               AND available_date < :to_day"
        );
        $stmt->execute([
            ':venue_id' => $venueId,
            ':from_day' => $fromDay,
            ':to_day' => $toDayExclusive,
        ]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function isDayBlocked(int $venueId, string $day): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM venue_availability
             WHERE venue_id = :venue_id
               AND available_date = :day
               AND status IN ('blocked', 'booked')"
        );
        $stmt->execute([':venue_id' => $venueId, ':day' => $day]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function isDayTaken(int $venueId, string $day): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE venue_id = :venue_id
               AND DATE(event_date) = :day
               AND status IN ('pending', 'confirmed')"
        );
        $stmt->execute([':venue_id' => $venueId, ':day' => $day]);
        return (int) $stmt->fetchColumn() > 0;
    }

       public function approvedVenues(): array
    {
        $stmt = $this->pdo->query(
            "SELECT v.id, v.name_ru, v.name_kg, v.city, v.district, v.capacity_min, v.capacity_max, v.price_per_person,
                    (SELECT p.file_path FROM venue_photos p
                     WHERE p.venue_id = v.id
                     ORDER BY p.is_main DESC, p.sort_order ASC, p.id ASC
                     LIMIT 1) AS photo_path
             FROM venues v
             WHERE v.status = 'approved'
             ORDER BY v.id"
        );
        return $stmt->fetchAll();
    }

    public function insert(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO bookings
                (user_id, venue_id, venue_name_ru, venue_name_kg, event_date, guests_count,
                 total_price, deposit_amount, status, notes, created_at, updated_at)
             VALUES
                (:user_id, :venue_id, :venue_name_ru, :venue_name_kg, :event_date, :guests_count,
                 :total_price, :deposit_amount, :status, :notes, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':user_id' => $data['user_id'],
            ':venue_id' => $data['venue_id'],
            ':venue_name_ru' => $data['venue_name_ru'],
            ':venue_name_kg' => $data['venue_name_kg'],
            ':event_date' => $data['event_date'],
            ':guests_count' => $data['guests_count'],
            ':total_price' => $data['total_price'],
            ':deposit_amount' => $data['deposit_amount'],
            ':status' => $data['status'],
            ':notes' => $data['notes'],
            ':created_at' => $data['created_at'],
            ':updated_at' => $data['updated_at'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findStalePending(string $createdBefore, string $now): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT b.id, b.user_id, b.venue_id, b.event_date,
                    COALESCE(b.venue_name_ru, v.name_ru) AS venue_name_ru,
                    COALESCE(b.venue_name_kg, v.name_kg) AS venue_name_kg
             FROM bookings b
             LEFT JOIN venues v ON v.id = b.venue_id
             WHERE b.status = 'pending'
               AND (b.created_at < :created_before OR b.event_date < :now)"
        );
        $stmt->execute([':created_before' => $createdBefore, ':now' => $now]);
        return $stmt->fetchAll();
    }

        public function markExpired(int $bookingId, string $reason, string $at): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE bookings
             SET status = 'cancelled',
                 cancellation_reason = :reason,
                 cancelled_at = :cancelled_at,
                 updated_at = :updated_at
             WHERE id = :id AND status = 'pending'"
        );
        $stmt->execute([
            ':reason' => $reason,
            ':cancelled_at' => $at,
            ':updated_at' => $at,
            ':id' => $bookingId,
        ]);
        return $stmt->rowCount() > 0;
    }
        public function findBookingForPayment(int $bookingId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.id, b.user_id, b.venue_id, b.status, b.deposit_amount, b.total_price, b.event_date,
                    COALESCE(b.venue_name_ru, v.name_ru) AS venue_name_ru,
                    COALESCE(b.venue_name_kg, v.name_kg) AS venue_name_kg,
                    v.owner_id
             FROM bookings b
             LEFT JOIN venues v ON v.id = b.venue_id
             WHERE b.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $bookingId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findPaidDeposit(int $bookingId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, amount, currency, transaction_ref, paid_at
             FROM payments
             WHERE booking_id = :booking_id AND payment_type = 'deposit' AND status = 'paid'
             ORDER BY id DESC
             LIMIT 1"
        );
        $stmt->execute([':booking_id' => $bookingId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function hasPaidDeposit(int $bookingId): bool
    {
        return $this->findPaidDeposit($bookingId) !== null;
    }

    public function insertPayment(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO payments
                (booking_id, user_id, amount, currency, payment_type, payment_method, status, transaction_ref, paid_at, created_at, updated_at)
             VALUES
                (:booking_id, :user_id, :amount, :currency, :payment_type, :payment_method, :status, :transaction_ref, :paid_at, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':booking_id' => $data['booking_id'],
            ':user_id' => $data['user_id'],
            ':amount' => $data['amount'],
            ':currency' => $data['currency'],
            ':payment_type' => $data['payment_type'],
            ':payment_method' => $data['payment_method'],
            ':status' => $data['status'],
            ':transaction_ref' => $data['transaction_ref'],
            ':paid_at' => $data['paid_at'],
            ':created_at' => $data['created_at'],
            ':updated_at' => $data['updated_at'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }
    
    public function findBookingForDecision(int $bookingId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.id, b.user_id, b.venue_id, b.status, b.event_date,
                    COALESCE(b.venue_name_ru, v.name_ru) AS venue_name_ru,
                    COALESCE(b.venue_name_kg, v.name_kg) AS venue_name_kg
             FROM bookings b
             LEFT JOIN venues v ON v.id = b.venue_id
             WHERE b.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $bookingId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function isVenueOwner(int $venueId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM venues WHERE id = :venue_a AND owner_id = :user_a)
              + (SELECT COUNT(*) FROM venue_owners WHERE venue_id = :venue_b AND user_id = :user_b)'
        );
        $stmt->execute([
            ':venue_a' => $venueId,
            ':user_a' => $userId,
            ':venue_b' => $venueId,
            ':user_b' => $userId,
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function updateDecision(int $bookingId, string $status, ?string $reason, string $at): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE bookings
             SET status = :status,
                 cancellation_reason = :reason,
                 updated_at = :updated_at
             WHERE id = :id AND status = 'pending'"
        );
        $stmt->execute([
            ':status' => $status,
            ':reason' => $reason,
            ':updated_at' => $at,
            ':id' => $bookingId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function begin(): void
    {
        $this->pdo->beginTransaction();
    }

    public function commit(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    public function rollBack(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }
}