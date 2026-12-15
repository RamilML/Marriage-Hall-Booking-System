<?php
$lang = $currentLang ?? 'ru';

$fallbackPhotos = [
    $url('/assets/images/venue_1.jpg'),
    $url('/assets/images/venue_2.jpg'),
    $url('/assets/images/venue_3.jpg'),
    $url('/assets/images/venue_4.jpg'),
    $url('/assets/images/venue_5.jpg'),
];

$geoData = $geography ?? [];
$regionList = $regions ?? array_keys($geoData);
$cityList = $cities ?? ($locations ?? []);
$districtList = $districts ?? [];

$occasions = [
    ['icon' => '💍', 'ru' => 'Свадьба', 'kg' => 'Үйлөнүү той'],
    ['icon' => '🌸', 'ru' => 'Кыз узатуу', 'kg' => 'Кыз узатуу'],
    ['icon' => '👶', 'ru' => 'Бешик той', 'kg' => 'Бешик той'],
    ['icon' => '🎀', 'ru' => 'Тушоо кесүү', 'kg' => 'Тушоо кесүү'],
    ['icon' => '🎂', 'ru' => 'Юбилей', 'kg' => 'Юбилей'],
    ['icon' => '🥂', 'ru' => 'Корпоратив', 'kg' => 'Корпоратив'],
];

$highlights = $lang === 'kg'
    ? [
        ['icon' => '🏛️', 'title' => 'Текшерилген залдар', 'desc' => 'Кыргызстан боюнча мыкты тойканалар жана ресторандар'],
        ['icon' => '💎', 'title' => 'Ачык баалар', 'desc' => 'Бир конокко болгон баа жана депозит шарттары так көрсөтүлгөн'],
        ['icon' => '📅', 'title' => 'Онлайн брондоо', 'desc' => 'Бош күндөрдү текшерип, 2 мүнөттө өтүнмө калтырыңыз'],
    ]
    : [
        ['icon' => '🏛️', 'title' => 'Проверенные залы', 'desc' => 'Лучшие банкетные залы и рестораны Кыргызстана с реальными фото'],
        ['icon' => '💎', 'title' => 'Прозрачные цены', 'desc' => 'Честная стоимость за гостя и понятные условия депозита без скрытых доплат'],
        ['icon' => '📅', 'title' => 'Быстрая онлайн-бронь', 'desc' => 'Проверяйте свободные даты в календаре и бронируйте зал за пару кликов'],
    ];
?>

<section style="position: relative; background: #3b0d12 url('<?= $e($url('/assets/images/hero.jpg?v=13')) ?>') center/cover no-repeat; border-radius: 22px; overflow: hidden; box-shadow: 0 20px 44px rgba(64, 14, 20, 0.22); min-height: 400px; display: flex; align-items: center;">
    <div style="position: absolute; inset: 0; background: linear-gradient(135deg, rgba(45, 10, 15, 0.76) 0%, rgba(127, 29, 34, 0.58) 55%, rgba(20, 12, 14, 0.76) 100%);"></div>
    <div style="position: relative; z-index: 1; max-width: 960px; margin: 0 auto; padding: 3.5rem 1.75rem; text-align: center; color: #fff;">
        <div style="display:inline-flex; align-items:center; gap:0.5rem; background:rgba(255,255,255,0.18); border:1px solid rgba(255,255,255,0.32); color:#fff; padding:0.4rem 1rem; border-radius:999px; font-size:0.88rem; font-weight:600; margin-bottom:1.1rem;">
            ✨ <?= $lang === 'kg' ? 'ТойЗал — Кыргызстандагы банкеттик залдарды онлайн брондоо платформасы' : 'ТойЗал — единая платформа поиска и бронирования банкетных залов' ?>
        </div>

        <h1 style="color: #fff; font-size: clamp(1.9rem, 4vw, 2.9rem); line-height: 1.18; margin: 0 0 1rem; text-shadow: 0 3px 16px rgba(0,0,0,0.35);">
            <?= $e($t('hero.title')) ?>
        </h1>
        <p style="color: rgba(255,255,255,0.95); font-size: 1.08rem; max-width: 680px; margin: 0 auto 1.75rem; line-height: 1.55;">
            <?= $e($t('hero.subtitle')) ?>
        </p>

        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 0.85rem;">
            <a href="<?= $e($url('/client/venues.php')) ?>" class="btn btn-primary" style="padding: 0.85rem 1.75rem; font-size: 1rem; font-weight: 700; border-radius: 12px;">
                <?= $e($t('catalog.view_all_btn')) ?>
            </a>
            <a href="#quick-search" class="btn btn-secondary" style="padding: 0.85rem 1.5rem; font-size: 1rem; font-weight: 600; border-radius: 12px; background: rgba(255,255,255,0.94); color: #5b1216;">
                🔍 <?= $lang === 'kg' ? 'Зал тандоо' : 'Подобрать зал по параметрам' ?>
            </a>
        </div>
    </div>
