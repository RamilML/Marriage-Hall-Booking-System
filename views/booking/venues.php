<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('booking.pick_title')) ?></h1>
        <p class="subtitle"><?= $e($t('booking.pick_subtitle')) ?></p>
    </div>
</div>

<?php if (empty($venues)): ?>
    <div class="card">
        <p class="text-muted"><?= $e($t('home.no_venues')) ?></p>
    </div>
<?php else: ?>
    <div class="grid grid-2">
        <?php foreach ($venues as $v): ?>
            <div class="card">
                <h2 class="card-title"><?= $e($localized($v, 'name')) ?></h2>
                <p class="text-muted"><?= $e($v['city'] ?? '') ?>, <?= $e($v['district'] ?? '') ?></p>
                <p><?= $e($t('booking.capacity_hint', ['min' => (int) $v['capacity_min'], 'max' => (int) $v['capacity_max']])) ?></p>
                <p><?= $e($t('booking.price_line', ['price' => number_format((float) $v['price_per_person'], 0, '.', ' ')])) ?></p>
                <a class="btn btn-primary" href="<?= $e($url('/booking/calendar.php?venue_id=' . (int) $v['id'])) ?>"><?= $e($t('booking.open_calendar')) ?></a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>