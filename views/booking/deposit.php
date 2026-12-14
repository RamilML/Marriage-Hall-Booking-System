<link rel="stylesheet" href="<?= $e($url('/assets/css/booking.css')) ?>">
<div class="toi-booking">
<?php
$bid = (int) $booking['id'];
$st = (string) $booking['status'];
$amount = (float) $booking['deposit_amount'];
$canPay = $payment === null && $st === 'confirmed' && $amount > 0;
?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('booking.dep_title')) ?> #<?= $bid ?></h1>
        <p class="subtitle"><?= $e($t('booking.dep_subtitle')) ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= $e($url('/booking/my_bookings.php')) ?>"><?= $e($t('bookings.back_list')) ?></a>
</div>

<div class="card">
    <table>
        <tbody>
        <tr>
            <th><?= $e($t('bookings.venue_label')) ?></th>
            <td><?= $e($localized($booking, 'venue_name')) ?></td>
        </tr>
        <tr>
            <th><?= $e($t('bookings.event_date_label')) ?></th>
            <td><?= $e($booking['event_date'] ?? '') ?></td>
        </tr>
        <tr>
            <th><?= $e($t('bookings.col_status')) ?></th>
            <td><span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span></td>
        </tr>
        <tr>
            <th><?= $e($t('bookings.total_label')) ?></th>
            <td><?= number_format((float) ($booking['total_price'] ?? 0), 0, '.', ' ') ?> <?= $e($t('common.currency')) ?></td>
        </tr>
        <tr>
            <th><?= $e($t('booking.dep_amount')) ?></th>
            <td><strong><?= number_format($amount, 0, '.', ' ') ?> <?= $e($t('common.currency')) ?></strong></td>
        </tr>
        </tbody>
    </table>
</div>

<div class="card mt-3">
    <?php if ($payment !== null): ?>
        <div class="alert alert-success"><?= $e($t('booking.dep_paid')) ?></div>
        <p><?= $e($t('booking.dep_paid_at')) ?>: <?= $e($payment['paid_at'] ?? '') ?></p>
        <p><?= $e($t('booking.dep_ref')) ?>: <strong><?= $e($payment['transaction_ref'] ?? '') ?></strong></p>
    <?php elseif ($canPay): ?>
        <p class="text-muted"><?= $e($t('booking.dep_demo_note')) ?></p>
        <form method="post" action="<?= $e($url('/booking/deposit.php')) ?>">
            <?= $csrfField ?>
            <input type="hidden" name="booking_id" value="<?= $bid ?>">
            <button type="submit" class="btn btn-primary"><?= $e($t('booking.dep_pay_btn')) ?></button>
        </form>
    <?php elseif ($amount <= 0): ?>
        <p class="text-muted"><?= $e($t('booking.dep_err_none')) ?></p>
    <?php else: ?>
        <div class="alert alert-warning"><?= $e($t('booking.dep_unpaid')) ?></div>
        <p class="text-muted"><?= $e($t('booking.dep_err_status')) ?></p>
    <?php endif; ?>
</div>
</div>