</section>

<section class="tz-section" style="padding-top: 2rem; padding-bottom: 0.75rem;">
    <div style="background: #fff; border: 1px solid #efe6e4; border-radius: 20px; padding: 1.75rem 2rem; box-shadow: 0 6px 20px rgba(127, 29, 34, 0.05);">
        <div style="display: flex; flex-wrap: wrap; gap: 1.5rem; align-items: center; justify-content: space-between; margin-bottom: 1.35rem;">
            <div style="max-width: 680px;">
                <span style="display: inline-block; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #8c2329; background: #fdf2f2; padding: 0.25rem 0.7rem; border-radius: 8px; margin-bottom: 0.5rem;">
                    <?= $lang === 'kg' ? 'Платформа жөнүндө' : 'О сервисе ТойЗал' ?>
                </span>
                <h2 style="font-size: 1.5rem; color: #2b181a; margin: 0 0 0.5rem;">
                    <?= $lang === 'kg' ? 'Салтанатыңыз үчүн идеалдуу тойкананы оңой табыңыз' : 'Удобный выбор и онлайн-бронирование банкетных залов по всему Кыргызстану' ?>
                </h2>
                <p style="color: #5f4d4f; font-size: 0.95rem; line-height: 1.55; margin: 0;">
                    <?= $lang === 'kg'
                        ? '«ТойЗал» — үйлөнүү той, кыз узатуу, бешик той жана юбилейлер үчүн ылайыктуу ресторандарды бир жерден салыштырууга жардам берген заманбап сервис. Облусту, шаарды, коноктордун санын жана бюджетиңизди тандап, бош күндөрдү онлайн брондоңуз.'
                        : '«ТойЗал» создан для тех, кто готовится к свадьбе, кыз узатуу, бешик тою, юбилею или корпоративу. Сравнивайте проверенные залы по областям и районам, смотрите реальную вместимость, меню на гостя и бронируйте свободную дату онлайн без лишних звонков.' ?>
                </p>
            </div>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <div style="text-align: center; background: #fdf8f7; padding: 0.85rem 1.15rem; border-radius: 14px; border: 1px solid #f2e4e2;">
                    <div style="font-size: 1.45rem; font-weight: 800; color: #7f1d22;">14+</div>
                    <div style="font-size: 0.8rem; color: #6b585a;"><?= $lang === 'kg' ? 'Мыкты залдар' : 'Проверенных залов' ?></div>
                </div>
                <div style="text-align: center; background: #fdf8f7; padding: 0.85rem 1.15rem; border-radius: 14px; border: 1px solid #f2e4e2;">
                    <div style="font-size: 1.45rem; font-weight: 800; color: #7f1d22;">9</div>
                    <div style="font-size: 0.8rem; color: #6b585a;"><?= $lang === 'kg' ? 'Облус жана шаар' : 'Регионов КР' ?></div>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
            <?php foreach ($highlights as $hl): ?>
                <div style="background: #fcf9f8; border: 1px solid #f1e7e5; border-radius: 14px; padding: 1.05rem 1.15rem; display: flex; gap: 0.85rem; align-items: flex-start;">
                    <div style="font-size: 1.5rem; line-height: 1; background: #fff; padding: 0.55rem; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);"><?= $hl['icon'] ?></div>
                    <div>
                        <div style="font-weight: 700; color: #2b181a; margin-bottom: 0.2rem; font-size: 0.96rem;"><?= $e($hl['title']) ?></div>
                        <div style="color: #6b585a; font-size: 0.85rem; line-height: 1.4;"><?= $e($hl['desc']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="quick-search" class="tz-section" style="padding-top: 1rem; padding-bottom: 0.5rem;">
    <div style="background: linear-gradient(135deg, #6b161b 0%, #8c2127 100%); border-radius: 20px; padding: 1.5rem; box-shadow: 0 12px 28px rgba(107, 22, 27, 0.16);">
        <div style="color: #fff; font-weight: 700; font-size: 1.15rem; margin-bottom: 0.85rem; display: flex; align-items: center; gap: 0.5rem;">
            📍 <?= $lang === 'kg' ? 'Облус, шаар жана район боюнча тез издөө' : 'Быстрый подбор зала по области, городу и району' ?>
        </div>

        <form class="tz-search-bar" method="get" action="<?= $e($url('/client/venues.php')) ?>" style="grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.75rem; background: #fff; padding: 0.85rem; border-radius: 14px;">
            <div class="tz-search-field">
                <label for="hero-region"><?= $lang === 'kg' ? 'Облус' : 'Область' ?></label>
                <select id="hero-region" name="region">
                    <option value=""><?= $lang === 'kg' ? 'Бардык облустар' : 'Все области' ?></option>
                    <?php foreach ($regionList as $regItem): ?>
                        <option value="<?= $e($regItem) ?>"><?= $e($regItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tz-search-field">
                <label for="hero-city"><?= $lang === 'kg' ? 'Шаар' : 'Город' ?></label>
                <select id="hero-city" name="city">
                    <option value=""><?= $lang === 'kg' ? 'Бардык шаарлар' : 'Все города' ?></option>
                    <?php foreach ($cityList as $cityItem): ?>
                        <option value="<?= $e($cityItem) ?>"><?= $e($cityItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tz-search-field">
                <label for="hero-district"><?= $lang === 'kg' ? 'Район' : 'Район' ?></label>
                <select id="hero-district" name="district">
                    <option value=""><?= $lang === 'kg' ? 'Бардык райондор' : 'Все районы' ?></option>
                    <?php foreach ($districtList as $distItem): ?>
                        <option value="<?= $e($distItem) ?>"><?= $e($distItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tz-search-field">
                <label for="hero-cap"><?= $e($t('catalog.capacity_label')) ?></label>
                <select id="hero-cap" name="capacity">
                    <option value="0"><?= $e($t('catalog.capacity_any')) ?></option>
                    <option value="100"><?= $e($t('catalog.capacity_100')) ?></option>
                    <option value="200"><?= $e($t('catalog.capacity_200')) ?></option>
                    <option value="300"><?= $e($t('catalog.capacity_300')) ?></option>
                    <option value="500"><?= $e($t('catalog.capacity_500')) ?></option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary tz-search-btn" style="min-height: 48px; font-weight: 700;"><?= $e($t('hero.cta')) ?></button>
        </form>
    </div>
</section>

<section class="tz-section">
    <div class="tz-section-head">
        <div>
            <h2 class="tz-section-title"><?= $lang === 'kg' ? 'Ар кандай салтанат үчүн' : 'Для любого торжества' ?></h2>
            <p class="tz-section-sub"><?= $lang === 'kg' ? 'Иш-чараңыздын түрүн тандап, ылайыктуу залды көрүңүз' : 'Выберите формат мероприятия и перейдите к подходящим залам' ?></p>
        </div>
    </div>

    <div class="tz-occasion-grid">
        <?php foreach ($occasions as $occ): ?>
            <a class="tz-occasion-card" href="<?= $e($url('/client/venues.php')) ?>">
                <span class="tz-occasion-icon"><?= $occ['icon'] ?></span>
                <span class="tz-occasion-name"><?= $e($lang === 'kg' ? $occ['kg'] : $occ['ru']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="tz-section">
    <div class="tz-section-head">
        <div>
            <h2 class="tz-section-title"><?= $e($t('home.approved_venues')) ?></h2>
            <p class="tz-section-sub"><?= $e($t('home.approved_subtitle')) ?></p>
        </div>
        <a class="btn btn-secondary" href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('catalog.view_all_btn')) ?></a>
    </div>

    <?php if (empty($venues)): ?>
        <div class="card">
            <p><?= $e($t('home.no_venues')) ?></p>
        </div>
    <?php else: ?>
        <div class="tz-venues-grid">
            <?php foreach ($venues as $idx => $v): ?>
                <?php
                $vName = ($lang === 'kg' && !empty($v['name_kg'])) ? $v['name_kg'] : $v['name_ru'];
                $vCat = ($lang === 'kg' && !empty($v['category_name_kg'])) ? $v['category_name_kg'] : ($v['category_name_ru'] ?? '');
                $isVerified = ($v['status'] ?? '') === 'approved';
                $hasDeposit = (float) ($v['deposit_amount'] ?? 0) > 0;
                $photoSrc = !empty($v['main_photo'])
                    ? $url('/' . ltrim((string) $v['main_photo'], '/')) . '?v=13'
                    : $fallbackPhotos[$idx % count($fallbackPhotos)];
                ?>
                <article class="tz-venue-card">
                    <div class="tz-venue-media">
                        <img src="<?= $e($photoSrc) ?>" alt="<?= $e($vName) ?>" loading="lazy">
                        <div class="tz-venue-badges">
                            <?php if ($isVerified): ?>
                                <span class="tz-badge tz-badge-verified">✓ <?= $e($t('catalog.badge_verified')) ?></span>
                            <?php endif; ?>
                            <?php if (!$hasDeposit): ?>
                                <span class="tz-badge tz-badge-deposit"><?= $e($t('catalog.badge_no_deposit')) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tz-venue-body">
                        <div class="tz-venue-top-row">
                            <span class="tz-venue-cat"><?= $e($vCat) ?></span>
                            <?php if (!empty($v['avg_rating'])): ?>
                                <span class="tz-venue-rating">⭐ <?= number_format((float) $v['avg_rating'], 1) ?> (<?= (int) $v['reviews_count'] ?>)</span>
                            <?php endif; ?>
                        </div>

                        <h3 class="tz-venue-title"><?= $e($vName) ?></h3>

                        <div class="tz-venue-meta">
                            <div>📍 <?= $e($v['city']) ?><?= !empty($v['district']) ? ', ' . $e($v['district']) : '' ?> — <?= $e($v['address']) ?></div>
                            <div>👥 <?= $e($t('home.capacity')) ?>: <?= (int) $v['capacity_min'] ?>–<?= (int) $v['capacity_max'] ?> <?= $e($t('common.guests_short')) ?></div>
                        </div>

                        <div class="tz-venue-footer">
                            <div>
                                <span class="tz-venue-price-label"><?= $e($t('home.from_price')) ?></span>
                                <span class="tz-venue-price-val"><?= number_format((float) $v['price_per_person'], 0, '.', ' ') ?> <?= $e($t('common.currency')) ?></span>
                            </div>
                            <div class="tz-venue-actions">
                                <a class="btn btn-secondary btn-sm" href="<?= $e($url('/client/venue_detail.php?id=' . (int) $v['id'])) ?>"><?= $e($t('common.details')) ?></a>
                                <a class="btn btn-primary btn-sm" href="<?= $e($url('/booking/calendar.php?venue_id=' . (int) $v['id'])) ?>"><?= $e($t('catalog.book_btn')) ?></a>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="tz-cta-banner" style="background: linear-gradient(135deg, #6b161b 0%, #99242b 100%); border-radius: 20px; box-shadow: 0 14px 30px rgba(127, 29, 34, 0.18);">
    <h2><?= $lang === 'kg' ? 'Майрамыңыз унутулгус болсун!' : 'Пусть ваш праздник станет незабываемым!' ?></h2>
    <p><?= $lang === 'kg' ? 'Бардык текшерилген ресторандарды салыштырып, онлайн брондоңуз' : 'Сравните лучшие банкетные залы и забронируйте свободную дату онлайн' ?></p>
    <a class="tz-cta-btn" href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('catalog.view_all_btn')) ?></a>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const geo = <?= json_encode($geoData, JSON_UNESCAPED_UNICODE) ?>;
    const regionSel = document.getElementById('hero-region');
    const citySel = document.getElementById('hero-city');
    const distSel = document.getElementById('hero-district');
    if (!regionSel || !citySel || !distSel) return;

    const allCities = <?= json_encode($cityList, JSON_UNESCAPED_UNICODE) ?>;
    const allDistricts = <?= json_encode($districtList, JSON_UNESCAPED_UNICODE) ?>;
    const allCitiesLabel = <?= json_encode($lang === 'kg' ? 'Бардык шаарлар' : 'Все города', JSON_UNESCAPED_UNICODE) ?>;
    const allDistLabel = <?= json_encode($lang === 'kg' ? 'Бардык райондор' : 'Все районы', JSON_UNESCAPED_UNICODE) ?>;

    function rebuildSelect(sel, items, placeholder, keepValue = '') {
        sel.innerHTML = `<option value="">${placeholder}</option>` +
            items.map(item => `<option value="${item}">${item}</option>`).join('');
        if (keepValue && items.includes(keepValue)) {
            sel.value = keepValue;
        }
    }

    regionSel.addEventListener('change', () => {
        const reg = regionSel.value;
        if (!reg || !geo[reg]) {
            rebuildSelect(citySel, allCities, allCitiesLabel);
            rebuildSelect(distSel, allDistricts, allDistLabel);
            return;
        }
        rebuildSelect(citySel, geo[reg].cities || [], allCitiesLabel);
        rebuildSelect(distSel, geo[reg].districts || [], allDistLabel);
    });

    citySel.addEventListener('change', () => {
        const reg = regionSel.value;
        const city = citySel.value;
        if (!city) {
            if (reg && geo[reg]) {
                rebuildSelect(distSel, geo[reg].districts || [], allDistLabel);
            } else {
                rebuildSelect(distSel, allDistricts, allDistLabel);
            }
            return;
        }
        for (const [rName, rObj] of Object.entries(geo)) {
            if ((rObj.cities || []).includes(city)) {
                regionSel.value = rName;
                rebuildSelect(citySel, rObj.cities || [], allCitiesLabel, city);
                const dList = (rObj.city_districts && rObj.city_districts[city]) ? rObj.city_districts[city] : (rObj.districts || []);
                rebuildSelect(distSel, dList, allDistLabel);
                break;
            }
        }
    });
});
</script>