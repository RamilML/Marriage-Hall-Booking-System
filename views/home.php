<?php
require_once dirname(__DIR__) . '/includes/icons.php';

$lang = $currentLang ?? 'ru';
$geoData = $geography ?? [];
$cityList = $cities ?? ($locations ?? []);
$today = (new DateTimeImmutable('today'))->format('Y-m-d');

// Запасные фото для залов без загруженных снимков (по кругу, чтобы карточки не повторялись подряд)
$fallbackPhotos = [5, 4, 8, 2, 9, 14, 13, 10];

$occasions = [
    ['icon' => 'wedding', 'key' => 'home.occ_wedding'],
    ['icon' => 'kyz_uzatuu', 'key' => 'home.occ_kyz_uzatuu'],
    ['icon' => 'beshik', 'key' => 'home.occ_beshik'],
    ['icon' => 'tushoo', 'key' => 'home.occ_tushoo'],
    ['icon' => 'sunnot', 'key' => 'home.occ_sunnot'],
    ['icon' => 'jubilee', 'key' => 'home.occ_jubilee'],
    ['icon' => 'other', 'key' => 'home.occ_other'],
];

$guestOptions = [
    0 => $t('home.search_guests_any'),
    100 => $t('catalog.capacity_100'),
    200 => $t('catalog.capacity_200'),
    300 => $t('catalog.capacity_300'),
    500 => $t('catalog.capacity_500'),
];

// «1 отзыв / 2 отзыва / 5 отзывов» (в кыргызском форма одна)
$reviewsLabel = static function (int $n) use ($t): string {
    $mod10 = $n % 10;
    $mod100 = $n % 100;
    if ($mod10 === 1 && $mod100 !== 11) {
        $key = 'home.reviews_one';
    } elseif ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
        $key = 'home.reviews_few';
    } else {
        $key = 'home.reviews_many';
    }
    return $t($key, ['count' => $n]);
};

$popular = array_slice($venues ?? [], 0, 6);
?>

<!-- Баннер с поиском -->
<section class="home-hero home-bleed">
    <span class="home-hero-photo" aria-hidden="true"></span>
    <span class="home-hero-mountains" aria-hidden="true"></span>
    <span class="home-hero-ornament" aria-hidden="true"></span>
    <div class="home-hero-inner">
        <h1 class="home-hero-title"><?= $e($t('home.hero_title')) ?></h1>
        <p class="home-hero-subtitle"><?= $e($t('home.hero_subtitle')) ?></p>
        <div class="tz-divider" aria-hidden="true"><?= tz_icon('logo', 'tz-divider-mark') ?></div>

        <form class="home-search" method="get" action="<?= $e($url('/client/venues.php')) ?>" aria-label="<?= $e($t('home.search_aria')) ?>">
            <label class="home-search-field">
                <?= tz_icon('calendar', 'home-search-icon') ?>
                <span class="home-search-text">
                    <span class="home-search-label"><?= $e($t('home.search_date')) ?></span>
                    <input type="date" name="date" min="<?= $e($today) ?>">
                </span>
            </label>

            <label class="home-search-field">
                <?= tz_icon('guests', 'home-search-icon') ?>
                <span class="home-search-text">
                    <span class="home-search-label"><?= $e($t('home.search_guests')) ?></span>
                    <select name="capacity">
                        <?php foreach ($guestOptions as $value => $label): ?>
                            <option value="<?= (int) $value ?>"><?= $e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </span>
            </label>

            <label class="home-search-field">
                <?= tz_icon('pin', 'home-search-icon') ?>
                <span class="home-search-text">
                    <span class="home-search-label"><?= $e($t('home.search_city')) ?></span>
                    <select name="city">
                        <option value=""><?= $e($t('home.search_city_any')) ?></option>
                        <?php if ($geoData !== []): ?>
                            <?php foreach ($geoData as $regionName => $regionData): ?>
                                <optgroup label="<?= $e($regionName) ?>">
                                    <?php foreach (($regionData['cities'] ?? []) as $cityItem): ?>
                                        <option value="<?= $e($cityItem) ?>"><?= $e($cityItem) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php foreach ($cityList as $cityItem): ?>
                                <option value="<?= $e($cityItem) ?>"><?= $e($cityItem) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </span>
            </label>

            <button type="submit" class="home-search-btn">
                <?= tz_icon('search') ?>
                <span><?= $e($t('home.search_btn')) ?></span>
            </button>
        </form>
    </div>
</section>

