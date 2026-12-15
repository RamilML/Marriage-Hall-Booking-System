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
?>

<!-- 1. Верхний баннер с реальным <img> банкетного зала -->
<section style="position: relative; border-radius: 22px; overflow: hidden; box-shadow: 0 18px 40px rgba(45, 10, 15, 0.20); margin-bottom: 2.25rem; background: #2b0c10;">
    <img src="<?= $e($url('/assets/images/hero.jpg?v=15')) ?>"
         alt="<?= $e($t('hero.title')) ?>"
         style="width: 100%; height: 230px; object-fit: cover; display: block; filter: brightness(0.52);">
    <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(25, 8, 12, 0.25) 0%, rgba(45, 10, 16, 0.72) 100%); display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 1.15rem 1.5rem; color: #fff;">
        <span style="display: inline-block; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.35); padding: 0.35rem 1rem; border-radius: 999px; font-size: 0.85rem; font-weight: 600; margin-bottom: 1rem;">
            ✨ <?= $lang === 'kg' ? 'ТойЗал — Кыргызстандагы банкеттик залдардын каталогу' : 'ТойЗал — каталог лучших банкетных залов Кыргызстана' ?>
        </span>
        <h1 style="color: #fff; font-size: clamp(1.9rem, 4vw, 2.85rem); font-weight: 800; line-height: 1.18; max-width: 780px; margin: 0 0 0.85rem; text-shadow: 0 2px 14px rgba(0,0,0,0.4);">
            <?= $e($t('hero.title')) ?>
        </h1>
        <p style="color: rgba(255,255,255,0.92); font-size: 1.05rem; max-width: 620px; margin: 0 0 0.95rem; line-height: 1.5;">
            <?= $e($t('hero.subtitle')) ?>
        </p>
        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 0.85rem;">
            <a href="<?= $e($url('/client/venues.php')) ?>" class="btn btn-primary" style="padding: 0.8rem 1.65rem; font-size: 0.98rem; font-weight: 700; border-radius: 12px;">
                <?= $e($t('catalog.view_all_btn')) ?>
            </a>
            <a href="#quick-search" class="btn btn-secondary" style="padding: 0.8rem 1.45rem; font-size: 0.98rem; font-weight: 600; border-radius: 12px; background: #fff; color: #5b1216;">
                🔍 <?= $lang === 'kg' ? 'Зал тандоо' : 'Подобрать зал' ?>
            </a>
        </div>
    </div>
</section>

<!-- 2. Редакционный блок о сайте в чистом журнальном стиле -->
<section style="max-width: 820px; margin: 0 auto 2.5rem; padding: 0 0.5rem;">
    <h2 style="color: #7f1d22; font-size: 1.45rem; font-weight: 700; margin: 0 0 1rem; letter-spacing: -0.01em;">
        <?= $lang === 'kg' ? 'Банкеттик залды тандоо — жаңы стандарт' : 'Выбор банкетного зала — новый стандарт' ?>
    </h2>

    <p style="color: #2c2526; font-size: 1.03rem; line-height: 1.72; margin: 0 0 1.15rem;">
        <?php if ($lang === 'kg'): ?>
            Салтанаттуу иш-чараны уюштуруу эң маанилүү кадамдан — ылайыктуу залды тандоодон башталат. Үйлөнүү той, кыз узатуу, бешик той же юбилей өткөрүүнү пландап жатасызбы — <strong>«ТойЗал»</strong> платформасы бүткүл Кыргызстан боюнча мыкты ресторандарды жана тойканаларды бир жерге чогултту. Биздин каталогдо <strong>ар бир залдын так сыйымдуулугу, бир конокко болгон баасы, депозит шарттары жана чыныгы сүрөттөрү</strong> ачык көрсөтүлгөн.
        <?php else: ?>
            Подготовка к важному торжеству начинается с главного выбора — идеального банкетного зала. Планируете ли вы пышную свадьбу, душевный кыз узатуу, бешик той или семейный юбилей, платформа <strong>«ТойЗал»</strong> объединяет лучшие рестораны и тойканы по всему Кыргызстану. В нашем каталоге собраны <strong>проверенные площадки с реальными фото, точной вместимостью и прозрачной стоимостью меню</strong>, которые помогают контролировать каждую деталь праздника.
        <?php endif; ?>
    </p>

    <p style="color: #2c2526; font-size: 1.03rem; line-height: 1.72; margin: 0;">
        <?php if ($lang === 'kg'): ?>
            Биздин тажрыйба боюнча, зал издөө көп убакытты жана телефон чалууларды талап кылат. Ошондуктан биз <strong>облус, шаар, район жана коноктордун саны боюнча акылдуу чыпкаларды</strong> түздүк: сиз бир нече секунданын ичинде бюджетиңизге туура келген залдарды салыштырып, бош күндү онлайн брондой аласыз.
        <?php else: ?>
            По нашему опыту, поиск подходящего зала часто отнимает недели на поездки и звонки администраторам. Именно поэтому мы создали <strong>удобный подбор по областям, городам и районам Кыргызстана</strong>: чтобы вы могли за пару минут сравнить залы по бюджету и количеству гостей, проверить свободные даты в календаре и оформить онлайн-бронь без лишних хлопот.
        <?php endif; ?>
    </p>
</section>

<!-- 3. Блок поиска (расположен ниже описания сайта) -->
<section id="quick-search" class="tz-section" style="padding-top: 0.25rem; padding-bottom: 1rem;">
    <div style="background: #fdf8f7; border: 1px solid #ead8d5; border-radius: 20px; padding: 1.5rem;">
        <div style="color: #5b1216; font-weight: 700; font-size: 1.1rem; margin-bottom: 0.9rem;">
            📍 <?= $lang === 'kg' ? 'Облус, шаар жана район боюнча тез издөө' : 'Быстрый подбор зала по области, городу и району' ?>
        </div>

        <form class="tz-search-bar" method="get" action="<?= $e($url('/client/venues.php')) ?>" style="grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.75rem; background: #fff; padding: 0.85rem; border-radius: 14px; box-shadow: 0 4px 16px rgba(127, 29, 34, 0.06);">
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
                    ? $url('/' . ltrim((string) $v['main_photo'], '/')) . '?v=15'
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