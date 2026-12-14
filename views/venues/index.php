<?php
$lang = $currentLang ?? 'ru';

$fallbackPhotos = [
    'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1505236858219-8359eb29e329?auto=format&fit=crop&w=900&q=80',
];
$selectedCat = (int) ($filters['category_id'] ?? 0);
?>

<div class="tz-section-head" style="margin-bottom:1.25rem;">
    <div>
        <h1 class="tz-section-title" style="font-size:1.85rem;"><?= $e($t('catalog.title')) ?></h1>
        <p class="tz-section-sub"><?= $e($t('catalog.subtitle')) ?></p>
    </div>
    <div id="catalog-count-label" style="font-weight:700; color:#7f1d22; font-size:0.95rem;">
        <?= $e($t('catalog.found_count', ['count' => count($venues)])) ?>
    </div>
</div>

<section class="tz-filter-panel">
    <form id="catalog-filter-form" method="get" action="<?= $e($url('/client/venues.php')) ?>">
        <input type="hidden" id="f-category-hidden" name="category_id" value="<?= $selectedCat ?>">

        <!-- Верхние кнопки-вкладки категорий (как в портфолио) -->
        <div class="tz-cat-tabs" role="tablist">
            <button type="button" class="tz-cat-tab<?= $selectedCat === 0 ? ' active' : '' ?>" data-cat="0">
                <?= $e($t('catalog.category_all')) ?>
            </button>
            <?php foreach ($categories as $cat): ?>
                <?php $catName = ($lang === 'kg' && !empty($cat['name_kg'])) ? $cat['name_kg'] : $cat['name_ru']; ?>
                <button type="button" class="tz-cat-tab<?= $selectedCat === (int) $cat['id'] ? ' active' : '' ?>" data-cat="<?= (int) $cat['id'] ?>">
                    <?= $e($catName) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Горизонтальная строка фильтров -->
        <div class="tz-filter-row">
            <div class="tz-f-item">
                <label for="f-q"><?= $e($t('catalog.search_label')) ?></label>
                <input id="f-q" type="text" name="q" value="<?= $e($filters['q'] ?? '') ?>" placeholder="<?= $e($t('catalog.search_placeholder')) ?>">
            </div>

            <div class="tz-f-item">
                <label for="f-city"><?= $e($t('catalog.city_label')) ?></label>
                <select id="f-city" name="city">
                    <option value=""><?= $e($t('catalog.city_all')) ?></option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= $e($loc) ?>" <?= ($filters['city'] ?? '') === $loc ? 'selected' : '' ?>><?= $e($loc) ?></option>
                    <?php endforeach; ?>
                </select>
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
                <label><?= $e($t('catalog.price_min')) ?> / <?= $e($t('catalog.price_max')) ?></label>
                <div class="tz-price-pair">
                    <input type="number" name="price_min" min="0" step="100" placeholder="От" value="<?= !empty($filters['price_min']) ? (int) $filters['price_min'] : '' ?>">
                    <input type="number" name="price_max" min="0" step="100" placeholder="До" value="<?= !empty($filters['price_max']) ? (int) $filters['price_max'] : '' ?>">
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

            <div class="tz-f-item">
                <button type="submit" class="btn btn-primary" style="height:40px;"><?= $e($t('catalog.apply_filters')) ?></button>
            </div>
        </div>

        <div class="tz-filter-bottom">
            <label class="tz-check-label">
                <input type="checkbox" name="verified" value="1" <?= !empty($filters['verified']) ? 'checked' : '' ?>>
                <span><?= $e($t('catalog.verified_only')) ?></span>
            </label>
            <a href="<?= $e($url('/client/venues.php')) ?>" class="btn btn-secondary btn-sm"><?= $e($t('catalog.reset_filters')) ?></a>
        </div>
    </form>
</section>

