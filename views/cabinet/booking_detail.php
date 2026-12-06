<?php
$bid = (int) ($booking['id'] ?? 0);
$st = (string) ($booking['status'] ?? 'pending');
?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('bookings.detail_title', ['id' => $bid])) ?></h1>
        <p class="subtitle"><?= $e($localized($booking, 'venue_name')) ?> — <?= $e($booking['hall_name'] ?? '') ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= $e($url('/booking/my_bookings.php')) ?>"><?= $e($t('bookings.back_list')) ?></a>
</div>

<div class="grid grid-2">
    <section class="card">
        <h2 class="card-title"><?= $e($t('bookings.info_title')) ?></h2>
        <div class="stack-sm">
            <div><strong><?= $e($t('bookings.col_status')) ?>:</strong> <span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span></div>
            <div><strong><?= $e($t('bookings.venue_label')) ?>:</strong> <?= $e($localized($booking, 'venue_name')) ?></div>
            <?php if (!empty($venue)): ?>
                <div><strong><?= $e($t('bookings.address_label')) ?>:</strong> <?= $e($venue['city'] ?? '') ?>, <?= $e($venue['district'] ?? '') ?>, <?= $e($venue['address'] ?? '') ?></div>
            <?php endif; ?>
            <div><strong><?= $e($t('bookings.hall_label')) ?>:</strong> <?= $e($booking['hall_name'] ?? '') ?></div>
            <div><strong><?= $e($t('bookings.event_date_label')) ?>:</strong> <?= $e($booking['event_date'] ?? '') ?></div>
            <div><strong><?= $e($t('bookings.guests_label')) ?>:</strong> <?= (int) ($booking['guests_count'] ?? 0) ?></div>
            <div><strong><?= $e($t('bookings.total_label')) ?>:</strong> <?= number_format((float) ($booking['total_price'] ?? 0), 0, '.', ' ') ?> <?= $e($t('common.currency')) ?></div>
            <div><strong><?= $e($t('bookings.notes_label')) ?>:</strong> <?= $e($booking['notes'] ?? '—') ?></div>
            <div><strong><?= $e($t('bookings.created_label')) ?>:</strong> <?= $e($booking['created_at'] ?? '') ?></div>
            <?php if ($st === 'cancelled'): ?>
                <div class="alert alert-error mt-2">
                    <strong><?= $e($t('bookings.cancelled_at_label')) ?>:</strong> <?= $e($booking['cancelled_at'] ?? '') ?><br>
                    <strong><?= $e($t('bookings.cancel_reason_label')) ?>:</strong> <?= $e($booking['cancellation_reason'] ?? '—') ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card" id="cancel-form">
        <h2 class="card-title"><?= $e($t('bookings.cancel_section_title')) ?></h2>
        <p class="text-muted mb-2"><?= $e($t('bookings.cancel_rule_desc', ['hours' => (int) ($minCancelHours ?? 72)])) ?></p>

        <?php if (!empty($isOwnerView) && !empty($policy['allowed'])): ?>
            <div class="alert alert-info">
                <?= $e($policy['reason']) ?> (<?= $e($t('bookings.hours_left', ['hours' => $policy['hours_remaining']])) ?>)
            </div>
            <form method="post" action="<?= $e($url('/booking/my_bookings.php')) ?>" data-confirm="<?= $e($t('bookings.cancel_confirm', ['id' => $bid])) ?>">
                <?= $csrfField ?>
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="booking_id" value="<?= $bid ?>">
                <div class="form-group">
                    <label class="form-label" for="cancel_reason"><?= $e($t('bookings.cancel_reason_field')) ?></label>
                    <textarea class="form-control" id="cancel_reason" name="reason" rows="3" required minlength="5" maxlength="500" placeholder="<?= $e($t('bookings.cancel_reason_placeholder')) ?>"><?= $e($oldVal('reason')) ?></textarea>
                    <?php if ($err = $fieldError('reason')): ?>
                        <div class="form-error"><?= $e($err) ?></div>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-danger"><?= $e($t('bookings.cancel_submit')) ?></button>
            </form>
        <?php else: ?>
            <div class="alert alert-warning">
                <?= $e($policy['reason'] ?? '') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($reviewEligibility['allowed'])): ?>
            <hr style="border:0;border-top:1px solid var(--border);margin:18px 0;">
            <h3 class="card-title"><?= $e($t('bookings.rate_completed_title')) ?></h3>
            <p class="text-muted mb-2"><?= $e($t('bookings.rate_completed_desc')) ?></p>
            <a class="btn btn-primary" href="<?= $e($url('/client/reviews.php?venue_id=' . (int) ($booking['venue_id'] ?? 0) . '#review-form')) ?>"><?= $e($t('bookings.leave_review')) ?></a>
        <?php endif; ?>
    </section>
</div>
