<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class VenueCatalogRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function getGeographyHierarchy(): array
    {
        return [
            'г. Бишкек' => [
                'cities' => ['Бишкек'],
                'districts' => ['Ленинский район', 'Октябрьский район', 'Первомайский район', 'Свердловский район'],
                'city_districts' => [
                    'Бишкек' => ['Ленинский район', 'Октябрьский район', 'Первомайский район', 'Свердловский район'],
                ],
            ],
            'г. Ош' => [
                'cities' => ['Ош'],
                'districts' => ['г. Ош (центр)'],
                'city_districts' => ['Ош' => ['г. Ош (центр)']],
            ],
            'Чуйская область' => [
                'cities' => ['Токмок', 'Кара-Балта', 'Кант', 'Шопоков', 'Каинды', 'Кемин'],
                'districts' => ['Аламудунский район', 'Сокулукский район', 'Ысык-Атинский район', 'Жайылский район', 'Московский район', 'Панфиловский район', 'Кеминский район', 'Чуйский район'],
                'city_districts' => [
                    'Токмок' => ['Чуйский район'],
                    'Кара-Балта' => ['Жайылский район'],
                    'Кант' => ['Ысык-Атинский район'],
                    'Шопоков' => ['Сокулукский район'],
                    'Каинды' => ['Панфиловский район'],
                    'Кемин' => ['Кеминский район'],
                ],
            ],
            'Иссык-Кульская область' => [
                'cities' => ['Чолпон-Ата', 'Каракол', 'Балыкчы'],
                'districts' => ['Иссык-Кульский район', 'Ак-Суйский район', 'Джети-Огузский район', 'Тонский район', 'Тюпский район'],
                'city_districts' => [
                    'Чолпон-Ата' => ['Иссык-Кульский район'],
                    'Каракол' => ['Ак-Суйский район', 'Джети-Огузский район', 'Тюпский район'],
                    'Балыкчы' => ['Тонский район', 'Иссык-Кульский район'],
                ],
            ],
            'Ошская область' => [
                'cities' => ['Кара-Суу', 'Узген', 'Ноокат'],
                'districts' => ['Кара-Сууский район', 'Узгенский район', 'Ноокатский район', 'Араванский район', 'Алайский район', 'Кара-Кульджинский район', 'Чон-Алайский район'],
                'city_districts' => [
                    'Кара-Суу' => ['Кара-Сууский район'],
                    'Узген' => ['Узгенский район'],
                    'Ноокат' => ['Ноокатский район'],
                ],
            ],
            'Джалал-Абадская область' => [
                'cities' => ['Джалал-Абад', 'Кочкор-Ата', 'Таш-Кумыр', 'Майлуу-Суу', 'Кара-Куль', 'Кербен'],
                'districts' => ['Сузакский район', 'Базар-Коргонский район', 'Ноокенский район', 'Аксыйский район', 'Ала-Букинский район', 'Токтогульский район', 'Тогуз-Тороуский район', 'Чаткальский район'],
                'city_districts' => [
                    'Джалал-Абад' => ['Сузакский район'],
                    'Кочкор-Ата' => ['Ноокенский район'],
                    'Кербен' => ['Аксыйский район'],
                ],
            ],
            'Нарынская область' => [
                'cities' => ['Нарын', 'Кочкор', 'Ат-Башы', 'Чаек'],
                'districts' => ['Нарынский район', 'Кочкорский район', 'Ат-Башинский район', 'Ак-Талинский район', 'Жумгальский район'],
                'city_districts' => [
                    'Нарын' => ['Нарынский район'],
                    'Кочкор' => ['Кочкорский район'],
                    'Ат-Башы' => ['Ат-Башинский район'],
                    'Чаек' => ['Жумгальский район'],
                ],
            ],
            'Таласская область' => [
                'cities' => ['Талас', 'Кызыл-Адыр'],
                'districts' => ['Таласский район', 'Айтматовский (Кара-Бууринский) район', 'Бакай-Атинский район', 'Манасский район'],
                'city_districts' => [
                    'Талас' => ['Таласский район'],
                    'Кызыл-Адыр' => ['Айтматовский (Кара-Бууринский) район'],
                ],
            ],
            'Баткенская область' => [
                'cities' => ['Баткен', 'Кызыл-Кия', 'Сулюкта', 'Раззаков (Исфана)', 'Кадамжай'],
                'districts' => ['Баткенский район', 'Кадамжайский район', 'Лейлекский район'],
                'city_districts' => [
                    'Баткен' => ['Баткенский район'],
                    'Кызыл-Кия' => ['Кадамжайский район'],
                    'Кадамжай' => ['Кадамжайский район'],
                    'Сулюкта' => ['Лейлекский район'],
                    'Раззаков (Исфана)' => ['Лейлекский район'],
                ],
            ],
        ];
    }

    public function search(array $filters = [], int $limit = 50): array
    {
        $where = [];
        $params = [];

        $where[] = !empty($filters['verified']) ? "v.status = 'approved'" : "v.status IN ('approved', 'pending')";

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(v.name_ru LIKE :q OR v.name_kg LIKE :q OR v.region LIKE :q OR v.city LIKE :q OR v.district LIKE :q OR v.address LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        $region = trim((string) ($filters['region'] ?? ''));
        if ($region !== '') {
            $where[] = 'v.region = :region';
            $params[':region'] = $region;
        }

        $city = trim((string) ($filters['city'] ?? ''));
        if ($city !== '') {
            $where[] = 'v.city = :city';
            $params[':city'] = $city;
        }

        $district = trim((string) ($filters['district'] ?? ''));
        if ($district !== '') {
            $where[] = 'v.district = :district';
            $params[':district'] = $district;
        }

        $capacity = (int) ($filters['capacity'] ?? 0);
        if ($capacity > 0) {
            $where[] = 'v.capacity_max >= :capacity';
            $params[':capacity'] = $capacity;
        }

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

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $where[] = 'v.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        $deposit = trim((string) ($filters['deposit'] ?? ''));
        if ($deposit === 'no') {
            $where[] = 'COALESCE(v.deposit_amount, 0) <= 0';
        } elseif ($deposit === 'yes') {
            $where[] = 'COALESCE(v.deposit_amount, 0) > 0';
        }

        // Дата мероприятия: только залы, у которых этот день не закрыт владельцем и не занят бронью
        $date = trim((string) ($filters['date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $where[] = "NOT EXISTS (SELECT 1 FROM venue_availability va WHERE va.venue_id = v.id AND va.available_date = :date_blocked AND va.status IN ('booked', 'blocked'))";
            $where[] = "NOT EXISTS (SELECT 1 FROM bookings b WHERE b.venue_id = v.id AND DATE(b.event_date) = :date_booked AND b.status IN ('pending', 'confirmed'))";
            $params[':date_blocked'] = $date;
            $params[':date_booked'] = $date;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $limit = max(1, min(100, $limit));

        $sql = "
            SELECT
                v.*,
                c.name_ru AS category_name_ru,
                c.name_kg AS category_name_kg,
                (SELECT vp.file_path FROM venue_photos vp WHERE vp.venue_id = v.id ORDER BY vp.is_main DESC, vp.sort_order ASC, vp.id ASC LIMIT 1) AS main_photo,
                (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.venue_id = v.id AND r.status = 'published') AS avg_rating,
                (SELECT COUNT(*) FROM reviews r WHERE r.venue_id = v.id AND r.status = 'published') AS reviews_count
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

    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                v.*,
                c.name_ru AS category_name_ru,
                c.name_kg AS category_name_kg,
                (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.venue_id = v.id AND r.status = 'published') AS avg_rating,
                (SELECT COUNT(*) FROM reviews r WHERE r.venue_id = v.id AND r.status = 'published') AS reviews_count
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

    public function getRegions(): array
    {
        return array_keys($this->getGeographyHierarchy());
    }

    public function getCities(): array
    {
        $all = [];
        foreach ($this->getGeographyHierarchy() as $data) {
            foreach ($data['cities'] as $c) {
                $all[] = $c;
            }
        }
        return array_values(array_unique($all));
    }

    public function getDistricts(): array
    {
        $all = [];
        foreach ($this->getGeographyHierarchy() as $data) {
            foreach ($data['districts'] as $d) {
                $all[] = $d;
            }
        }
        return array_values(array_unique($all));
    }

    public function getLocations(): array
    {
        return $this->getCities();
    }
}
