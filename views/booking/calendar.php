<?php
$vid = (int) $venue['id'];
$minGuests = (int) $venue['capacity_min'];
$maxGuests = (int) $venue['capacity_max'];
$price = (float) $venue['price_per_person'];
?>
<link rel="stylesheet" href="<?= $e($url('/assets/css/booking.css')) ?>">
<div class="toi-booking">
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($localized($venue, 'name')) ?></h1>
        <p class="subtitle">
            <?= $e($t('booking.capacity_hint', ['min' => $minGuests, 'max' => $maxGuests])) ?>
            · <?= $e($t('booking.price_line', ['price' => number_format($price, 0, '.', ' ')])) ?>
        </p>
    </div>
    <a class="btn btn-secondary" href="<?= $e($url('/booking/calendar.php')) ?>"><?= $e($t('booking.all_venues')) ?></a>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2 class="card-title"><?= $e($t('booking.calendar_title')) ?></h2>
        <div id="booking-calendar"
             data-api="<?= $e($url('/api/availability.php')) ?>"
             data-venue="<?= $vid ?>"
             data-months="<?= $e($t('booking.months')) ?>"
             data-weekdays="<?= $e($t('booking.weekdays')) ?>"
             data-error="<?= $e($t('booking.load_error')) ?>">
            <div class="cal-head">
                <button type="button" class="btn btn-secondary btn-sm" id="cal-prev">‹</button>
                <strong id="cal-title"></strong>
                <button type="button" class="btn btn-secondary btn-sm" id="cal-next">›</button>
            </div>
            <div id="cal-error" class="alert alert-error hidden" role="alert"></div>
            <div id="cal-grid" class="cal-grid"></div>
            <div class="cal-legend">
                <span><i class="cal-dot cal-dot-free"></i><?= $e($t('booking.legend_free')) ?></span>
                <span><i class="cal-dot cal-dot-pending"></i><?= $e($t('booking.legend_pending')) ?></span>
                <span><i class="cal-dot cal-dot-busy"></i><?= $e($t('booking.legend_busy')) ?></span>
            </div>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title"><?= $e($t('booking.form_title')) ?></h2>

        <?php if ($canBook): ?>
            <form method="post" action="<?= $e($url('/booking/calendar.php')) ?>">
                <?= $csrfField ?>
                <input type="hidden" name="venue_id" value="<?= $vid ?>">

                <div class="form-group">
                    <label class="form-label" for="event_date"><?= $e($t('booking.field_date')) ?></label>
                    <input class="form-control" type="text" id="event_date" name="event_date" value="<?= $e($oldVal('event_date')) ?>" placeholder="<?= $e($t('booking.pick_date_hint')) ?>" readonly>
                    <?php if ($err = $fieldError('event_date')): ?>
                        <div class="form-error"><?= $e($err) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="event_time"><?= $e($t('booking.field_time')) ?></label>
                    <input class="form-control" type="time" id="event_time" name="event_time" value="<?= $e($oldVal('event_time', '18:00')) ?>" required>
                    <?php if ($err = $fieldError('event_time')): ?>
                        <div class="form-error"><?= $e($err) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="guests_count"><?= $e($t('booking.field_guests')) ?></label>
                    <input class="form-control" type="number" id="guests_count" name="guests_count" min="<?= $minGuests ?>" max="<?= $maxGuests ?>" step="1" value="<?= $e($oldVal('guests_count', (string) $minGuests)) ?>" required>
                    <?php if ($err = $fieldError('guests_count')): ?>
                        <div class="form-error"><?= $e($err) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="notes"><?= $e($t('booking.field_notes')) ?></label>
                    <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="500"><?= $e($oldVal('notes')) ?></textarea>
                    <?php if ($err = $fieldError('notes')): ?>
                        <div class="form-error"><?= $e($err) ?></div>
                    <?php endif; ?>
                </div>

                <p class="booking-total-row">
                    <?= $e($t('booking.total_label')) ?>:
                    <strong id="booking-total" data-price="<?= $e((string) $price) ?>" data-currency="<?= $e($t('common.currency')) ?>">—</strong>
                </p>

                <?php if ($err = $fieldError('venue_id')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary"><?= $e($t('booking.submit')) ?></button>
            </form>
        <?php elseif ($isGuest): ?>
            <p class="text-muted"><?= $e($t('booking.login_prompt')) ?></p>
            <a class="btn btn-primary" href="<?= $e($url('/auth/login.php?redirect=' . urlencode('/booking/calendar.php?venue_id=' . $vid))) ?>"><?= $e($t('nav.login')) ?></a>
        <?php else: ?>
            <p class="text-muted"><?= $e($t('booking.err_role')) ?></p>
        <?php endif; ?>
    </div>
</div>
</div>
<script src="<?= $e($url('/assets/js/booking-calendar.js')) ?>" defer></script>