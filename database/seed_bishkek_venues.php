<?php

declare(strict_types=1);


function seedBishkekVenues(PDO $pdo): int
{
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Добавляем дополнительные колонки для карточки ресторана, если их ещё нет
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
            'category_id' => 3,
            'name_ru' => 'Royal Restaurant',
            'name_kg' => 'Royal Рестораны',
            'description_ru' => 'Роскошный ресторан премиум-класса в центре Бишкека с авторской кухней, хрустальными люстрами и VIP-ложами для свадеб и юбилеев.',
            'description_kg' => 'Бишкектин борборундагы премиум-класстагы ресторан. Автордук ашкана, кооз люстралар жана үйлөнүү тойлор үчүн VIP-залдар.',
            'city' => 'Бишкек',
            'district' => 'Первомайский район',
            'address' => 'ул. Киевская, 114/2',
            'phone' => '+996 (555) 71-10-10',
            'instagram' => '@royal_restaurant.kg',
            'website' => 'https://royal-bishkek.kg',
            'opened_year' => 2018,
            'capacity_min' => 80,
            'capacity_max' => 320,
            'price_per_person' => 2800,
            'deposit_amount' => 50000,
            'photo' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Банкетный зал «Алтын Арашан»',
            'name_kg' => '«Алтын Арашан» тойканасы',
            'description_ru' => 'Просторный светлый свадебный зал с высокими потолками, профессиональной акустикой, LED-экраном и удобной парковкой для гостей.',
            'description_kg' => 'Бийик шыптуу, заманбап жарык жана үн аппаратурасы, чоң унаа токтотуучу жайы бар кенен тойкана.',
            'city' => 'Бишкек',
            'district' => 'Октябрьский район',
            'address' => 'ул. Аалы Токомбаева, 21/4',
            'phone' => '+996 (700) 82-44-11',
            'instagram' => '@altyn_arashan_hall',
            'website' => 'https://altynarashan.kg',
            'opened_year' => 2020,
            'capacity_min' => 150,
            'capacity_max' => 550,
            'price_per_person' => 2300,
            'deposit_amount' => 40000,
            'photo' => 'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Bellagio Premium',
            'name_kg' => 'Bellagio Premium банкет комплекси',
            'description_ru' => 'Элегантный банкетный комплекс в европейском стиле с панорамными окнами, отдельной welcome-зоной и индивидуальным банкетным меню.',
            'description_kg' => 'Европа стилиндеги кооз банкет комплекси, панорамалык терезелери жана өзүнчө конок тосуу аймагы бар.',
            'city' => 'Бишкек',
            'district' => 'Октябрьский район',
            'address' => 'ул. Сухэ-Батора, 26',
            'phone' => '+996 (550) 90-12-34',
            'instagram' => '@bellagio_premium.kg',
            'website' => 'https://bellagio.kg',
            'opened_year' => 2021,
            'capacity_min' => 100,
            'capacity_max' => 400,
            'price_per_person' => 3100,
            'deposit_amount' => 60000,
            'photo' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Vavilon Event Hall',
            'name_kg' => 'Vavilon Event Hall',
            'description_ru' => 'Современная ивент-площадка для масштабных свадеб, кыз узатуу и корпоративных вечеров со сценическим светом и фотозоной.',
            'description_kg' => 'Чоң тойлор, кыз узатуу жана корпоративдик кечелер үчүн заманбап сахна жарыгы бар ивент-холл.',
            'city' => 'Бишкек',
            'district' => 'Ленинский район',
            'address' => 'пр. Чынгыза Айтматова, 93/1',
            'phone' => '+996 (777) 33-55-99',
            'instagram' => '@vavilon_eventhall',
            'website' => 'https://vavilonhall.kg',
            'opened_year' => 2022,
            'capacity_min' => 120,
            'capacity_max' => 500,
            'price_per_person' => 2500,
            'deposit_amount' => 0,
            'photo' => 'https://images.unsplash.com/photo-1505236858219-8359eb29e329?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Асман (Asman Banquet Hall)',
            'name_kg' => '«Асман» банкет залы',
            'description_ru' => 'Светлый панорамный зал с видом на горы, национальным и европейским меню и внимательным сервисом без скрытых доплат.',
            'description_kg' => 'Тоолорго караган панорамалык жарык зал, улуттук жана европалык даамдар, жогорку деңгээлдеги тейлөө.',
            'city' => 'Бишкек',
            'district' => 'Октябрьский район',
            'address' => 'ул. Байтик Баатыра, 17/2',
            'phone' => '+996 (702) 45-67-89',
            'instagram' => '@asman_banquet.kg',
            'website' => 'https://asmanhall.kg',
            'opened_year' => 2019,
            'capacity_min' => 100,
            'capacity_max' => 350,
            'price_per_person' => 2100,
            'deposit_amount' => 0,
            'photo' => 'https://images.unsplash.com/photo-1519225421980-715cb0215aed?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Versal (Версаль)',
            'name_kg' => '«Версаль» салтанат залы',
            'description_ru' => 'Классический дворцовый интерьер в бело-золотых тонах, просторный танцпол и комната невесты в подарок при заказе банкета.',
            'description_kg' => 'Ак-алтын түстөгү классикалык сарай интерьери, кенен бий аянтчасы жана колукту бөлмөсү белекке берилет.',
            'city' => 'Бишкек',
            'district' => 'Свердловский район',
            'address' => 'пр. Чуй, 42',
            'phone' => '+996 (551) 60-70-80',
            'instagram' => '@versal_bishkek',
            'website' => 'https://versal-kg.com',
            'opened_year' => 2017,
            'capacity_min' => 120,
            'capacity_max' => 420,
            'price_per_person' => 2400,
            'deposit_amount' => 35000,
            'photo' => 'https://images.unsplash.com/photo-1520854221256-17451cc331bf?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Diyar Banquet Hall',
            'name_kg' => 'Diyar Banquet Hall',
            'description_ru' => 'Уютный и стильный банкетный зал для свадеб, бешик той и юбилеев с гибкими условиями по напиткам и фруктам.',
            'description_kg' => 'Үйлөнүү той, бешик той жана юбилейлер үчүн ыңгайлуу, кооз банкет залы.',
            'city' => 'Бишкек',
            'district' => 'Ленинский район',
            'address' => 'ул. Льва Толстого, 108',
            'phone' => '+996 (705) 19-28-37',
            'instagram' => '@diyar_banquethall',
            'website' => 'https://diyarhall.kg',
            'opened_year' => 2021,
            'capacity_min' => 80,
            'capacity_max' => 280,
            'price_per_person' => 1950,
            'deposit_amount' => 25000,
            'photo' => 'https://images.unsplash.com/photo-1478146896981-b80fe463b330?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 1,
            'name_ru' => 'Салтанат Сарайы (Saltanat Palace)',
            'name_kg' => '«Салтанат Сарайы» тойканасы',
            'description_ru' => 'Величественный свадебный дворец с национальным колоритом, вместимостью до 650 гостей и собственной охраняемой парковкой.',
            'description_kg' => 'Улуттук колориттеги 650 конокко чейин баткан заңгыраган той сарайы жана күзөтүлгөн унаа токтотуучу жай.',
            'city' => 'Бишкек',
            'district' => 'Первомайский район',
            'address' => 'ул. Махатмы Ганди, 145',
            'phone' => '+996 (555) 88-00-22',
            'instagram' => '@saltanat_palace.kg',
            'website' => 'https://saltanatpalace.kg',
            'opened_year' => 2016,
            'capacity_min' => 200,
            'capacity_max' => 650,
            'price_per_person' => 2200,
            'deposit_amount' => 50000,
            'photo' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 2,
            'name_ru' => 'Этно-комплекс «Дасмия» (Хан-Тенири)',
            'name_kg' => '«Дасмия» этно-комплекси',
            'description_ru' => 'Легендарный банкетный комплекс в национальном стиле с кыргызской и европейской кухней, зелёной территорией и торжественной подачей блюд.',
            'description_kg' => 'Улуттук стилдеги атактуу банкет комплекси, кыргыз жана европа ашканасы, жашыл аймагы бар.',
            'city' => 'Бишкек',
            'district' => 'Свердловский район',
            'address' => 'ул. Анкара (Горького), 2',
            'phone' => '+996 (772) 54-32-10',
            'instagram' => '@dasmiya_bishkek',
            'website' => 'https://dasmiya.kg',
            'opened_year' => 2015,
            'capacity_min' => 100,
            'capacity_max' => 450,
            'price_per_person' => 2600,
            'deposit_amount' => 30000,
            'photo' => 'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=1000&q=80',
            'rating' => 5,
        ],
        [
            'category_id' => 3,
            'name_ru' => 'Ресторан «Консул» (Consul)',
            'name_kg' => '«Консул» рестораны',
            'description_ru' => 'Изысканный ресторан в центре города для камерных свадеб, юбилеев и деловых банкетов с безупречной сервировкой.',
            'description_kg' => 'Шаардын борборундагы чакан тойлор, юбилейлер жана салтанаттуу кечелер үчүн жогорку деңгээлдеги ресторан.',
            'city' => 'Бишкек',
            'district' => 'Первомайский район',
            'address' => 'ул. Орозбекова, 32',
            'phone' => '+996 (553) 99-11-44',
            'instagram' => '@consul_restaurant.kg',
            'website' => 'https://consul.kg',
            'opened_year' => 2018,
            'capacity_min' => 50,
            'capacity_max' => 180,
            'price_per_person' => 2900,
            'deposit_amount' => 0,
            'photo' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=1000&q=80',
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

        if ($insReview) { $insReview->execute([
            ':venue_id' => $venueId,
            ':user_id' => $ownerId,
            ':rating' => $v['rating'],
            ':comment_ru' => 'Прекрасный зал, отличная кухня и вежливый персонал!',
        ]); }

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
