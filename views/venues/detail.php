<?php
$lang = $currentLang ?? 'ru';

$vName = ($lang === 'kg' && !empty($venue['name_kg'])) ? $venue['name_kg'] : $venue['name_ru'];
$vDesc = ($lang === 'kg' && !empty($venue['description_kg'])) ? $venue['description_kg'] : ($venue['description_ru'] ?? '');
$vCat = ($lang === 'kg' && !empty($venue['category_name_kg'])) ? $venue['category_name_kg'] : ($venue['category_name_ru'] ?? '');
$isVerified = ($venue['status'] ?? '') === 'approved';
$depAmount = (float) ($venue['deposit_amount'] ?? 0);
$pricePerPerson = (float) ($venue['price_per_person'] ?? 0);
$photos = $venue['photos'] ?? [];
$openedYear = $venue['opened_year'] ?? null;
$mapQuery = urlencode(trim(($venue['city'] ?? 'Бишкек') . ' ' . ($venue['address'] ?? '') . ' ' . $vName));
?>

<style>
.detail-grid {
    display: grid;
    grid-template-columns: 1.65fr 1fr;
    gap: 1.75rem;
    align-items: start;
    padding: 1.25rem 0 2.5rem;
}
.gallery-main {
    height: 390px;
    border-radius: 12px;
    overflow: hidden;
    background: #e2e8f0;
    margin-bottom: 0.75rem;
}
.gallery-main img { width: 100%; height: 100%; object-fit: cover; }
.gallery-thumbs { display: flex; gap: 0.6rem; flex-wrap: wrap; }
.gallery-thumb {
    width: 84px;
    height: 62px;
    border-radius: 8px;
    overflow: hidden;
    border: 2px solid transparent;
    cursor: pointer;
    padding: 0;
    background: none;
}
.gallery-thumb.active { border-color: #2563eb; }
.gallery-thumb img { width: 100%; height: 100%; object-fit: cover; }
.specs-table { width: 100%; border-collapse: collapse; margin-top: 0.5rem; }
.specs-table td { padding: 0.65rem 0; border-bottom: 1px solid #f1f5f9; font-size: 0.95rem; }
.specs-table td:first-child { color: #64748b; width: 42%; }
.calc-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.25rem;
    margin-top: 1.25rem;
}
@media (max-width: 860px) {
    .detail-grid { grid-template-columns: 1fr; }
    .gallery-main { height: 250px; }
}
</style>

<div>
    <a href="<?= $e($url('/client/venues.php')) ?>" class="btn btn-secondary btn-sm"><?= $e($t('venue.back_catalog')) ?></a>
</div>

<div class="detail-grid">
    <div>
        <div class="card" style="margin-bottom:1.5rem;">
            <?php if (!empty($photos)): ?>
                <div class="gallery-main">
                    <img id="main-venue-photo" src="<?= $e($url('/' . ltrim((string) $photos[0]['file_path'], '/'))) ?>" alt="<?= $e($vName) ?>">
                </div>
                <?php if (count($photos) > 1): ?>
                    <div class="gallery-thumbs">
                        <?php foreach ($photos as $idx => $p): ?>
                            <?php $pSrc = $url('/' . ltrim((string) $p['file_path'], '/')); ?>
                            <button type="button" class="gallery-thumb<?= $idx === 0 ? ' active' : '' ?>" data-src="<?= $e($pSrc) ?>">
                                <img src="<?= $e($pSrc) ?>" alt="<?= $e($vName) ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="gallery-main" style="display:flex;align-items:center;justify-content:center;color:#64748b;font-weight:600;">
                    <?= $e($vName) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom:1.5rem;">
            <h2><?= $e($t('venue.about_title')) ?></h2>
            <p style="line-height:1.65; color:#334155;">
                <?= $vDesc !== '' ? nl2br($e($vDesc)) : $e($vName) ?>
            </p>
        </div>

        <div class="card" style="margin-bottom:1.5rem;">
            <h2><?= $e($t('venue.specs_title')) ?></h2>
            <table class="specs-table">
                <tr>
                    <td><?= $e($t('venue.city_district')) ?></td>
                    <td><strong><?= $e($venue['city']) ?><?= !empty($venue['district']) ? ', ' . $e($venue['district']) : '' ?></strong></td>
                </tr>
                <tr>
                    <td><?= $e($t('venue.address')) ?></td>
                    <td><strong><?= $e($venue['address']) ?></strong></td>
                </tr>
                <tr>
                    <td><?= $e($t('venue.capacity_range')) ?></td>
                    <td><strong><?= $e($t('venue.capacity_value', ['min' => (int) $venue['capacity_min'], 'max' => (int) $venue['capacity_max']])) ?></strong></td>
                </tr>
                <?php if (!empty($openedYear)): ?>
                <tr>
                    <td><?= $e($t('venue.opened_year')) ?></td>
                    <td><strong><?= (int) $openedYear ?></strong></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td><?= $e($t('venue.price_person')) ?></td>
                    <td><strong><?= number_format($pricePerPerson, 0, '.', ' ') ?> <?= $e($t('common.currency')) ?></strong></td>
                </tr>
                <tr>
                    <td><?= $e($t('venue.deposit_terms')) ?></td>
                    <td>
                        <?php if ($depAmount > 0): ?>
                            <strong><?= $e($t('venue.deposit_required', ['amount' => number_format($depAmount, 0, '.', ' ')])) ?></strong>
                        <?php else: ?>
                            <strong style="color:#16a34a;"><?= $e($t('venue.deposit_not_required')) ?></strong>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>

        <div class="card">
            <h2><?= $e($t('venue.map_title')) ?></h2>
            <p class="muted" style="margin-bottom:0.75rem;">📍 <?= $e($venue['city']) ?>, <?= $e($venue['address']) ?></p>
            <div style="border-radius:10px; overflow:hidden; border:1px solid #e2e8f0; margin-bottom:0.75rem;">
                <iframe
                    title="Map"
                    width="100%"
                    height="260"
                    style="border:0; display:block;"
                    loading="lazy"
                    src="https://maps.google.com/maps?q=<?= $e($mapQuery) ?>&output=embed">
                </iframe>
            </div>
            <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener" href="https://2gis.kg/bishkek/search/<?= $e($mapQuery) ?>">
                <?= $e($t('venue.open_map')) ?> ↗
            </a>
        </div>
    </div>

    <aside>
        <div class="card" style="margin-bottom:1.25rem;">
            <?php if ($vCat !== ''): ?>
                <span style="color:#6366f1; font-weight:600; font-size:0.88rem;"><?= $e($vCat) ?></span>
            <?php endif; ?>
            <h1 style="font-size:1.55rem; margin:0.25rem 0 0.65rem;"><?= $e($vName) ?></h1>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:1rem;">
                <?php if ($isVerified): ?>
                    <span style="background:#dcfce7; color:#15803d; padding:4px 10px; border-radius:999px; font-size:0.8rem; font-weight:600;">
                        ✓ <?= $e($t('catalog.badge_verified')) ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($venue['avg_rating'])): ?>
                    <a href="<?= $e($url('/client/reviews.php?venue_id=' . (int) $venue['id'])) ?>" style="background:#fef3c7; color:#b45309; padding:4px 10px; border-radius:999px; font-size:0.8rem; font-weight:600; text-decoration:none;">
                        ⭐ <?= number_format((float) $venue['avg_rating'], 1) ?> (<?= (int) $venue['reviews_count'] ?>)
                    </a>
                <?php endif; ?>
            </div>

            <div style="font-size:1.35rem; font-weight:700; margin-bottom:1rem;">
                <?= $e($t('home.from_price')) ?> <?= number_format($pricePerPerson, 0, '.', ' ') ?> <?= $e($t('common.currency')) ?>
                <span style="font-size:0.88rem; font-weight:400; color:#64748b;">/ чел.</span>
            </div>

            <a class="btn btn-primary" style="width:100%; text-align:center; display:block; padding:0.8rem;" href="<?= $e($url('/booking/calendar.php?venue_id=' . (int) $venue['id'])) ?>">
                <?= $e($t('catalog.book_btn')) ?>
            </a>

            <div class="calc-box">
                <h3 style="margin:0 0 0.65rem; font-size:1rem;"><?= $e($t('venue.calc_title')) ?></h3>
                <label for="calc-guests-input" style="display:block; font-size:0.85rem; margin-bottom:0.35rem;">
                    <?= $e($t('venue.calc_guests')) ?> (<?= (int) $venue['capacity_min'] ?>–<?= (int) $venue['capacity_max'] ?>)
                </label>
                <input
                    id="calc-guests-input"
                    type="number"
                    min="<?= (int) $venue['capacity_min'] ?>"
                    max="<?= (int) $venue['capacity_max'] ?>"
                    value="<?= min((int) $venue['capacity_max'], max((int) $venue['capacity_min'], 150)) ?>"
                    style="width:100%; padding:0.55rem; border:1px solid #cbd5e1; border-radius:8px; margin-bottom:0.75rem;"
                >
                <div style="font-size:0.9rem; color:#475569;"><?= $e($t('venue.calc_total')) ?></div>
                <div id="calc-total-output" style="font-size:1.3rem; font-weight:700; color:#0f172a; margin:0.2rem 0 0.4rem;">
                    0 <?= $e($t('common.currency')) ?>
                </div>
                <small class="muted"><?= $e($t('venue.calc_note')) ?></small>
            </div>
        </div>

        <div class="card">
            <h3 style="margin:0 0 0.75rem;"><?= $e($t('venue.contacts_title')) ?></h3>
            <ul style="list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:0.6rem; font-size:0.93rem;">
                <?php if (!empty($venue['phone'])): ?>
                    <li>📞 <strong><?= $e($t('venue.phone')) ?>:</strong> <a href="tel:<?= $e($venue['phone']) ?>"><?= $e($venue['phone']) ?></a></li>
                <?php endif; ?>
                <?php if (!empty($venue['instagram'])): ?>
                    <?php $igHandle = ltrim((string) $venue['instagram'], '@/'); ?>
                    <li>📸 <strong><?= $e($t('venue.instagram')) ?>:</strong> <a target="_blank" rel="noopener" href="https://instagram.com/<?= $e($igHandle) ?>">@<?= $e($igHandle) ?></a></li>
                <?php endif; ?>
                <?php if (!empty($venue['website'])): ?>
                    <li>🌐 <strong><?= $e($t('venue.website')) ?>:</strong> <a target="_blank" rel="noopener" href="<?= $e($venue['website']) ?>"><?= $e($venue['website']) ?></a></li>
                <?php endif; ?>
                <li>💬 <a href="<?= $e($url('/client/reviews.php?venue_id=' . (int) $venue['id'])) ?>"><?= $e($t('home.view_reviews')) ?></a></li>
            </ul>
        </div>
    </aside>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const mainPhoto = document.getElementById('main-venue-photo');
    document.querySelectorAll('.gallery-thumb').forEach(btn => {
        btn.addEventListener('click', () => {
            if (mainPhoto) mainPhoto.src = btn.dataset.src;
            document.querySelectorAll('.gallery-thumb').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    const guestsInput = document.getElementById('calc-guests-input');
    const totalOutput = document.getElementById('calc-total-output');
    const pricePerPerson = <?= json_encode($pricePerPerson) ?>;
    const currency = <?= json_encode($t('common.currency'), JSON_UNESCAPED_UNICODE) ?>;

    const recalc = () => {
        const guests = Math.max(0, parseInt(guestsInput.value || '0', 10));
        const total = guests * pricePerPerson;
        totalOutput.textContent = `${total.toLocaleString('ru-RU')} ${currency}`;
    };
    if (guestsInput && totalOutput) {
        guestsInput.addEventListener('input', recalc);
        recalc();
    }
});
</script>