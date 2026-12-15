<?php
require_once dirname(__DIR__, 2) . '/includes/icons.php';

$lang = $currentLang ?? 'ru';
$projectRoot = dirname(__DIR__, 2);

// Запасные фото для залов без загруженных снимков (как на главной)
$fallbackPhotos = array_map(static fn(int $n): string => $url('/assets/images/venue_' . $n . '.jpg'), [5, 4, 8, 2, 9, 14, 13, 10]);

$geoData = $geography ?? [];
$regionList = $regions ?? array_keys($geoData);
$selectedRegion = (string) ($filters['region'] ?? '');
$selectedCity = (string) ($filters['city'] ?? '');
$selectedDistrict = (string) ($filters['district'] ?? '');

if ($selectedRegion !== '' && isset($geoData[$selectedRegion])) {
    $cityList = $geoData[$selectedRegion]['cities'];
    if ($selectedCity !== '' && isset($geoData[$selectedRegion]['city_districts'][$selectedCity])) {
        $districtList = $geoData[$selectedRegion]['city_districts'][$selectedCity];
    } else {
        $districtList = $geoData[$selectedRegion]['districts'];
    }
} else {
    $cityList = $cities ?? ($locations ?? []);
    $districtList = $districts ?? [];
}

$labels = [
    'allRegions' => $lang === 'kg' ? 'Бардык облустар' : 'Все области',
    'allCities' => $lang === 'kg' ? 'Бардык шаарлар' : 'Все города',
    'allDistricts' => $lang === 'kg' ? 'Бардык райондор' : 'Все районы',
];

$money = static fn(float $n): string => number_format($n, 0, '.', ' ');

/** Данные зала → поля карточки (тот же формат собирает catalog.js из ответа API). */
$makeCard = static function (array $v, int $idx) use ($url, $t, $lang, $money, $fallbackPhotos, $projectRoot): array {
    $mainPhoto = ltrim((string) ($v['main_photo'] ?? ''), '/');
    $deposit = (float) ($v['deposit_amount'] ?? 0);
    $location = trim(implode(', ', array_filter([
        (string) ($v['region'] ?? ''),
        (string) ($v['city'] ?? ''),
        (string) ($v['district'] ?? ''),
    ])));
    if (!empty($v['address'])) {
        $location .= ($location !== '' ? ' — ' : '') . $v['address'];
    }

    return [
        'detail_url' => $url('/client/venue_detail.php?id=' . (int) $v['id']),
        'book_url' => $url('/booking/calendar.php?venue_id=' . (int) $v['id']),
        'photo' => $mainPhoto !== '' && is_file($projectRoot . '/' . $mainPhoto)
            ? $url('/' . $mainPhoto)
            : $fallbackPhotos[$idx % count($fallbackPhotos)],
        'name' => ($lang === 'kg' && !empty($v['name_kg'])) ? $v['name_kg'] : $v['name_ru'],
        'category' => ($lang === 'kg' && !empty($v['category_name_kg'])) ? $v['category_name_kg'] : ($v['category_name_ru'] ?? ''),
        'verified' => ($v['status'] ?? '') === 'approved',
        'deposit' => $deposit > 0 ? $t('catalog.badge_deposit', ['amount' => $money($deposit)]) : $t('catalog.badge_no_deposit'),
        'rating' => !empty($v['avg_rating'])
            ? number_format((float) $v['avg_rating'], 1) . ' (' . (int) ($v['reviews_count'] ?? 0) . ')'
            : null,
        'location' => $location,
        'capacity' => $t('home.capacity') . ': ' . (int) $v['capacity_min'] . '–' . (int) $v['capacity_max'] . ' ' . $t('common.guests_short'),
        'price' => $money((float) $v['price_per_person']) . ' ' . $t('common.currency'),
    ];
};

// Настройки для assets/js/catalog.js (данные, а не код — CSP их не блокирует)
$catalogData = [
    'geo' => $geoData,
    'cities' => $cities ?? [],
    'districts' => $districts ?? [],
    'fallbackPhotos' => $fallbackPhotos,
    'labels' => $labels + [
        'noDeposit' => $t('catalog.badge_no_deposit'),
        'depositTpl' => $t('catalog.badge_deposit'),
        'capacity' => $t('home.capacity'),
        'guests' => $t('common.guests_short'),
        'currency' => $t('common.currency'),
        'foundTpl' => $t('catalog.found_count'),
    ],
];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('catalog.title')) ?></h1>
        <p class="subtitle"><?= $e($t('catalog.subtitle')) ?></p>
    </div>
    <div class="catalog-count" id="catalog-count-label">
        <?= $e($t('catalog.found_count', ['count' => count($venues)])) ?>
    </div>
</div>

