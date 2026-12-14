<?php
require __DIR__ . '/_nav.php';

$venue = $cal['venue'];
$vid = (int) $venue['id'];
$monthKey = (string) $cal['month'];
$first = $cal['first'];
$monthNames = $t('owner.months');
$months = explode('|', $monthNames);
$monthLabel = ($months[(int) $first->format('n') - 1] ?? $first->format('F')) . ' ' . $first->format('Y');
$weekdays = explode('|', $t('owner.weekdays'));
$link = static fn(string $m): string => $url('/owner/calendar.php?venue_id=' . $vid . '&month=' . $m);
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('owner.cal_title')) ?></h1>
        <p class="subtitle"><?= $e($t('owner.cal_subtitle')) ?></p>
    </div>
</div>

<?php if (count($ownerVenues) > 1): ?>
    <form class="filter-bar" method="get" action="<?= $e($url('/owner/calendar.php')) ?>">
        <input type="hidden" name="month" value="<?= $e($monthKey) ?>">
        <select class="form-control" name="venue_id" data-autosubmit>
            <?php foreach ($ownerVenues as $ov): ?>
                <option value="<?= (int) $ov['id'] ?>" <?= $vid === (int) $ov['id'] ? 'selected' : '' ?>><?= $e($localized($ov, 'name')) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-secondary"><?= $e($t('common.filter')) ?></button></noscript>
    </form>
<?php endif; ?>

<section class="card">
    <div class="owner-cal-head">
        <?php if ($cal['prev'] !== null): ?>
            <a class="btn btn-secondary btn-sm" href="<?= $e($link($cal['prev'])) ?>">←</a>
        <?php else: ?><span></span><?php endif; ?>
        <h2 class="card-title" style="margin:0;"><?= $e($localized($venue, 'name')) ?> — <?= $e($monthLabel) ?></h2>
        <?php if ($cal['next'] !== null): ?>
            <a class="btn btn-secondary btn-sm" href="<?= $e($link($cal['next'])) ?>">→</a>
        <?php else: ?><span></span><?php endif; ?>
    </div>

    <form method="post" action="<?= $e($url('/owner/calendar.php')) ?>">
        <?= $csrfField ?>
        <input type="hidden" name="venue_id" value="<?= $vid ?>">
        <input type="hidden" name="month" value="<?= $e($monthKey) ?>">

        <div class="owner-cal">
            <?php foreach ($weekdays as $wd): ?><div class="owner-cal-wd"><?= $e($wd) ?></div><?php endforeach; ?>
            <?php for ($i = 0; $i < (int) $cal['offset']; $i++): ?><div class="owner-cal-gap"></div><?php endfor; ?>

            <?php foreach ($cal['days'] as $date => $d): ?>
                <?php
                $state = $d['state'];
                $isPast = (bool) $d['is_past'];
                $selectable = !$isPast && in_array($state, ['free', 'blocked'], true);
                $dayNum = (int) substr($date, 8, 2);
                ?>
                <label class="owner-cal-day owner-cal-<?= $e($isPast && !in_array($state, ['pending', 'confirmed'], true) ? 'past' : $state) ?>"
                       title="<?= $e($d['note'] ?? '') ?>">
                    <?php if ($selectable): ?>
                        <input type="checkbox" name="days[]" value="<?= $e($date) ?>">
                    <?php endif; ?>
                    <span class="owner-cal-num"><?= $dayNum ?></span>
                    <span class="owner-cal-state">
                        <?php if ($state === 'blocked'): ?><?= $e($t('owner.cal_s_blocked')) ?>
                        <?php elseif ($state === 'pending'): ?><a href="<?= $e($url('/owner/bookings.php?status=pending')) ?>"><?= $e($t('owner.cal_s_pending')) ?></a>
                        <?php elseif ($state === 'confirmed'): ?><a href="<?= $e($url('/owner/bookings.php?status=confirmed')) ?>"><?= $e($t('owner.cal_s_confirmed')) ?></a>
                        <?php endif; ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="owner-cal-legend">
            <span class="owner-cal-key owner-cal-free"></span> <?= $e($t('owner.cal_l_free')) ?>
            <span class="owner-cal-key owner-cal-blocked"></span> <?= $e($t('owner.cal_l_blocked')) ?>
            <span class="owner-cal-key owner-cal-pending"></span> <?= $e($t('owner.cal_l_pending')) ?>
            <span class="owner-cal-key owner-cal-confirmed"></span> <?= $e($t('owner.cal_l_confirmed')) ?>
        </div>

        <div class="form-group mt-3">
            <label class="form-label" for="cal_note"><?= $e($t('owner.cal_note')) ?></label>
            <input class="form-control" type="text" id="cal_note" name="note" maxlength="255" placeholder="<?= $e($t('owner.cal_note_ph')) ?>">
        </div>

        <div class="row-actions">
            <button type="submit" name="action" value="block" class="btn btn-danger"><?= $e($t('owner.cal_btn_block')) ?></button>
            <button type="submit" name="action" value="unblock" class="btn btn-success"><?= $e($t('owner.cal_btn_open')) ?></button>
        </div>
        <p class="form-hint mt-2"><?= $e($t('owner.cal_hint')) ?></p>
    </form>
</section>