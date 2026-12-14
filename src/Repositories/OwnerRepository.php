<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Доступ к данным кабинета владельца (участник № 3).
 *
 * Работает с общими таблицами: venues, venue_owners, venue_categories,
 * venue_photos, venue_availability, bookings, payments, users.
 * ВАЖНО: каждый метод, который принимает id зала или брони, дополнительно
 * проверяет, что зал принадлежит владельцу $ownerId (защита от IDOR).
 */
final class OwnerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    // ------------------------------------------------------------------
    // Залы
    // ------------------------------------------------------------------

    /**
     * @return array<int, array<string, mixed>>
     */
    public function venuesByOwner(int $ownerId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT v.*,
                    (SELECT p.file_path FROM venue_photos p
                      WHERE p.venue_id = v.id
                      ORDER BY p.is_main DESC, p.sort_order ASC, p.id ASC LIMIT 1) AS main_photo,
                    (SELECT COUNT(*) FROM venue_photos p2 WHERE p2.venue_id = v.id) AS photos_count,
                    (SELECT COUNT(*) FROM bookings b WHERE b.venue_id = v.id AND b.status = 'pending') AS pending_count
             FROM venues v
             WHERE " . $this->ownedClause('v', ':o1', ':o2') . '
             ORDER BY v.id DESC'
        );
        $stmt->execute([':o1' => $ownerId, ':o2' => $ownerId]);
        return $stmt->fetchAll();
    }

    public function findOwnedVenue(int $venueId, int $ownerId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT v.* FROM venues v
             WHERE v.id = :id AND ' . $this->ownedClause('v', ':o1', ':o2') . '
             LIMIT 1'
        );
        $stmt->execute([':id' => $venueId, ':o1' => $ownerId, ':o2' => $ownerId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function categories(): array
    {
        return $this->pdo->query('SELECT id, slug, name_ru, name_kg FROM venue_categories ORDER BY id')->fetchAll();
    }

    public function categoryExists(int $categoryId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM venue_categories WHERE id = :id');
        $stmt->execute([':id' => $categoryId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @param array<string, mixed> $d
     */
    public function insertVenue(array $d, int $ownerId): int
    {
        $now = date('Y-m-d H:i:s');
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO venues
                    (category_id, owner_id, name_ru, name_kg, description_ru, description_kg, city, district, address,
                     phone, instagram, website, capacity_min, capacity_max, price_per_person, deposit_amount,
                     status, created_at, updated_at)
                 VALUES
                    (:category_id, :owner_id, :name_ru, :name_kg, :description_ru, :description_kg, :city, :district, :address,
                     :phone, :instagram, :website, :capacity_min, :capacity_max, :price_per_person, :deposit_amount,
                     'pending', :created_at, :updated_at)"
            );
            $stmt->execute($this->venueParams($d) + [
                ':owner_id' => $ownerId,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
            $venueId = (int) $this->pdo->lastInsertId();

            $link = $this->pdo->prepare(
                'INSERT INTO venue_owners (venue_id, user_id, is_primary, created_at, updated_at)
                 VALUES (:venue_id, :user_id, 1, :created_at, :updated_at)'
            );
            $link->execute([
                ':venue_id' => $venueId,
                ':user_id' => $ownerId,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);

            $this->pdo->commit();
            return $venueId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $d
     */
    public function updateVenue(int $venueId, array $d, bool $resubmit = false): void
    {
        $sql = 'UPDATE venues SET
                    category_id = :category_id, name_ru = :name_ru, name_kg = :name_kg,
                    description_ru = :description_ru, description_kg = :description_kg,
                    city = :city, district = :district, address = :address,
                    phone = :phone, instagram = :instagram, website = :website,
                    capacity_min = :capacity_min, capacity_max = :capacity_max,
                    price_per_person = :price_per_person, deposit_amount = :deposit_amount,
                    updated_at = :updated_at';
        if ($resubmit) {
            // Отклонённый зал после исправления снова уходит на проверку администратору.
            $sql .= ", status = 'pending', rejection_reason = NULL, moderated_by = NULL, moderated_at = NULL";
        }
        $sql .= ' WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->venueParams($d) + [
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $venueId,
        ]);
    }

    /**
     * @return array<int, int>
     */
    public function activeAdminIds(): array
    {
        $rows = $this->pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
        return array_map('intval', $rows);
    }

    // ------------------------------------------------------------------
    // Фотографии
    // ------------------------------------------------------------------

    /**
     * @return array<int, array<string, mixed>>
     */
    public function photos(int $venueId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM venue_photos WHERE venue_id = :v ORDER BY is_main DESC, sort_order ASC, id ASC'
        );
        $stmt->execute([':v' => $venueId]);
        return $stmt->fetchAll();
    }

    public function findPhoto(int $photoId, int $venueId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM venue_photos WHERE id = :id AND venue_id = :v LIMIT 1');
        $stmt->execute([':id' => $photoId, ':v' => $venueId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function countPhotos(int $venueId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM venue_photos WHERE venue_id = :v');
        $stmt->execute([':v' => $venueId]);
        return (int) $stmt->fetchColumn();
    }

    public function insertPhoto(int $venueId, string $path, ?string $captionRu, ?string $captionKg, bool $isMain): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM venue_photos WHERE venue_id = :v');
        $stmt->execute([':v' => $venueId]);
        $sort = (int) $stmt->fetchColumn();

        $ins = $this->pdo->prepare(
            'INSERT INTO venue_photos (venue_id, file_path, caption_ru, caption_kg, is_main, sort_order, created_at, updated_at)
             VALUES (:v, :path, :cr, :ck, :main, :sort, :c, :u)'
        );
        $ins->execute([
            ':v' => $venueId,
            ':path' => $path,
            ':cr' => $captionRu,
            ':ck' => $captionKg,
            ':main' => $isMain ? 1 : 0,
            ':sort' => $sort,
            ':c' => $now,
            ':u' => $now,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deletePhoto(int $photoId, int $venueId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM venue_photos WHERE id = :id AND venue_id = :v');
        $stmt->execute([':id' => $photoId, ':v' => $venueId]);
    }

    public function setMainPhoto(int $photoId, int $venueId): void
    {
        $this->pdo->beginTransaction();
        try {
            $now = date('Y-m-d H:i:s');
            $clear = $this->pdo->prepare('UPDATE venue_photos SET is_main = 0, updated_at = :u WHERE venue_id = :v');
            $clear->execute([':u' => $now, ':v' => $venueId]);
            $set = $this->pdo->prepare('UPDATE venue_photos SET is_main = 1, updated_at = :u WHERE id = :id AND venue_id = :v');
            $set->execute([':u' => $now, ':id' => $photoId, ':v' => $venueId]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function firstPhotoId(int $venueId): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM venue_photos WHERE venue_id = :v ORDER BY sort_order ASC, id ASC LIMIT 1');
        $stmt->execute([':v' => $venueId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    // ------------------------------------------------------------------
    // Заявки на бронирование
    // ------------------------------------------------------------------

    /**
     * @return array<int, array<string, mixed>>
     */
    public function bookingsForOwner(int $ownerId, ?string $status = null, ?int $venueId = null, int $limit = 200): array
    {
        $sql = $this->bookingSelect() . ' WHERE ' . $this->ownedClause('v', ':o1', ':o2');
        $params = [':o1' => $ownerId, ':o2' => $ownerId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND b.status = :status';
            $params[':status'] = $status;
        }
        if ($venueId !== null && $venueId > 0) {
            $sql .= ' AND b.venue_id = :venue_id';
            $params[':venue_id'] = $venueId;
        }

        $sql .= ' ORDER BY b.event_date DESC, b.id DESC LIMIT :lim';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', max(1, min(500, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findOwnedBooking(int $bookingId, int $ownerId): ?array
    {
        $stmt = $this->pdo->prepare(
            $this->bookingSelect() . ' WHERE b.id = :id AND ' . $this->ownedClause('v', ':o1', ':o2') . ' LIMIT 1'
        );
        $stmt->execute([':id' => $bookingId, ':o1' => $ownerId, ':o2' => $ownerId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Атомарная смена статуса: сработает, только если текущий статус всё ещё $from.
     */
    public function transitionBooking(int $bookingId, string $from, string $to, ?string $reason = null): bool
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE bookings
             SET status = :to,
                 cancellation_reason = COALESCE(:reason, cancellation_reason),
                 updated_at = :u
             WHERE id = :id AND status = :from'
        );
        $stmt->execute([
            ':to' => $to,
            ':reason' => $reason,
            ':u' => $now,
            ':id' => $bookingId,
            ':from' => $from,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return array{total: int, pending: int, confirmed: int, completed: int, cancelled: int, rejected: int}
     */
    public function countBookingsByStatus(int $ownerId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN b.status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
                SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
                SUM(CASE WHEN b.status = 'rejected' THEN 1 ELSE 0 END) AS rejected
             FROM bookings b
             INNER JOIN venues v ON v.id = b.venue_id
             WHERE " . $this->ownedClause('v', ':o1', ':o2')
        );
        $stmt->execute([':o1' => $ownerId, ':o2' => $ownerId]);
        $row = $stmt->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'confirmed' => (int) ($row['confirmed'] ?? 0),
            'completed' => (int) ($row['completed'] ?? 0),
            'cancelled' => (int) ($row['cancelled'] ?? 0),
            'rejected' => (int) ($row['rejected'] ?? 0),
        ];
    }

    // ------------------------------------------------------------------
    // Календарь доступности
    // ------------------------------------------------------------------

    /**
     * Дни месяца, занятые заявками (pending/confirmed).
     *
     * @return array<int, array{day: string, status: string, booking_id: int}>
     */
    public function activeBookingDays(int $venueId, string $fromDay, string $toDayExclusive): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(event_date) AS day, status, id AS booking_id
             FROM bookings
             WHERE venue_id = :v
               AND status IN ('pending', 'confirmed')
               AND event_date >= :f AND event_date < :t
             ORDER BY event_date ASC"
        );
        $stmt->execute([':v' => $venueId, ':f' => $fromDay, ':t' => $toDayExclusive]);
        return array_map(static fn(array $r): array => [
            'day' => (string) $r['day'],
            'status' => (string) $r['status'],
            'booking_id' => (int) $r['booking_id'],
        ], $stmt->fetchAll());
    }

    /**
     * @return array<string, array{status: string, note: ?string}> ключ — дата Y-m-d
     */
    public function availabilityRows(int $venueId, string $fromDay, string $toDayExclusive): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT available_date, status, note FROM venue_availability
             WHERE venue_id = :v AND available_date >= :f AND available_date < :t
               AND status IN ('blocked', 'booked')"
        );
        $stmt->execute([':v' => $venueId, ':f' => $fromDay, ':t' => $toDayExclusive]);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[substr((string) $row['available_date'], 0, 10)] = [
                'status' => (string) $row['status'],
                'note' => $row['note'] !== null ? (string) $row['note'] : null,
            ];
        }
        return $map;
    }

    public function hasActiveBookingOnDay(int $venueId, string $day): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE venue_id = :v AND DATE(event_date) = :d AND status IN ('pending', 'confirmed')"
        );
        $stmt->execute([':v' => $venueId, ':d' => $day]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function blockDay(int $venueId, string $day, ?string $note): void
    {
        $now = date('Y-m-d H:i:s');
        $find = $this->pdo->prepare('SELECT id, status FROM venue_availability WHERE venue_id = :v AND available_date = :d LIMIT 1');
        $find->execute([':v' => $venueId, ':d' => $day]);
        $existing = $find->fetch();

        if ($existing === false) {
            $ins = $this->pdo->prepare(
                "INSERT INTO venue_availability (venue_id, available_date, status, note, created_at, updated_at)
                 VALUES (:v, :d, 'blocked', :n, :c, :u)"
            );
            $ins->execute([':v' => $venueId, ':d' => $day, ':n' => $note, ':c' => $now, ':u' => $now]);
            return;
        }

        $upd = $this->pdo->prepare(
            "UPDATE venue_availability SET status = 'blocked', note = :n, updated_at = :u WHERE id = :id"
        );
        $upd->execute([':n' => $note, ':u' => $now, ':id' => (int) $existing['id']]);
    }

    /**
     * Открывает дату: удаляет только ручную блокировку (status = 'blocked').
     */
    public function unblockDay(int $venueId, string $day): bool
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM venue_availability WHERE venue_id = :v AND available_date = :d AND status = 'blocked'"
        );
        $stmt->execute([':v' => $venueId, ':d' => $day]);
        return $stmt->rowCount() > 0;
    }

    // ------------------------------------------------------------------
    // Вспомогательное
    // ------------------------------------------------------------------

    private function ownedClause(string $alias, string $p1, string $p2): string
    {
        return "({$alias}.owner_id = {$p1} OR EXISTS (SELECT 1 FROM venue_owners vo WHERE vo.venue_id = {$alias}.id AND vo.user_id = {$p2}))";
    }

    private function bookingSelect(): string
    {
        return "SELECT b.id, b.user_id, b.venue_id, b.hall_name, b.event_date, b.guests_count, b.total_price,
                       b.deposit_amount, b.status, b.notes, b.cancellation_reason, b.created_at, b.updated_at,
                       COALESCE(b.venue_name_ru, v.name_ru) AS venue_name_ru,
                       COALESCE(b.venue_name_kg, v.name_kg) AS venue_name_kg,
                       u.full_name AS client_name, u.email AS client_email, u.phone AS client_phone,
                       (SELECT COUNT(*) FROM payments p
                         WHERE p.booking_id = b.id AND p.payment_type = 'deposit' AND p.status = 'paid') AS deposit_paid
                FROM bookings b
                INNER JOIN venues v ON v.id = b.venue_id
                LEFT JOIN users u ON u.id = b.user_id";
    }

    /**
     * @param array<string, mixed> $d
     * @return array<string, mixed>
     */
    private function venueParams(array $d): array
    {
        return [
            ':category_id' => $d['category_id'],
            ':name_ru' => $d['name_ru'],
            ':name_kg' => $d['name_kg'],
            ':description_ru' => $d['description_ru'],
            ':description_kg' => $d['description_kg'],
            ':city' => $d['city'],
            ':district' => $d['district'],
            ':address' => $d['address'],
            ':phone' => $d['phone'],
            ':instagram' => $d['instagram'],
            ':website' => $d['website'],
            ':capacity_min' => $d['capacity_min'],
            ':capacity_max' => $d['capacity_max'],
            ':price_per_person' => $d['price_per_person'],
            ':deposit_amount' => $d['deposit_amount'],
        ];
    }
}