<?php
require_once dirname(__DIR__, 2) . '/includes/icons.php';

$lang = $currentLang ?? 'ru';
$projectRoot = dirname(__DIR__, 2);

$vName = ($lang === 'kg' && !empty($venue['name_kg'])) ? $venue['name_kg'] : $venue['name_ru'];
$vDesc = ($lang === 'kg' && !empty($venue['description_kg'])) ? $venue['description_kg'] : ($venue['description_ru'] ?? '');
$vCat = ($lang === 'kg' && !empty($venue['category_name_kg'])) ? $venue['category_name_kg'] : ($venue['category_name_ru'] ?? '');
$isVerified = ($venue['status'] ?? '') === 'approved';
$depAmount = (float) ($venue['deposit_amount'] ?? 0);
$pricePerPerson = (float) ($venue['price_per_person'] ?? 0);
$openedYear = $venue['opened_year'] ?? null;
$mapQuery = urlencode(trim(($venue['city'] ?? 'Бишкек') . ' ' . ($venue['address'] ?? '') . ' ' . $vName));
$money = static fn(float $n): string => number_format($n, 0, '.', ' ');

// Только фото, файлы которых действительно есть на диске
$photos = [];
foreach (($venue['photos'] ?? []) as $p) {
    $path = ltrim((string) ($p['file_path'] ?? ''), '/');
    if ($path !== '' && !str_contains($path, '..') && is_file($projectRoot . '/' . $path)) {
        $photos[] = $url('/' . $path);
    }
}
if ($photos === []) {
    $photos[] = $url('/assets/images/venue_' . [5, 4, 8, 2, 9, 14, 13, 10][(int) $venue['id'] % 8] . '.jpg');
}

$capMin = (int) $venue['capacity_min'];
$capMax = (int) $venue['capacity_max'];
?>

<nav class="crumbs" aria-label="breadcrumb">
    <a href="<?= $e($url('/')) ?>"><?= $e($t('nav.home')) ?></a>
    <span aria-hidden="true">/</span>
    <a href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('nav.venues')) ?></a>
    <span aria-hidden="true">/</span>
    <span><?= $e($vName) ?></span>
</nav>