<section class="tz-filter-panel">
    <form id="catalog-filter-form" method="get" action="<?= $e($url('/client/venues.php')) ?>">
        <div class="tz-filter-row">
            <div class="tz-f-item tz-f-wide">
                <label for="f-q"><?= $e($t('catalog.search_label')) ?></label>
                <input id="f-q" type="text" name="q" value="<?= $e($filters['q'] ?? '') ?>" placeholder="<?= $e($t('catalog.search_placeholder')) ?>">
            </div>

            <div class="tz-f-item">
                <label for="f-date"><?= $e($t('catalog.date_label')) ?></label>
                <input id="f-date" type="date" name="date" min="<?= $e((new DateTimeImmutable('today'))->format('Y-m-d')) ?>" value="<?= $e($filters['date'] ?? '') ?>">
            </div>

            <div class="tz-f-item">
                <label for="f-capacity"><?= $e($t('catalog.capacity_label')) ?></label>
                <select id="f-capacity" name="capacity">
                    <?php $cap = (int) ($filters['capacity'] ?? 0); ?>
                    <option value="0" <?= $cap === 0 ? 'selected' : '' ?>><?= $e($t('catalog.capacity_any')) ?></option>
                    <option value="100" <?= $cap === 100 ? 'selected' : '' ?>><?= $e($t('catalog.capacity_100')) ?></option>
                    <option value="200" <?= $cap === 200 ? 'selected' : '' ?>><?= $e($t('catalog.capacity_200')) ?></option>
                    <option value="300" <?= $cap === 300 ? 'selected' : '' ?>><?= $e($t('catalog.capacity_300')) ?></option>
                    <option value="500" <?= $cap === 500 ? 'selected' : '' ?>><?= $e($t('catalog.capacity_500')) ?></option>
                </select>
            </div>

            <div class="tz-f-item">
                <label for="f-region"><?= $lang === 'kg' ? 'Облус' : 'Область' ?></label>
                <select id="f-region" name="region">
                    <option value=""><?= $e($labels['allRegions']) ?></option>
                    <?php foreach ($regionList as $regItem): ?>
                        <option value="<?= $e($regItem) ?>" <?= $selectedRegion === $regItem ? 'selected' : '' ?>><?= $e($regItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tz-f-item">
                <label for="f-city"><?= $lang === 'kg' ? 'Шаар' : 'Город' ?></label>
                <select id="f-city" name="city">
                    <option value=""><?= $e($labels['allCities']) ?></option>
                    <?php foreach ($cityList as $cityItem): ?>
                        <option value="<?= $e($cityItem) ?>" <?= $selectedCity === $cityItem ? 'selected' : '' ?>><?= $e($cityItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tz-f-item">
                <label for="f-district"><?= $lang === 'kg' ? 'Район' : 'Район' ?></label>
                <select id="f-district" name="district">
                    <option value=""><?= $e($labels['allDistricts']) ?></option>
                    <?php foreach ($districtList as $distItem): ?>
                        <option value="<?= $e($distItem) ?>" <?= $selectedDistrict === $distItem ? 'selected' : '' ?>><?= $e($distItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tz-f-item">
                <label for="f-price-min"><?= $e($t('catalog.price_min')) ?> / <?= $e($t('catalog.price_max')) ?></label>
                <div class="tz-price-pair">
                    <input id="f-price-min" type="number" name="price_min" min="0" step="100" placeholder="<?= $lang === 'kg' ? 'Баштап' : 'От' ?>" value="<?= !empty($filters['price_min']) ? (int) $filters['price_min'] : '' ?>">
                    <input type="number" name="price_max" min="0" step="100" placeholder="<?= $lang === 'kg' ? 'Чейин' : 'До' ?>" aria-label="<?= $e($t('catalog.price_max')) ?>" value="<?= !empty($filters['price_max']) ? (int) $filters['price_max'] : '' ?>">
                </div>
            </div>

            <div class="tz-f-item">
                <label for="f-deposit"><?= $e($t('catalog.deposit_label')) ?></label>
                <select id="f-deposit" name="deposit">
                    <?php $dep = (string) ($filters['deposit'] ?? ''); ?>
                    <option value="" <?= $dep === '' ? 'selected' : '' ?>><?= $e($t('catalog.deposit_all')) ?></option>
                    <option value="no" <?= $dep === 'no' ? 'selected' : '' ?>><?= $e($t('catalog.deposit_no')) ?></option>
                    <option value="yes" <?= $dep === 'yes' ? 'selected' : '' ?>><?= $e($t('catalog.deposit_yes')) ?></option>
                </select>
            </div>
        </div>

        <div class="tz-filter-bottom">
            <label class="tz-check-label">
                <input type="checkbox" name="verified" value="1" <?= !empty($filters['verified']) ? 'checked' : '' ?>>
                <span><?= $e($t('catalog.verified_only')) ?></span>
            </label>
            <div class="row-actions">
                <a href="<?= $e($url('/client/venues.php')) ?>" class="btn btn-secondary"><?= $e($t('catalog.reset_filters')) ?></a>
                <button type="submit" class="btn btn-primary"><?= tz_icon('search') ?> <?= $e($t('catalog.apply_filters')) ?></button>
            </div>
        </div>
    </form>
</section>

<section class="catalog-results">
    <div id="catalog-results" class="tz-venues-grid">
        <?php if (empty($venues)): ?>
            <div class="card catalog-empty span-all">
                <h3><?= $e($t('catalog.empty_title')) ?></h3>
                <p class="text-muted"><?= $e($t('catalog.empty_desc')) ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($venues as $idx => $v): ?>
                <?php $card = $makeCard($v, (int) $idx); include __DIR__ . '/_card.php'; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<template id="venue-card-template">
    <?php
    $card = [
        'detail_url' => '#', 'book_url' => '#', 'photo' => $fallbackPhotos[0], 'name' => '', 'category' => '',
        'verified' => false, 'deposit' => '', 'rating' => null, 'location' => '', 'capacity' => '', 'price' => '',
    ];
    include __DIR__ . '/_card.php';
    ?>
</template>

<template id="catalog-empty-template">
    <div class="card catalog-empty span-all">
        <h3><?= $e($t('catalog.empty_title')) ?></h3>
        <p class="text-muted"><?= $e($t('catalog.empty_desc')) ?></p>
    </div>
</template>

<script type="application/json" id="catalog-data"><?= json_encode($catalogData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= $e($url('/assets/js/catalog.js')) ?>" defer></script>
