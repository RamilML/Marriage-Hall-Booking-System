<?php

declare(strict_types=1);

function seedBishkekVenues(PDO $pdo): int
{
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $cols = array_column($pdo->query('PRAGMA table_info(venues)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('instagram', $cols, true)) {
        $pdo->exec('ALTER TABLE venues ADD COLUMN instagram TEXT');
    }
    if (!in_array('website', $cols, true)) {
        $pdo->exec('ALTER TABLE venues ADD COLUMN website TEXT');
    }
    if (!in_array('opened_year', $cols, true)) {
        $pdo->exec('ALTER TABLE venues ADD COLUMN opened_year INTEGER DEFAULT 2019');
    }

    $ownerId = (int) ($pdo->query('SELECT id FROM users LIMIT 1')->fetchColumn() ?: 1);

    $venues = [
        [
            'category_id' => 1,
            'name_ru' => 'Ала-Тоо Гранд Холл',
            'name_kg' => 'Ала-Тоо Гранд Холл',
            'description_ru' => 'Парадный свадебный зал в центре Бишкека с панорамным атриумом, сценой и национальной кухней.',
            'description_kg' => 'Бишкектин борборундагы панорамалуу атриуму, сахнасы жана улуттук ашканасы бар салтанаттуу той залы.',
            'city' => 'Бишкек',
            'district' => 'Октябрьский район',
            'address' => 'пр. Чынгыза Айтматова, 95',
            'phone' => '+996 (555) 71-10-10',
            'instagram' => '@alatoo_grandhall',
            'website' => 'https://alatoo-hall.kg',
            'opened_year' => 2019,
            'capacity_min' => 100,
            'capacity_max' => 450,
            'price_per_person' => 2200,
            'deposit_amount' => 40000,
            'photo' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Алтын Ордо',
            'name_kg' => 'Алтын Ордо',
            'description_ru' => 'Элегантный банкетный комплекс для кыз узатуу, свадеб, юбилеев и корпоративных приёмов.',
            'description_kg' => 'Кыз узатуу, үйлөнүү той, юбилей жана корпоративдик иш-чаралар үчүн заманбап банкет комплекси.',
            'city' => 'Бишкек',
            'district' => 'Ленинский район',
            'address' => 'ул. Киевская, 148',
            'phone' => '+996 (700) 82-44-11',
            'instagram' => '@altyn_ordo_hall',
            'website' => 'https://altynordo.kg',
            'opened_year' => 2020,
            'capacity_min' => 80,
            'capacity_max' => 320,
            'price_per_person' => 1900,
            'deposit_amount' => 30000,
            'photo' => 'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Бермет Сарай',
            'name_kg' => 'Бермет Сарай',
            'description_ru' => 'Новый зал премиум-класса с хрустальными люстрами и отдельным VIP-лаунжем.',
            'description_kg' => 'Хрусталь люстралары жана өзүнчө VIP-залы бар жаңы премиум деңгээлдеги тойкана.',
            'city' => 'Ош',
            'district' => 'Центр',
            'address' => 'ул. Ленина, 214',
            'phone' => '+996 (550) 90-12-34',
            'instagram' => '@bermet_saray_osh',
            'website' => 'https://bermetsaray.kg',
            'opened_year' => 2022,
            'capacity_min' => 120,
            'capacity_max' => 500,
            'price_per_person' => 2400,
            'deposit_amount' => 50000,
            'photo' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Хан-Тенгри Резиденс',
            'name_kg' => 'Хан-Теңири Резиденс',
            'description_ru' => 'Просторный торжественный зал с современным светомузыкальным оборудованием.',
            'description_kg' => 'Заманбап жарык жана үн жабдуулары орнотулган кенен салтанаттуу зал.',
            'city' => 'Бишкек',
            'district' => 'Первомайский район',
            'address' => 'ул. Токтогула, 88',
            'phone' => '+996 (777) 33-55-99',
            'instagram' => '@hantengri_residence',
            'website' => 'https://hantengri-hall.kg',
            'opened_year' => 2021,
            'capacity_min' => 150,
            'capacity_max' => 600,
            'price_per_person' => 1750,
            'deposit_amount' => 0,
            'photo' => 'https://images.unsplash.com/photo-1505236858219-8359eb29e329?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Ысык-Көл Терраса',
            'name_kg' => 'Ысык-Көл Терраса',
            'description_ru' => 'Летняя веранда для камерных свадеб и семейных торжеств на берегу озера.',
            'description_kg' => 'Көл жээгиндеги чакан үйлөнүү тойлор жана үй-бүлөлүк майрамдар үчүн жайкы веранда.',
            'city' => 'Чолпон-Ата',
            'district' => 'Побережье',
            'address' => 'ул. Советская, 12',
            'phone' => '+996 (702) 45-67-89',
            'instagram' => '@issykul_terrace',
            'website' => 'https://ik-terrace.kg',
            'opened_year' => 2020,
            'capacity_min' => 50,
            'capacity_max' => 160,
            'price_per_person' => 1600,
            'deposit_amount' => 0,
            'photo' => 'https://images.unsplash.com/photo-1519225421980-715cb0215aed?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
    ];

    $insVenue = $pdo->prepare("
        INSERT INTO venues (
            category_id, owner_id, name_ru, name_kg, description_ru, description_kg,
            city, district, address, phone, instagram, website, opened_year,
            capacity_min, capacity_max, price_per_person, deposit_amount, status
        ) VALUES (
            :category_id, :owner_id, :name_ru, :name_kg, :description_ru, :description_kg,
            :city, :district, :address, :phone, :instagram, :website, :opened_year,
            :capacity_min, :capacity_max, :price_per_person, :deposit_amount, 'approved'
        )
    ");

    $insPhoto = $pdo->prepare('
        INSERT INTO venue_photos (venue_id, file_path, caption_ru, caption_kg, is_main, sort_order)
        VALUES (:venue_id, :file_path, :caption_ru, :caption_kg, 1, 1)
    ');

    $revCols = array_column($pdo->query("PRAGMA table_info(reviews)")->fetchAll(PDO::FETCH_ASSOC), "name");
    $userCol = in_array("user_id", $revCols, true) ? "user_id" : "client_id";
    $insReview = in_array("comment", $revCols, true)
        ? $pdo->prepare("INSERT INTO reviews (venue_id, {$userCol}, rating, comment, status) VALUES (:venue_id, :user_id, :rating, :comment_ru, 'published')")
        : null;

    $checkStmt = $pdo->prepare('SELECT id FROM venues WHERE name_ru = :name_ru LIMIT 1');
    $added = 0;

    foreach ($venues as $v) {
        $checkStmt->execute([':name_ru' => $v['name_ru']]);
        if ($checkStmt->fetchColumn()) {
            continue;
        }

        $insVenue->execute([
            ':category_id' => $v['category_id'],
            ':owner_id' => $ownerId,
            ':name_ru' => $v['name_ru'],
            ':name_kg' => $v['name_kg'],
            ':description_ru' => $v['description_ru'],
            ':description_kg' => $v['description_kg'],
            ':city' => $v['city'],
            ':district' => $v['district'],
            ':address' => $v['address'],
            ':phone' => $v['phone'],
            ':instagram' => $v['instagram'],
            ':website' => $v['website'],
            ':opened_year' => $v['opened_year'],
            ':capacity_min' => $v['capacity_min'],
            ':capacity_max' => $v['capacity_max'],
            ':price_per_person' => $v['price_per_person'],
            ':deposit_amount' => $v['deposit_amount'],
        ]);

        $venueId = (int) $pdo->lastInsertId();
        $insPhoto->execute([
            ':venue_id' => $venueId,
            ':file_path' => $v['photo'],
            ':caption_ru' => $v['name_ru'],
            ':caption_kg' => $v['name_kg'],
        ]);

        if ($insReview) {
            $insReview->execute([
                ':venue_id' => $venueId,
                ':user_id' => $ownerId,
                ':rating' => $v['rating'],
                ':comment_ru' => 'Прекрасный зал, отличная кухня и вежливый персонал!',
            ]);
        }

        $added++;
    }

    return $added;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $config = require __DIR__ . '/../config/database.php';
    $dbPath = __DIR__ . '/../' . ltrim((string) ($config['sqlite_path'] ?? 'storage/database.sqlite'), '/');
    $pdo = new PDO('sqlite:' . $dbPath);
    $added = seedBishkekVenues($pdo);
    $total = (int) $pdo->query('SELECT COUNT(*) FROM venues')->fetchColumn();
    echo "Добавлено новых залов: {$added}. Всего залов в базе: {$total}\n";
}
