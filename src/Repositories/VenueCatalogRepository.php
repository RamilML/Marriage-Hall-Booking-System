<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class VenueCatalogRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Поиск и фильтрация банкетных залов Бишкека.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function search(array $filters = [], int $limit = 50): array
    {
        $where = ["v.city = 'Бишкек'"];
        $params = [];

        $verifiedOnly = !empty($filters['verified']);
        if ($verifiedOnly) {
            $where[] = "v.status = 'approved'";
        } else {
            $where[] = "v.status IN ('approved', 'pending')";
        }

        // Поиск по названию, району или адресу
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(v.name_ru LIKE :q OR v.name_kg LIKE :q OR v.district LIKE :q OR v.address LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        // Район Бишкека
        $district = trim((string) ($filters['city'] ?? ''));
        if ($district !== '') {
            $where[] = 'v.district = :district';
            $params[':district'] = $district;
        }

        // Минимальная вместимость
        $capacity = (int) ($filters['capacity'] ?? 0);
        if ($capacity > 0) {
            $where[] = 'v.capacity_max >= :capacity';
            $params[':capacity'] = $capacity;
        }

        // Цена от / до (за человека)
        $priceMin = (float) ($filters['price_min'] ?? 0);
        if ($priceMin > 0) {
            $where[] = 'v.price_per_person >= :price_min';
            $params[':price_min'] = $priceMin;
        }

        $priceMax = (float) ($filters['price_max'] ?? 0);
        if ($priceMax > 0) {
            $where[] = 'v.price_per_person <= :price_max';
            $params[':price_max'] = $priceMax;
        }

        // Тип площадки
        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $where[] = 'v.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        // Условия депозита
        $deposit = trim((string) ($filters['deposit'] ?? ''));
        if ($deposit === 'no') {
            $where[] = 'COALESCE(v.deposit_amount, 0) <= 0';
        } elseif ($deposit === 'yes') {
            $where[] = 'COALESCE(v.deposit_amount, 0) > 0';
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $limit = max(1, min(100, $limit));

        $sql = "
            SELECT
                v.*,
                c.name_ru AS category_name_ru,
                c.name_kg AS category_name_kg,
                (
                    SELECT vp.file_path
                    FROM venue_photos vp
                    WHERE vp.venue_id = v.id
                    ORDER BY vp.is_main DESC, vp.sort_order ASC, vp.id ASC
                    LIMIT 1
                ) AS main_photo,
                (
                    SELECT ROUND(AVG(r.rating), 1)
                    FROM reviews r
                    WHERE r.venue_id = v.id AND r.status = 'published'
                ) AS avg_rating,
                (
                    SELECT COUNT(*)
                    FROM reviews r
                    WHERE r.venue_id = v.id AND r.status = 'published'
                ) AS reviews_count
            FROM venues v
            LEFT JOIN venue_categories c ON c.id = v.category_id
            {$whereSql}
            ORDER BY (v.status = 'approved') DESC, avg_rating DESC, v.id DESC
            LIMIT {$limit}
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Получить полную информацию по одному залу + все его фото.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                v.*,
                c.name_ru AS category_name_ru,
                c.name_kg AS category_name_kg,
                (
                    SELECT ROUND(AVG(r.rating), 1)
                    FROM reviews r
                    WHERE r.venue_id = v.id AND r.status = 'published'
                ) AS avg_rating,
                (
                    SELECT COUNT(*)
                    FROM reviews r
                    WHERE r.venue_id = v.id AND r.status = 'published'
                ) AS reviews_count
            FROM venues v
            LEFT JOIN venue_categories c ON c.id = v.category_id
            WHERE v.id = :id AND v.status IN ('approved', 'pending')
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $venue = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$venue) {
            return null;
        }

        $photoStmt = $this->pdo->prepare("
            SELECT id, file_path, caption_ru, caption_kg, is_main
            FROM venue_photos
            WHERE venue_id = :venue_id
            ORDER BY is_main DESC, sort_order ASC, id ASC
        ");
        $photoStmt->execute([':venue_id' => $id]);
        $venue['photos'] = $photoStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $venue;
    }

    /**
     * Категории площадок (без летней террасы).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array
    {
        $stmt = $this->pdo->query("
            SELECT id, slug, name_ru, name_kg
            FROM venue_categories
            WHERE LOWER(slug) NOT LIKE '%terrace%'
              AND LOWER(name_ru) NOT LIKE '%террас%'
            ORDER BY id ASC
        ");
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    /**
     * Только районы города Бишкек для фильтра.
     *
     * @return array<int, string>
     */
    public function getLocations(): array
    {
        return [
            'Ленинский район',
            'Октябрьский район',
            'Первомайский район',
            'Свердловский район',
        ];
    }
}
