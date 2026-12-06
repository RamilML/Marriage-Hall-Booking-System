<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ReviewRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, u.full_name AS author_name, u.email AS author_email
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findByUserAndBooking(int $userId, int $bookingId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM reviews WHERE user_id = :user_id AND booking_id = :booking_id LIMIT 1'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':booking_id' => $bookingId,
        ]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByVenue(int $venueId, bool $publishedOnly = true): array
    {
        $sql = 'SELECT r.*, u.full_name AS author_name
                FROM reviews r
                INNER JOIN users u ON u.id = r.user_id
                WHERE r.venue_id = :venue_id';
        if ($publishedOnly) {
            $sql .= " AND r.status = 'published'";
        }
        $sql .= ' ORDER BY r.created_at DESC, r.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':venue_id' => $venueId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function findAllFiltered(?int $venueId = null, ?string $status = null, ?int $minRating = null, int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if ($venueId !== null && $venueId > 0) {
            $where[] = 'r.venue_id = :venue_id';
            $params[':venue_id'] = $venueId;
        }

        if ($status !== null && $status !== '') {
            $where[] = 'r.status = :status';
            $params[':status'] = $status;
        }

        if ($minRating !== null && $minRating >= 1 && $minRating <= 5) {
            $where[] = 'r.rating >= :min_rating';
            $params[':min_rating'] = $minRating;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM reviews r {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT r.*, u.full_name AS author_name, u.email AS author_email
                FROM reviews r
                INNER JOIN users u ON u.id = r.user_id
                {$whereSql}
                ORDER BY r.created_at DESC, r.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM reviews WHERE user_id = :user_id ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO reviews (user_id, venue_id, booking_id, rating, title, comment, status, moderation_note, created_at, updated_at)
             VALUES (:user_id, :venue_id, :booking_id, :rating, :title, :comment, :status, :moderation_note, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':user_id' => (int) $data['user_id'],
            ':venue_id' => (int) $data['venue_id'],
            ':booking_id' => $data['booking_id'] !== null ? (int) $data['booking_id'] : null,
            ':rating' => (int) $data['rating'],
            ':title' => $data['title'] ?? null,
            ':comment' => $data['comment'],
            ':status' => $data['status'] ?? 'published',
            ':moderation_note' => $data['moderation_note'] ?? null,
            ':created_at' => $data['created_at'] ?? $now,
            ':updated_at' => $data['updated_at'] ?? $now,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, int $rating, ?string $title, string $comment): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE reviews
             SET rating = :rating,
                 title = :title,
                 comment = :comment,
                 updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':rating' => $rating,
            ':title' => $title !== '' ? $title : null,
            ':comment' => $comment,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function moderate(int $id, string $status, ?string $moderationNote): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE reviews
             SET status = :status,
                 moderation_note = :moderation_note,
                 updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':status' => $status,
            ':moderation_note' => $moderationNote,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM reviews WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * @return array{average: float, count: int, distribution: array<int, int>}
     */
    public function getVenueRatingSummary(int $venueId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT rating, COUNT(*) AS cnt
             FROM reviews
             WHERE venue_id = :venue_id AND status = 'published'
             GROUP BY rating"
        );
        $stmt->execute([':venue_id' => $venueId]);

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $totalCount = 0;
        $weightedSum = 0;

        foreach ($stmt->fetchAll() as $row) {
            $stars = (int) $row['rating'];
            $count = (int) $row['cnt'];
            if (isset($distribution[$stars])) {
                $distribution[$stars] = $count;
                $totalCount += $count;
                $weightedSum += $stars * $count;
            }
        }

        return [
            'average' => $totalCount > 0 ? round($weightedSum / $totalCount, 2) : 0.0,
            'count' => $totalCount,
            'distribution' => $distribution,
        ];
    }

    /**
     * @param array<int, int> $venueIds
     * @return array<int, array{average: float, count: int}>
     */
    public function getRatingsForVenues(array $venueIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $venueIds), static fn(int $v): bool => $v > 0)));
        if ($ids === []) {
            return [];
        }

        $result = [];
        foreach ($ids as $id) {
            $result[$id] = ['average' => 0.0, 'count' => 0];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT venue_id, AVG(rating) AS avg_rating, COUNT(*) AS cnt
             FROM reviews
             WHERE status = 'published' AND venue_id IN ({$placeholders})
             GROUP BY venue_id"
        );
        foreach ($ids as $index => $id) {
            $stmt->bindValue($index + 1, $id, PDO::PARAM_INT);
        }
        $stmt->execute();

        foreach ($stmt->fetchAll() as $row) {
            $vid = (int) $row['venue_id'];
            $result[$vid] = [
                'average' => round((float) $row['avg_rating'], 2),
                'count' => (int) $row['cnt'],
            ];
        }

        return $result;
    }

    /**
     * @return array{total: int, published: int, hidden: int, average: float}
     */
    public function getOverallStats(): array
    {
        $row = $this->pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS published,
                SUM(CASE WHEN status = 'hidden' THEN 1 ELSE 0 END) AS hidden,
                AVG(CASE WHEN status = 'published' THEN rating ELSE NULL END) AS avg_rating
             FROM reviews"
        )->fetch();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'published' => (int) ($row['published'] ?? 0),
            'hidden' => (int) ($row['hidden'] ?? 0),
            'average' => $row['avg_rating'] !== null ? round((float) $row['avg_rating'], 2) : 0.0,
        ];
    }

    /**
     * @return array<int, int>
     */
    public function getReviewedBookingIdsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT booking_id FROM reviews WHERE user_id = :user_id AND booking_id IS NOT NULL'
        );
        $stmt->execute([':user_id' => $userId]);
        return array_map(static fn(array $r): int => (int) $r['booking_id'], $stmt->fetchAll());
    }
}