<!-- Для любого торжества -->
<section class="home-section">
    <h2 class="home-heading home-heading-center"><span><?= $e($t('home.occasions_title')) ?></span></h2>
    <div class="home-occasions">
        <?php foreach ($occasions as $occ): ?>
            <a class="home-occasion" href="<?= $e($url('/client/venues.php')) ?>">
                <?= tz_icon($occ['icon'], 'home-occasion-icon') ?>
                <span><?= $e($t($occ['key'])) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Популярные залы -->
<section class="home-section">
    <div class="home-heading-row">
        <h2 class="home-heading home-heading-line"><span><?= $e($t('home.popular_title')) ?></span></h2>
        <a class="home-more" href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('home.all_venues')) ?> <?= tz_icon('arrow') ?></a>
    </div>

    <?php if ($popular === []): ?>
        <div class="card"><p><?= $e($t('home.no_venues')) ?></p></div>
    <?php else: ?>
        <div class="home-venues">
            <?php foreach ($popular as $idx => $v): ?>
                <?php
                $vid = (int) $v['id'];
                $vName = $localized($v, 'name');
                $detailUrl = $url('/client/venue_detail.php?id=' . $vid);
                $mainPhoto = ltrim((string) ($v['main_photo'] ?? ''), '/');
                $photoSrc = $mainPhoto !== '' && is_file(dirname(__DIR__) . '/' . $mainPhoto)
                    ? $url('/' . $mainPhoto)
                    : $url('/assets/images/venue_' . $fallbackPhotos[$idx % count($fallbackPhotos)] . '.jpg');
                $reviewsCount = (int) ($v['reviews_count'] ?? 0);
                $address = trim(implode(', ', array_filter([(string) ($v['city'] ?? ''), (string) ($v['address'] ?? '')])));
                ?>
                <article class="home-venue">
                    <a class="home-venue-photo" href="<?= $e($detailUrl) ?>" tabindex="-1">
                        <img src="<?= $e($photoSrc) ?>" alt="<?= $e($vName) ?>" loading="lazy">
                    </a>
                    <div class="home-venue-body">
                        <h3 class="home-venue-name"><a href="<?= $e($detailUrl) ?>"><?= $e($vName) ?></a></h3>
                        <div class="home-venue-rating">
                            <?php if ($reviewsCount > 0 && !empty($v['avg_rating'])): ?>
                                <?= tz_icon('star', 'home-star') ?>
                                <span><?= number_format((float) $v['avg_rating'], 1) ?></span>
                                <span class="home-venue-reviews">(<?= $e($reviewsLabel($reviewsCount)) ?>)</span>
                            <?php else: ?>
                                <span class="home-venue-reviews"><?= $e($t('home.no_reviews')) ?></span>
                            <?php endif; ?>
                        </div>
                        <ul class="home-venue-meta">
                            <li><?= tz_icon('guests') ?><?= $e($t('home.up_to_guests', ['count' => (int) ($v['capacity_max'] ?? 0)])) ?></li>
                            <li><?= tz_icon('pin') ?><?= $e($address) ?></li>
                        </ul>
                        <a class="home-venue-btn" href="<?= $e($detailUrl) ?>"><?= $e($t('common.details')) ?> <?= tz_icon('arrow') ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- О нас -->
<section class="home-section home-about" id="about">
    <div class="home-about-text">
        <span class="home-eyebrow"><?= $e($t('home.about_eyebrow')) ?></span>
        <h2 class="home-about-title"><?= $e($t('home.about_title')) ?></h2>
        <p><?= $e($t('home.about_p1')) ?></p>
        <p><?= $e($t('home.about_p2')) ?></p>
    </div>
    <ul class="home-features">
        <li>
            <?= tz_icon('pin', 'home-feature-icon') ?>
            <div><strong><?= $e($t('home.feature_geo_title')) ?></strong><span><?= $e($t('home.feature_geo_text')) ?></span></div>
        </li>
        <li>
            <?= tz_icon('calendar', 'home-feature-icon') ?>
            <div><strong><?= $e($t('home.feature_booking_title')) ?></strong><span><?= $e($t('home.feature_booking_text')) ?></span></div>
        </li>
        <li>
            <?= tz_icon('star', 'home-feature-icon') ?>
            <div><strong><?= $e($t('home.feature_reviews_title')) ?></strong><span><?= $e($t('home.feature_reviews_text')) ?></span></div>
        </li>
    </ul>
</section>

<!-- Бордовая полоса с горами -->
<section class="home-cta home-bleed">
    <h2 class="home-cta-title"><?= $e($t('home.cta_title')) ?></h2>
    <a class="home-cta-btn" href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('home.cta_btn')) ?> <?= tz_icon('arrow') ?></a>
</section>
