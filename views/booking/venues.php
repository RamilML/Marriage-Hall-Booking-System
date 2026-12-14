<link rel="stylesheet" href="<?= $e($url('/assets/css/booking.css')) ?>">
<div class="toi-booking">
    <section class="toi-hero">
        <h1><?= $e($t('booking.hero_title')) ?></h1>
        <p><?= $e($t('booking.hero_subtitle')) ?></p>
        <div class="toi-divider"><span></span><i>◈</i><span></span></div>
    </section>

    <?php if (empty($venues)): ?>
        <div class="card">
            <p class="text-muted"><?= $e($t('home.no_venues')) ?></p>
        </div>
    <?php else: ?>
        <div class="toi-grid">
            <?php foreach ($venues as $v): ?>
                <?php
                $photo = trim((string) ($v['photo_path'] ?? ''));
                $hasPhoto = $photo !== ''
                    && !str_contains($photo, '..')
                    && is_file(rtrim((string) $basePath, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($photo, '/')));
                ?>
                <article class="toi-card">
                    <div class="toi-card-photo">
                        <?php if ($hasPhoto): ?>
                            <img src="<?= $e($url('/' . ltrim($photo, '/'))) ?>" alt="<?= $e($localized($v, 'name')) ?>" loading="lazy">
                        <?php endif; ?>
                    </div>
                    <div class="toi-card-body">
                        <h2 class="toi-card-title"><?= $e($localized($v, 'name')) ?></h2>
                        <p class="toi-meta"><?= $e($v['city'] ?? '') ?>, <?= $e($v['district'] ?? '') ?></p>
                        <p class="toi-meta"><?= $e($t('booking.capacity_hint', ['min' => (int) $v['capacity_min'], 'max' => (int) $v['capacity_max']])) ?></p>
                        <div class="toi-card-footer">
                            <span class="toi-price"><?= $e($t('booking.price_line', ['price' => number_format((float) $v['price_per_person'], 0, '.', ' ')])) ?></span>
                            <a class="toi-btn" href="<?= $e($url('/booking/calendar.php?venue_id=' . (int) $v['id'])) ?>"><?= $e($t('booking.open_calendar')) ?> →</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>