<section style="padding-bottom: 2.5rem;">
    <div id="catalog-results" class="tz-venues-grid">
        <?php if (empty($venues)): ?>
            <div class="card" style="grid-column: 1 / -1;">
                <h3><?= $e($t('catalog.empty_title')) ?></h3>
                <p class="muted"><?= $e($t('catalog.empty_desc')) ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($venues as $idx => $v): ?>
                <?php
                $vName = ($lang === 'kg' && !empty($v['name_kg'])) ? $v['name_kg'] : $v['name_ru'];
                $vCat = ($lang === 'kg' && !empty($v['category_name_kg'])) ? $v['category_name_kg'] : ($v['category_name_ru'] ?? '');
                $isVerified = ($v['status'] ?? '') === 'approved';
                $depAmount = (float) ($v['deposit_amount'] ?? 0);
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
                            <?php if ($depAmount <= 0): ?>
                                <span class="tz-badge tz-badge-deposit"><?= $e($t('catalog.badge_no_deposit')) ?></span>
                            <?php else: ?>
                                <span class="tz-badge tz-badge-deposit"><?= $e($t('catalog.badge_deposit', ['amount' => number_format($depAmount, 0, '.', ' ')])) ?></span>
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
        <?php endif; ?>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('catalog-filter-form');
    const resultsBox = document.getElementById('catalog-results');
    const countLabel = document.getElementById('catalog-count-label');
    const catHidden = document.getElementById('f-category-hidden');
    const baseUrl = document.querySelector('meta[name="base-url"]')?.content || '';

    if (!form || !resultsBox) return;

    const fallbacks = <?= json_encode($fallbackPhotos) ?>;
    const labels = {
        verified: <?= json_encode($t('catalog.badge_verified'), JSON_UNESCAPED_UNICODE) ?>,
        noDeposit: <?= json_encode($t('catalog.badge_no_deposit'), JSON_UNESCAPED_UNICODE) ?>,
        capacity: <?= json_encode($t('home.capacity'), JSON_UNESCAPED_UNICODE) ?>,
        guests: <?= json_encode($t('common.guests_short'), JSON_UNESCAPED_UNICODE) ?>,
        fromPrice: <?= json_encode($t('home.from_price'), JSON_UNESCAPED_UNICODE) ?>,
        currency: <?= json_encode($t('common.currency'), JSON_UNESCAPED_UNICODE) ?>,
        details: <?= json_encode($t('common.details'), JSON_UNESCAPED_UNICODE) ?>,
        book: <?= json_encode($t('catalog.book_btn'), JSON_UNESCAPED_UNICODE) ?>,
        emptyTitle: <?= json_encode($t('catalog.empty_title'), JSON_UNESCAPED_UNICODE) ?>,
        emptyDesc: <?= json_encode($t('catalog.empty_desc'), JSON_UNESCAPED_UNICODE) ?>,
        foundTpl: <?= json_encode($t('catalog.found_count'), JSON_UNESCAPED_UNICODE) ?>
    };

    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&','<':'<','>':'>','"':'"',"'":'''}[m]));

    async function fetchVenues() {
        const params = new URLSearchParams(new FormData(form));
        const res = await fetch(`${baseUrl}/api/venues.php?${params.toString()}`);
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok) return;

        countLabel.textContent = labels.foundTpl.replace(':count', data.count);

        if (!data.venues.length) {
            resultsBox.innerHTML = `<div class="card" style="grid-column:1/-1;"><h3>${esc(labels.emptyTitle)}</h3><p class="muted">${esc(labels.emptyDesc)}</p></div>`;
            return;
        }

        resultsBox.innerHTML = data.venues.map((v, idx) => {
            const imgSrc = v.main_photo
                ? `${baseUrl}/${v.main_photo.replace(/^\/+/, '')}`
                : fallbacks[idx % fallbacks.length];
            const verifiedBadge = v.is_verified ? `<span class="tz-badge tz-badge-verified">✓ ${esc(labels.verified)}</span>` : '';
            const depBadge = v.deposit_amount <= 0
                ? `<span class="tz-badge tz-badge-deposit">${esc(labels.noDeposit)}</span>`
                : `<span class="tz-badge tz-badge-deposit">Депозит: ${Number(v.deposit_amount).toLocaleString('ru-RU')} ${esc(labels.currency)}</span>`;
            const ratingHtml = v.avg_rating !== null ? `<span class="tz-venue-rating">⭐ ${Number(v.avg_rating).toFixed(1)} (${v.reviews_count})</span>` : '';

            return `
                <article class="tz-venue-card">
                    <div class="tz-venue-media">
                        <img src="${esc(imgSrc)}" alt="${esc(v.name)}" loading="lazy">
                        <div class="tz-venue-badges">${verifiedBadge}${depBadge}</div>
                    </div>
                    <div class="tz-venue-body">
                        <div class="tz-venue-top-row">
                            <span class="tz-venue-cat">${esc(v.category)}</span>
                            ${ratingHtml}
                        </div>
                        <h3 class="tz-venue-title">${esc(v.name)}</h3>
                        <div class="tz-venue-meta">
                            <div>📍 ${esc(v.city)}${v.district ? ', ' + esc(v.district) : ''} — ${esc(v.address)}</div>
                            <div>👥 ${esc(labels.capacity)}: ${v.capacity_min}–${v.capacity_max} ${esc(labels.guests)}</div>
                        </div>
                        <div class="tz-venue-footer">
                            <div>
                                <span class="tz-venue-price-label">${esc(labels.fromPrice)}</span>
                                <span class="tz-venue-price-val">${Number(v.price_per_person).toLocaleString('ru-RU')} ${esc(labels.currency)}</span>
                            </div>
                            <div class="tz-venue-actions">
                                <a class="btn btn-secondary btn-sm" href="${esc(v.detail_url)}">${esc(labels.details)}</a>
                                <a class="btn btn-primary btn-sm" href="${esc(v.book_url)}">${esc(labels.book)}</a>
                            </div>
                        </div>
                    </div>
                </article>
            `;
        }).join('');
    }

    document.querySelectorAll('.tz-cat-tab').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tz-cat-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            catHidden.value = btn.dataset.cat;
            fetchVenues();
        });
    });

    form.querySelectorAll('select, input[type="checkbox"]').forEach(el => {
        el.addEventListener('change', fetchVenues);
    });
    let timer;
    form.querySelectorAll('input[type="text"], input[type="number"]').forEach(el => {
        el.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(fetchVenues, 300);
        });
    });
});
</script>