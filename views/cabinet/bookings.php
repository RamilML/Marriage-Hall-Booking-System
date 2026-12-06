<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('bookings.title')) ?></h1>
        <p class="subtitle"><?= $e($t('bookings.subtitle', ['hours' => (int) ($minCancelHours ?? 72)])) ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= $e($url('/client/profile.php')) ?>"><?= $e($t('bookings.back_cabinet')) ?></a>
</div>

<div class="filter-tabs">
    <a class="tab-link<?= $statusFilter === '' ? ' active' : '' ?>" href="<?= $e($url('/booking/my_bookings.php')) ?>"><?= $e($t('common.all')) ?> (<?= (int) ($counts['total'] ?? 0) ?>)</a>
    <a class="tab-link<?= $statusFilter === 'pending' ? ' active' : '' ?>" href="<?= $e($url('/booking/my_bookings.php?status=pending')) ?>"><?= $e($t('status.pending')) ?> (<?= (int) ($counts['pending'] ?? 0) ?>)</a>
    <a class="tab-link<?= $statusFilter === 'confirmed' ? ' active' : '' ?>" href="<?= $e($url('/booking/my_bookings.php?status=confirmed')) ?>"><?= $e($t('status.confirmed')) ?> (<?= (int) ($counts['confirmed'] ?? 0) ?>)</a>
    <a class="tab-link<?= $statusFilter === 'completed' ? ' active' : '' ?>" href="<?= $e($url('/booking/my_bookings.php?status=completed')) ?>"><?= $e($t('status.completed')) ?> (<?= (int) ($counts['completed'] ?? 0) ?>)</a>
    <a class="tab-link<?= $statusFilter === 'cancelled' ? ' active' : '' ?>" href="<?= $e($url('/booking/my_bookings.php?status=cancelled')) ?>"><?= $e($t('status.cancelled')) ?> (<?= (int) ($counts['cancelled'] ?? 0) ?>)</a>
</div>

<?php if (empty($bookings)): ?>
    <div class="card">
        <p class="text-muted"><?= $e($t('bookings.not_found_filter')) ?></p>
    </div>
<?php else: ?>
    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th><?= $e($t('bookings.col_id')) ?></th>
                <th><?= $e($t('bookings.col_venue')) ?></th>
                <th><?= $e($t('bookings.col_date')) ?></th>
                <th><?= $e($t('bookings.col_guests')) ?></th>
                <th><?= $e($t('bookings.col_total')) ?></th>
                <th><?= $e($t('bookings.col_status')) ?></th>
                <th><?= $e($t('bookings.col_actions')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <?php
                $bid = (int) $b['id'];
                $st = (string) ($b['status'] ?? 'pending');
                $policy = $policies[$bid] ?? ['allowed' => false, 'reason' => ''];
                $canReview = $reviewEligibility[$bid]['allowed'] ?? false;
                ?>
                <tr>
                    <td><strong>#<?= $bid ?></strong></td>
                    <td>
                        <strong><?= $e($localized($b, 'venue_name')) ?></strong><br>
                        <span class="text-muted"><?= $e($b['hall_name'] ?? '') ?></span>
                    </td>
                    <td><?= $e($b['event_date'] ?? '') ?></td>
                    <td><?= (int) ($b['guests_count'] ?? 0) ?></td>
                    <td><?= number_format((float) ($b['total_price'] ?? 0), 0, '.', ' ') ?> <?= $e($t('common.currency')) ?></td>
                    <td>
                        <span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span>
                    </td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-secondary btn-sm" href="<?= $e($url('/booking/my_bookings.php?id=' . $bid)) ?>"><?= $e($t('common.details')) ?></a>
                            <?php if ($policy['allowed']): ?>
                                <a class="btn btn-danger btn-sm" href="<?= $e($url('/booking/my_bookings.php?id=' . $bid . '#cancel-form')) ?>"><?= $e($t('bookings.cancel_btn')) ?></a>
                            <?php endif; ?>
                            <?php if ($canReview): ?>
                                <a class="btn btn-primary btn-sm" href="<?= $e($url('/client/reviews.php?venue_id=' . (int) ($b['venue_id'] ?? 0) . '#review-form')) ?>"><?= $e($t('bookings.leave_review')) ?></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
