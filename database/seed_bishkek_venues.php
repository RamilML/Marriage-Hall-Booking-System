<?php

declare(strict_types=1);

function seedBishkekVenues(PDO $pdo): int
{
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $cols = array_column($pdo->query('PRAGMA table_info(venues)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('region', $cols, true)) {
        $pdo->exec("ALTER TABLE venues ADD COLUMN region TEXT DEFAULT ''");
    }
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
            'region' => 'г. Бишкек',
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
            'photo' => 'assets/images/venue_1.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Алтын Ордо',
            'name_kg' => 'Алтын Ордо',
            'description_ru' => 'Элегантный банкетный комплекс для кыз узатуу, свадеб, юбилеев и корпоративных приёмов.',
            'description_kg' => 'Кыз узатуу, үйлөнүү той, юбилей жана корпоративдик иш-чаралар үчүн заманбап банкет комплекси.',
            'region' => 'г. Бишкек',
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
            'photo' => 'assets/images/venue_2.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Бермет Сарай',
            'name_kg' => 'Бермет Сарай',
            'description_ru' => 'Новый зал премиум-класса с хрустальными люстрами и отдельным VIP-лаунжем.',
            'description_kg' => 'Хрусталь люстралары жана өзүнчө VIP-залы бар жаңы премиум деңгээлдеги тойкана.',
            'region' => 'г. Ош',
            'city' => 'Ош',
            'district' => 'г. Ош (центр)',
            'address' => 'ул. Ленина, 214',
            'phone' => '+996 (550) 90-12-34',
            'instagram' => '@bermet_saray_osh',
            'website' => 'https://bermetsaray.kg',
            'opened_year' => 2022,
            'capacity_min' => 120,
            'capacity_max' => 500,
            'price_per_person' => 2400,
            'deposit_amount' => 50000,
            'photo' => 'assets/images/venue_3.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Хан-Тенгри Резиденс',
            'name_kg' => 'Хан-Теңири Резиденс',
            'description_ru' => 'Просторный торжественный зал с современным светомузыкальным оборудованием.',
            'description_kg' => 'Заманбап жарык жана үн жабдуулары орнотулган кенен салтанаттуу зал.',
            'region' => 'г. Бишкек',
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
            'photo' => 'assets/images/venue_4.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Ысык-Көл Терраса',
            'name_kg' => 'Ысык-Көл Терраса',
            'description_ru' => 'Летняя веранда для камерных свадеб и семейных торжеств на берегу озера.',
            'description_kg' => 'Көл жээгиндеги чакан үйлөнүү тойлор жана үй-бүлөлүк майрамдар үчүн жайкы веранда.',
            'region' => 'Иссык-Кульская область',
            'city' => 'Чолпон-Ата',
            'district' => 'Иссык-Кульский район',
            'address' => 'ул. Советская, 12',
            'phone' => '+996 (702) 45-67-89',
            'instagram' => '@issykul_terrace',
            'website' => 'https://ik-terrace.kg',
            'opened_year' => 2020,
            'capacity_min' => 50,
            'capacity_max' => 160,
            'price_per_person' => 1600,
            'deposit_amount' => 0,
            'photo' => 'assets/images/venue_5.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Ак-Кеме Палас',
            'name_kg' => 'Ак-Кеме Палас',
            'description_ru' => 'Роскошный банкетный зал в южной части Бишкека с панорамным видом на горы и просторной парковкой.',
            'description_kg' => 'Бишкектин түштүк бөлүгүндөгү тоолорго караган панорамалуу жана кенен унаа токтотуучу жайы бар той залы.',
            'region' => 'г. Бишкек',
            'city' => 'Бишкек',
            'district' => 'Октябрьский район',
            'address' => 'ул. Юнусалиева, 177',
            'phone' => '+996 (555) 44-88-22',
            'instagram' => '@akkeme_palace_kg',
            'website' => 'https://akkeme-palace.kg',
            'opened_year' => 2023,
            'capacity_min' => 120,
            'capacity_max' => 520,
            'price_per_person' => 2300,
            'deposit_amount' => 45000,
            'photo' => 'assets/images/venue_6.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Супара Роял Холл',
            'name_kg' => 'Супара Роял Холл',
            'description_ru' => 'Современный зал с элементами национального декора, авторским меню и профессиональной акустикой.',
            'description_kg' => 'Улуттук колориттеги жасалгасы, автордук менюсу жана кесипкөй акустикасы бар заманбап зал.',
            'region' => 'г. Бишкек',
            'city' => 'Бишкек',
            'district' => 'Свердловский район',
            'address' => 'пр. Чуй, 42',
            'phone' => '+996 (701) 65-20-30',
            'instagram' => '@supara_royal_hall',
            'website' => 'https://supararoyal.kg',
            'opened_year' => 2022,
            'capacity_min' => 90,
            'capacity_max' => 350,
            'price_per_person' => 2050,
            'deposit_amount' => 25000,
            'photo' => 'assets/images/venue_7.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Асман Гранд Банкет',
            'name_kg' => 'Асман Гранд Банкет',
            'description_ru' => 'Светлый двухъярусный зал для масштабных свадеб и кыз узатуу с фотозоной и комнатой невесты.',
            'description_kg' => 'Чоң үйлөнүү тойлор жана кыз узатуу үчүн фотозонасы жана келин бөлмөсү бар жарык зал.',
            'region' => 'г. Бишкек',
            'city' => 'Бишкек',
            'district' => 'Ленинский район',
            'address' => 'пр. Манаса, 64',
            'phone' => '+996 (770) 91-15-15',
            'instagram' => '@asman_grand_bishkek',
            'website' => 'https://asmangrand.kg',
            'opened_year' => 2024,
            'capacity_min' => 150,
            'capacity_max' => 550,
            'price_per_person' => 2100,
            'deposit_amount' => 0,
            'photo' => 'assets/images/venue_8.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Көгүлтүр Көл Резорт Холл',
            'name_kg' => 'Көгүлтүр Көл Резорт Холл',
            'description_ru' => 'Панорамный банкетный зал в Чолпон-Ате с видом на озеро Иссык-Куль и выездной регистрацией.',
            'description_kg' => 'Чолпон-Атадагы Ысык-Көлгө караган панорамалуу жана нике каттоо аянтчасы бар банкеттик зал.',
            'region' => 'Иссык-Кульская область',
            'city' => 'Чолпон-Ата',
            'district' => 'Иссык-Кульский район',
            'address' => 'ул. Акматбай Ата, 35',
            'phone' => '+996 (553) 28-90-10',
            'instagram' => '@kogultur_kol_hall',
            'website' => 'https://kogulturkol.kg',
            'opened_year' => 2022,
            'capacity_min' => 80,
            'capacity_max' => 300,
            'price_per_person' => 1850,
            'deposit_amount' => 20000,
            'photo' => 'assets/images/venue_9.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Каракол Хан Сарай',
            'name_kg' => 'Каракол Хан Сарай',
            'description_ru' => 'Главный торжественный зал Каракола с богатым банкетным меню и уютной лаунж-зоной.',
            'description_kg' => 'Каракол шаарындагы бай банкеттик менюсу жана жайлуу эс алуу зонасы бар салтанаттуу тойкана.',
            'region' => 'Иссык-Кульская область',
            'city' => 'Каракол',
            'district' => 'Ак-Суйский район',
            'address' => 'ул. Токтогула, 112',
            'phone' => '+996 (708) 41-22-77',
            'instagram' => '@karakol_hansaray',
            'website' => 'https://karakolsaray.kg',
            'opened_year' => 2021,
            'capacity_min' => 100,
            'capacity_max' => 400,
            'price_per_person' => 1650,
            'deposit_amount' => 0,
            'photo' => 'assets/images/venue_10.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Сулайман-Тоо Гранд Палас',
            'name_kg' => 'Сулайман-Тоо Гранд Палас',
            'description_ru' => 'Величественный свадебный дворец в Оше с высокими потолками, LED-экраном и национальным гостеприимством.',
            'description_kg' => 'Ош шаарындагы бийик шыптуу, LED-экрандуу жана меймандос тейлөөсү бар салтанаттуу той сарайы.',
            'region' => 'Ошская область',
            'city' => 'Кара-Суу',
            'district' => 'Кара-Сууский район',
            'address' => 'ул. Курманжан Датка, 180',
            'phone' => '+996 (559) 77-30-40',
            'instagram' => '@sulaimantoo_palace',
            'website' => 'https://sulaimantoo-hall.kg',
            'opened_year' => 2023,
            'capacity_min' => 150,
            'capacity_max' => 650,
            'price_per_person' => 2250,
            'deposit_amount' => 40000,
            'photo' => 'assets/images/venue_11.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Ак-Буура Роял Банкет',
            'name_kg' => 'Ак-Буура Роял Банкет',
            'description_ru' => 'Элегантный ресторан в Оше для свадеб, бешик тоев и семейных праздников.',
            'description_kg' => 'Ош шаарындагы үйлөнүү той, бешик той жана үй-бүлөлүк салтанаттар үчүн кооз ресторан.',
            'region' => 'г. Ош',
            'city' => 'Ош',
            'district' => 'г. Ош (центр)',
            'address' => 'ул. Навои, 54',
            'phone' => '+996 (772) 50-61-88',
            'instagram' => '@akbuura_royal',
            'website' => 'https://akbuuraroyal.kg',
            'opened_year' => 2021,
            'capacity_min' => 80,
            'capacity_max' => 340,
            'price_per_person' => 1800,
            'deposit_amount' => 0,
            'photo' => 'assets/images/venue_12.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Теңир-Тоо Ордо',
            'name_kg' => 'Теңир-Тоо Ордо',
            'description_ru' => 'Главный банкетный комплекс Нарына с традиционной кыргызской кухней, бешбармаком и просторным залом.',
            'description_kg' => 'Нарын шаарындагы салттуу кыргыз ашканасы, бешбармагы жана кенен залы бар башкы тойкана.',
            'region' => 'Нарынская область',
            'city' => 'Нарын',
            'district' => 'Нарынский район',
            'address' => 'ул. Ленина, 76',
            'phone' => '+996 (704) 32-19-80',
            'instagram' => '@tenirtoo_ordo_naryn',
            'website' => 'https://tenirtoo-ordo.kg',
            'opened_year' => 2021,
            'capacity_min' => 100,
            'capacity_max' => 380,
            'price_per_person' => 1550,
            'deposit_amount' => 15000,
            'photo' => 'assets/images/venue_13.jpg',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Соң-Көл Сарай',
            'name_kg' => 'Соң-Көл Сарай',
            'description_ru' => 'Уютный современный зал в Кочкорке для свадеб, юбилеев и тушоо кесүү с удобной парковкой.',
            'description_kg' => 'Кочкордогу үйлөнүү той, юбилей жана тушоо кесүү үчүн ыңгайлуу унаа токтотуучу жайы бар заманбап зал.',
            'region' => 'Нарынская область',
            'city' => 'Кочкор',
            'district' => 'Кочкорский район',
            'address' => 'ул. Раззакова, 29',
            'phone' => '+996 (552) 64-80-12',
            'instagram' => '@sonkol_saray_naryn',
            'website' => 'https://sonkolsaray.kg',
            'opened_year' => 2022,
            'capacity_min' => 70,
            'capacity_max' => 260,
            'price_per_person' => 1450,
            'deposit_amount' => 0,
            'photo' => 'assets/images/venue_14.jpg',
            'rating' => 5,
        ],
    ];

    $insVenue = $pdo->prepare("
        INSERT INTO venues (
            category_id, owner_id, name_ru, name_kg, description_ru, description_kg,
            region, city, district, address, phone, instagram, website, opened_year,
            capacity_min, capacity_max, price_per_person, deposit_amount, status
        ) VALUES (
            :category_id, :owner_id, :name_ru, :name_kg, :description_ru, :description_kg,
            :region, :city, :district, :address, :phone, :instagram, :website, :opened_year,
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
            ':region' => $v['region'],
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
    $config = require __DIR__ . '/../config/database.php';$dbPath = __DIR__ . '/../' . ltrim((string) ($config['sqlite_path'] ?? 'storage/database.sqlite'), '/');$pdo = new PDO('sqlite:' . $dbPath);$pdo->exec('DELETE FROM reviews; DELETE FROM venue_photos; DELETE FROM venues;');
    $added = seedBishkekVenues($pdo);
    $total = (int)$pdo->query('SELECT COUNT(*) FROM venues')->fetchColumn();
    echo "База обновлена! Загружено залов: {$total}\n";
}
