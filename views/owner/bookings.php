<?php
require __DIR__ . '/_nav.php';
$venueQuery = $venueFilter > 0 ? '&venue_id=' . (int) $venueFilter : '';
$tab = static function (string $status) use ($url, $venueQuery): string {
    $q = [];
    if ($status !== '') {
        $q[] = 'status=' . $status;
    }
    if ($venueQuery !== '') {
        $q[] = ltrim($venueQuery, '&');
    }
    return $url('/owner/bookings.php' . ($q ? '?' . implode('&', $q) : ''));
};
$tabs = [
    '' => ['common.all', 'total'],
    'pending' => ['status.pending', 'pending'],
    'confirmed' => ['status.confirmed', 'confirmed'],
    'completed' => ['status.completed', 'completed'],
    'rejected' => ['status.rejected', 'rejected'],
    'cancelled' => ['status.cancelled', 'cancelled'],
];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('owner.bookings_title')) ?></h1>
        <p class="subtitle"><?= $e($t('owner.bookings_subtitle')) ?></p>
    </div>
</div>

<div class="filter-tabs">
    <?php foreach ($tabs as $st => [$label, $countKey]): ?>
        <a class="tab-link<?= $statusFilter === $st ? ' active' : '' ?>" href="<?= $e($tab($st)) ?>"><?= $e($t($label)) ?> (<?= (int) ($counts[$countKey] ?? 0) ?>)</a>
    <?php endforeach; ?>
</div>

<?php if (count($ownerVenues) > 1 || $venueFilter > 0): ?>
    <form class="filter-bar" method="get" action="<?= $e($url('/owner/bookings.php')) ?>">
        <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= $e($statusFilter) ?>"><?php endif; ?>
        <select class="form-control" name="venue_id" onchange="this.form.submit()">
            <option value="0"><?= $e($t('owner.all_venues')) ?></option>
            <?php foreach ($ownerVenues as $ov): ?>
                <option value="<?= (int) $ov['id'] ?>" <?= $venueFilter === (int) $ov['id'] ? 'selected' : '' ?>><?= $e($localized($ov, 'name')) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-secondary"><?= $e($t('common.filter')) ?></button></noscript>
    </form>
<?php endif; ?>

<?php if (empty($bookings)): ?>
    <div class="card"><p class="text-muted"><?= $e($t('owner.bookings_empty')) ?></p></div>
<?php else: ?>
    <div class="stack-md">
        <?php foreach ($bookings as $b): ?>
            <?php
            $bid = (int) $b['id'];
            $st = (string) ($b['status'] ?? 'pending');
            $deposit = (float) ($b['deposit_amount'] ?? 0);
            $eventPassed = (string) $b['event_date'] <= $nowStamp;
            ?>
            <article class="card">
                <div class="page-header mb-2">
                    <div>
                        <h2 class="card-title" style="margin:0;">#<?= $bid ?> — <?= $e($localized($b, 'venue_name')) ?></h2>
                        <div class="text-muted" style="font-size:0.9rem;">
                            <?= $e(substr((string) $b['event_date'], 0, 16)) ?> ·
                            <?= (int) $b['guests_count'] ?> <?= $e($t('common.guests_short')) ?> ·
                            <?= number_format((float) $b['total_price'], 0, '.', ' ') ?> <?= $e($t('common.currency')) ?>
                        </div>
                    </div>
                    <span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span>
                </div>

                <div class="owner-meta">
                    <div><strong><?= $e($t('owner.client')) ?>:</strong> <?= $e($b['client_name'] ?? '—') ?></div>
                    <?php if (!empty($b['client_phone'])): ?>
                        <div><strong><?= $e($t('auth.phone')) ?>:</strong> <a href="tel:<?= $e($b['client_phone']) ?>"><?= $e($b['client_phone']) ?></a></div>
                    <?php endif; ?>
                    <?php if (!empty($b['client_email'])): ?>
                        <div><strong>Email:</strong> <?= $e($b['client_email']) ?></div>
                    <?php endif; ?>
                    <?php if ($deposit > 0): ?>
                        <div>
                            <strong><?= $e($t('owner.deposit')) ?>:</strong>
                            <?= number_format($deposit, 0, '.', ' ') ?> <?= $e($t('common.currency')) ?> —
                            <?php if ((int) ($b['deposit_paid'] ?? 0) > 0): ?>
                                <span class="badge badge-approved"><?= $e($t('owner.deposit_paid')) ?></span>
                            <?php elseif ($st === 'confirmed'): ?>
                                <span class="badge badge-pending"><?= $e($t('owner.deposit_wait')) ?></span>
                            <?php else: ?>
                                <span class="text-muted"><?= $e($t('owner.deposit_after_confirm')) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($b['notes'])): ?>
                    <p class="owner-note"><strong><?= $e($t('owner.client_note')) ?>:</strong> <?= nl2br($e($b['notes'])) ?></p>
                <?php endif; ?>
                <?php if (in_array($st, ['rejected', 'cancelled'], true) && !empty($b['cancellation_reason'])): ?>
                    <p class="owner-note"><strong><?= $e($t('bookings.cancel_reason_label')) ?>:</strong> <?= $e($b['cancellation_reason']) ?></p>
                <?php endif; ?>

                <?php if ($st === 'pending'): ?>
                    <div class="row-actions">
                        <form method="post" action="<?= $e($url('/owner/bookings.php')) ?>" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="booking_id" value="<?= $bid ?>">
                            <input type="hidden" name="action" value="confirm">
                            <input type="hidden" name="return_status" value="<?= $e($statusFilter) ?>">
                            <button type="submit" class="btn btn-success btn-sm"><?= $e($t('owner.btn_confirm')) ?></button>
                        </form>
                        <details class="owner-reject">
                            <summary class="btn btn-danger btn-sm"><?= $e($t('owner.btn_reject')) ?></summary>
                            <form method="post" action="<?= $e($url('/owner/bookings.php')) ?>">
                                <?= $csrfField ?>
                                <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="return_status" value="<?= $e($statusFilter) ?>">
                                <label class="form-label" for="reason_<?= $bid ?>"><?= $e($t('owner.reject_reason_label')) ?></label>
                                <textarea class="form-control" id="reason_<?= $bid ?>" name="reason" rows="3" required minlength="5" maxlength="500"></textarea>
                                <button type="submit" class="btn btn-danger btn-sm mt-2"><?= $e($t('owner.btn_reject_send')) ?></button>
                            </form>
                        </details>
                    </div>
                <?php elseif ($st === 'confirmed' && $eventPassed): ?>
                    <div class="row-actions">
                        <form method="post" action="<?= $e($url('/owner/bookings.php')) ?>" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="booking_id" value="<?= $bid ?>">
                            <input type="hidden" name="action" value="complete">
                            <input type="hidden" name="return_status" value="<?= $e($statusFilter) ?>">
                            <button type="submit" class="btn btn-primary btn-sm"><?= $e($t('owner.btn_complete')) ?></button>
                        </form>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>