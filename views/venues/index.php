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
        <div class="tz-filter-row" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
            <div class="tz-f-item">
                <label for="f-q"><?= $e($t('catalog.search_label')) ?></label>
                <input id="f-q" type="text" name="q" value="<?= $e($filters['q'] ?? '') ?>" placeholder="<?= $e($t('catalog.search_placeholder')) ?>">
            </div>

            <div class="tz-f-item">
                <label for="f-region"><?= $lang === 'kg' ? 'Облус' : 'Область' ?></label>
                <select id="f-region" name="region">
                    <option value=""><?= $lang === 'kg' ? 'Бардык облустар' : 'Все области' ?></option>
                    <?php foreach ($regionList as $regItem): ?>
                        <option value="<?= $e($regItem) ?>" <?= $selectedRegion === $regItem ? 'selected' : '' ?>><?= $e($regItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tz-f-item">
                <label for="f-city"><?= $lang === 'kg' ? 'Шаар' : 'Город' ?></label>
                <select id="f-city" name="city">
                    <option value=""><?= $lang === 'kg' ? 'Бардык шаарлар' : 'Все города' ?></option>
                    <?php foreach ($cityList as $cityItem): ?>
                        <option value="<?= $e($cityItem) ?>" <?= $selectedCity === $cityItem ? 'selected' : '' ?>><?= $e($cityItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tz-f-item">
                <label for="f-district"><?= $lang === 'kg' ? 'Район' : 'Район' ?></label>
                <select id="f-district" name="district">
                    <option value=""><?= $lang === 'kg' ? 'Бардык райондор' : 'Все районы' ?></option>
                    <?php foreach ($districtList as $distItem): ?>
                        <option value="<?= $e($distItem) ?>" <?= $selectedDistrict === $distItem ? 'selected' : '' ?>><?= $e($distItem) ?></option>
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

            <div class="tz-f-item" style="display:flex; align-items:flex-end;">
                <button type="submit" class="btn btn-primary" style="height:40px; width:100%;"><?= $e($t('catalog.apply_filters')) ?></button>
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
                    ? $url('/' . ltrim((string) $v['main_photo'], '/')) . '?v=12'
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
                            <div>📍 <?= !empty($v['region']) ? $e($v['region']) . ', ' : '' ?><?= $e($v['city']) ?><?= !empty($v['district']) ? ', ' . $e($v['district']) : '' ?> — <?= $e($v['address']) ?></div>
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
    const baseUrl = document.querySelector('meta[name="base-url"]')?.content || '';

    const geo = <?= json_encode($geoData, JSON_UNESCAPED_UNICODE) ?>;
    const allCities = <?= json_encode($cities ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const allDistricts = <?= json_encode($districts ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const regionSel = document.getElementById('f-region');
    const citySel = document.getElementById('f-city');
    const distSel = document.getElementById('f-district');

    const allCitiesLabel = <?= json_encode($lang === 'kg' ? 'Бардык шаарлар' : 'Все города', JSON_UNESCAPED_UNICODE) ?>;
    const allDistLabel = <?= json_encode($lang === 'kg' ? 'Бардык райондор' : 'Все районы', JSON_UNESCAPED_UNICODE) ?>;

    function rebuildSelect(sel, items, placeholder, keepValue = '') {
        sel.innerHTML = `<option value="">${placeholder}</option>` +
            items.map(item => `<option value="${item}">${item}</option>`).join('');
        if (keepValue && items.includes(keepValue)) {
            sel.value = keepValue;
        }
    }

    if (regionSel && citySel && distSel) {
        regionSel.addEventListener('change', () => {
            const reg = regionSel.value;
            if (!reg || !geo[reg]) {
                rebuildSelect(citySel, allCities, allCitiesLabel);
                rebuildSelect(distSel, allDistricts, allDistLabel);
            } else {
                rebuildSelect(citySel, geo[reg].cities || [], allCitiesLabel);
                rebuildSelect(distSel, geo[reg].districts || [], allDistLabel);
            }
            fetchVenues();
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
            } else {
                for (const [rName, rObj] of Object.entries(geo)) {
                    if ((rObj.cities || []).includes(city)) {
                        regionSel.value = rName;
                        rebuildSelect(citySel, rObj.cities || [], allCitiesLabel, city);
                        const dList = (rObj.city_districts && rObj.city_districts[city]) ? rObj.city_districts[city] : (rObj.districts || []);
                        rebuildSelect(distSel, dList, allDistLabel);
                        break;
                    }
                }
            }
            fetchVenues();
        });
    }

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

    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, m => ({
        '&': '&',
        '<': '<',
        '>': '>',
        '"': '"',
        "'": '''
    }[m]));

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
                ? `${baseUrl}/${v.main_photo.replace(/^\/+/, '')}?v=12`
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
                            <div>📍 ${v.region ? esc(v.region) + ', ' : ''}${esc(v.city)}${v.district ? ', ' + esc(v.district) : ''} — ${esc(v.address)}</div>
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

    form.querySelectorAll('select:not(#f-region):not(#f-city), input[type="checkbox"]').forEach(el => {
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
