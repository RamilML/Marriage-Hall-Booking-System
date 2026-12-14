<?php
$lang = $currentLang ?? 'ru';

$fallbackPhotos = [
    'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1505236858219-8359eb29e329?auto=format&fit=crop&w=900&q=80',
];

$occasions = [
    ['icon' => '💍', 'ru' => 'Свадьба', 'kg' => 'Үйлөнүү той', 'q' => ''],
    ['icon' => '🌸', 'ru' => 'Кыз узатуу', 'kg' => 'Кыз узатуу', 'q' => ''],
    ['icon' => '👶', 'ru' => 'Бешик той', 'kg' => 'Бешик той', 'q' => ''],
    ['icon' => '🎀', 'ru' => 'Тушоо кесүү', 'kg' => 'Тушоо кесүү', 'q' => ''],
    ['icon' => '🎂', 'ru' => 'Юбилей', 'kg' => 'Юбилей', 'q' => ''],
    ['icon' => '🥂', 'ru' => 'Корпоратив', 'kg' => 'Корпоратив', 'q' => ''],
];
?>

<section class="tz-hero">
    <div class="tz-hero-bg"></div>
    <div class="tz-hero-content">
        <h1 class="tz-hero-title"><?= $e($t('hero.title')) ?></h1>
        <p class="tz-hero-subtitle"><?= $e($t('hero.subtitle')) ?></p>

        <form class="tz-search-bar" method="get" action="<?= $e($url('/client/venues.php')) ?>">
            <div class="tz-search-field">
                <label for="hero-city"><?= $e($t('catalog.city_label')) ?></label>
                <select id="hero-city" name="city">
                    <option value=""><?= $e($t('catalog.city_all')) ?></option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= $e($loc) ?>"><?= $e($loc) ?></option>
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

            <button type="submit" class="btn btn-primary tz-search-btn"><?= $e($t('hero.cta')) ?></button>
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
                    ? $url('/' . ltrim((string) $v['main_photo'], '/'))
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

<section class="tz-cta-banner">
    <h2><?= $lang === 'kg' ? 'Майрамыңыз унутулгус болсун!' : 'Пусть ваш праздник станет незабываемым!' ?></h2>
    <p><?= $lang === 'kg' ? 'Бардык текшерилген ресторандарды салыштырып, онлайн брондоңуз' : 'Сравните лучшие банкетные залы и забронируйте свободную дату онлайн' ?></p>
    <a class="tz-cta-btn" href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('catalog.view_all_btn')) ?></a>
</section>