<div class="detail-grid">
    <div class="detail-main">
        <section class="card detail-gallery">
            <div class="gallery-main">
                <img id="main-venue-photo" src="<?= $e($photos[0]) ?>" alt="<?= $e($vName) ?>">
            </div>
            <?php if (count($photos) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($photos as $idx => $src): ?>
                        <button type="button" class="gallery-thumb<?= $idx === 0 ? ' active' : '' ?>" data-src="<?= $e($src) ?>" aria-label="<?= $e($vName) ?> — <?= $idx + 1 ?>">
                            <img src="<?= $e($src) ?>" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2 class="card-title"><?= $e($t('venue.about_title')) ?></h2>
            <p class="detail-text"><?= $vDesc !== '' ? nl2br($e($vDesc)) : $e($vName) ?></p>
        </section>

        <section class="card">
            <h2 class="card-title"><?= $e($t('venue.specs_title')) ?></h2>
            <table class="specs-table">
                <tr>
                    <td><?= $e($t('venue.city_district')) ?></td>
                    <td><?= $e($venue['city']) ?><?= !empty($venue['district']) ? ', ' . $e($venue['district']) : '' ?></td>
                </tr>
                <tr>
                    <td><?= $e($t('venue.address')) ?></td>
                    <td><?= $e($venue['address']) ?></td>
                </tr>
                <tr>
                    <td><?= $e($t('venue.capacity_range')) ?></td>
                    <td><?= $e($t('venue.capacity_value', ['min' => $capMin, 'max' => $capMax])) ?></td>
                </tr>
                <?php if (!empty($openedYear)): ?>
                    <tr>
                        <td><?= $e($t('venue.opened_year')) ?></td>
                        <td><?= (int) $openedYear ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td><?= $e($t('venue.price_person')) ?></td>
                    <td><?= $money($pricePerPerson) ?> <?= $e($t('common.currency')) ?></td>
                </tr>
                <tr>
                    <td><?= $e($t('venue.deposit_terms')) ?></td>
                    <td>
                        <?php if ($depAmount > 0): ?>
                            <?= $e($t('venue.deposit_required', ['amount' => $money($depAmount)])) ?>
                        <?php else: ?>
                            <span class="text-success"><?= $e($t('venue.deposit_not_required')) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </section>

        <section class="card">
            <h2 class="card-title"><?= $e($t('venue.map_title')) ?></h2>
            <div class="detail-map">
                <?= tz_icon('pin', 'detail-map-pin') ?>
                <div>
                    <div class="fw-600"><?= $e($venue['city']) ?>, <?= $e($venue['address']) ?></div>
                    <?php if (!empty($venue['district'])): ?>
                        <div class="text-muted text-sm"><?= $e($venue['district']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="row-actions">
                <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener" href="https://2gis.kg/bishkek/search/<?= $e($mapQuery) ?>">2ГИС ↗</a>
                <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?= $e($mapQuery) ?>">Google Maps ↗</a>
            </div>
        </section>
    </div>

    <aside class="detail-side">
        <section class="card detail-summary">
            <?php if ($vCat !== ''): ?>
                <span class="detail-cat"><?= $e($vCat) ?></span>
            <?php endif; ?>
            <h1 class="detail-title"><?= $e($vName) ?></h1>

            <div class="detail-badges">
                <?php if ($isVerified): ?>
                    <span class="badge badge-approved">✓ <?= $e($t('catalog.badge_verified')) ?></span>
                <?php endif; ?>
                <?php if (!empty($venue['avg_rating'])): ?>
                    <a class="badge badge-pending" href="<?= $e($url('/client/reviews.php?venue_id=' . (int) $venue['id'])) ?>">
                        ★ <?= number_format((float) $venue['avg_rating'], 1) ?> (<?= (int) $venue['reviews_count'] ?>)
                    </a>
                <?php endif; ?>
            </div>

            <ul class="detail-facts">
                <li><?= tz_icon('pin') ?><span><?= $e($venue['city']) ?><?= !empty($venue['district']) ? ', ' . $e($venue['district']) : '' ?></span></li>
                <li><?= tz_icon('guests') ?><span><?= $e($t('venue.capacity_value', ['min' => $capMin, 'max' => $capMax])) ?></span></li>
            </ul>

            <div class="detail-price">
                <span class="detail-price-label"><?= $e($t('home.from_price')) ?></span>
                <span class="detail-price-value"><?= $money($pricePerPerson) ?> <?= $e($t('common.currency')) ?></span>
                <span class="detail-price-unit">/ <?= $lang === 'kg' ? 'киши' : 'чел.' ?></span>
            </div>

            <a class="btn btn-primary btn-block" href="<?= $e($url('/booking/calendar.php?venue_id=' . (int) $venue['id'])) ?>">
                <?= tz_icon('calendar') ?> <?= $e($t('catalog.book_btn')) ?>
            </a>

            <div class="calc-box" data-price="<?= $e((string) $pricePerPerson) ?>" data-currency="<?= $e($t('common.currency')) ?>">
                <h3 class="calc-title"><?= $e($t('venue.calc_title')) ?></h3>
                <label class="form-label" for="calc-guests-input">
                    <?= $e($t('venue.calc_guests')) ?> (<?= $capMin ?>–<?= $capMax ?>)
                </label>
                <input
                    id="calc-guests-input"
                    class="form-control"
                    type="number"
                    min="<?= $capMin ?>"
                    max="<?= $capMax ?>"
                    value="<?= min($capMax, max($capMin, 150)) ?>"
                >
                <div class="calc-total-label"><?= $e($t('venue.calc_total')) ?></div>
                <div class="calc-total" id="calc-total-output">
                    <?= $money($pricePerPerson * min($capMax, max($capMin, 150))) ?> <?= $e($t('common.currency')) ?>
                </div>
                <small class="text-muted"><?= $e($t('venue.calc_note')) ?></small>
            </div>
        </section>

        <section class="card">
            <h3 class="card-title"><?= $e($t('venue.contacts_title')) ?></h3>
            <ul class="detail-contacts">
                <?php if (!empty($venue['phone'])): ?>
                    <li><span class="text-muted"><?= $e($t('venue.phone')) ?></span><a href="tel:<?= $e($venue['phone']) ?>"><?= $e($venue['phone']) ?></a></li>
                <?php endif; ?>
                <?php if (!empty($venue['instagram'])): ?>
                    <?php $igHandle = ltrim((string) $venue['instagram'], '@/'); ?>
                    <li><span class="text-muted"><?= $e($t('venue.instagram')) ?></span><a target="_blank" rel="noopener" href="https://instagram.com/<?= $e($igHandle) ?>">@<?= $e($igHandle) ?></a></li>
                <?php endif; ?>
                <?php if (!empty($venue['website'])): ?>
                    <li><span class="text-muted"><?= $e($t('venue.website')) ?></span><a target="_blank" rel="noopener" href="<?= $e($venue['website']) ?>"><?= $e($venue['website']) ?></a></li>
                <?php endif; ?>
                <li><a href="<?= $e($url('/client/reviews.php?venue_id=' . (int) $venue['id'])) ?>"><?= $e($t('home.view_reviews')) ?> →</a></li>
            </ul>
        </section>
    </aside>
</div>

<script src="<?= $e($url('/assets/js/venue-detail.js')) ?>" defer></script>
