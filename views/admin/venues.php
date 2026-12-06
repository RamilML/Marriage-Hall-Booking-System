<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('admin.venues_title')) ?></h1>
        <p class="subtitle"><?= $e($t('admin.venues_subtitle')) ?></p>
    </div>
</div>

<div class="filter-tabs">
    <a class="tab-link<?= $statusFilter === '' ? ' active' : '' ?>" href="<?= $e($url('/admin/venues.php')) ?>"><?= $e($t('common.all')) ?> (<?= (int) ($counts['total'] ?? 0) ?>)</a>
    <a class="tab-link<?= $statusFilter === 'pending' ? ' active' : '' ?>" href="<?= $e($url('/admin/venues.php?status=pending')) ?>"><?= $e($t('status.pending')) ?> (<?= (int) ($counts['pending'] ?? 0) ?>)</a>
    <a class="tab-link<?= $statusFilter === 'approved' ? ' active' : '' ?>" href="<?= $e($url('/admin/venues.php?status=approved')) ?>"><?= $e($t('status.approved')) ?> (<?= (int) ($counts['approved'] ?? 0) ?>)</a>
    <a class="tab-link<?= $statusFilter === 'rejected' ? ' active' : '' ?>" href="<?= $e($url('/admin/venues.php?status=rejected')) ?>"><?= $e($t('status.rejected')) ?> (<?= (int) ($counts['rejected'] ?? 0) ?>)</a>
</div>

<form class="filter-bar" method="get" action="<?= $e($url('/admin/venues.php')) ?>">
    <?php if ($statusFilter !== ''): ?>
        <input type="hidden" name="status" value="<?= $e($statusFilter) ?>">
    <?php endif; ?>
    <input class="form-control" type="text" name="q" value="<?= $e($search) ?>" placeholder="<?= $e($t('admin.venues_search')) ?>">
    <button type="submit" class="btn btn-secondary"><?= $e($t('common.search')) ?></button>
</form>

<?php if (empty($venues)): ?>
    <div class="card"><p class="text-muted"><?= $e($t('home.no_venues')) ?></p></div>
<?php else: ?>
    <div class="stack-md">
        <?php foreach ($venues as $v): ?>
            <?php
            $vid = (int) $v['id'];
            $st = (string) ($v['status'] ?? 'pending');
            $owner = $owners[(int) ($v['owner_id'] ?? 0)] ?? null;
            ?>
            <article class="card">
                <div class="page-header mb-2">
                    <div>
                        <h2 class="card-title" style="margin:0;">#<?= $vid ?> — <?= $e($localized($v, 'name')) ?></h2>
                        <div class="text-muted" style="font-size:0.9rem;">
                            <?= $e($v['city'] ?? '') ?>, <?= $e($v['district'] ?? '') ?>, <?= $e($v['address'] ?? '') ?> • <?= $e($t('home.capacity')) ?>: <?= (int) ($v['capacity_min'] ?? 0) ?>–<?= (int) ($v['capacity_max'] ?? 0) ?>
                        </div>
                    </div>
                    <span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span>
                </div>

                <p><?= $e($localized($v, 'description')) ?></p>
                <div class="text-muted mb-2" style="font-size:0.87rem;">
                    <?= $e($t('admin.venues_owner')) ?>: <?= $e($owner['full_name'] ?? ('ID #' . (int) ($v['owner_id'] ?? 0))) ?>
                    <?php if (!empty($owner['email'])): ?>
                        (<?= $e($owner['email']) ?>)
                    <?php endif; ?>
                </div>

                <?php if ($st === 'rejected' && !empty($v['rejection_reason'])): ?>
                    <div class="alert alert-error mb-2">
                        <strong><?= $e($t('bookings.cancel_reason_label')) ?>:</strong> <?= $e($v['rejection_reason']) ?>
                    </div>
                <?php endif; ?>

                <div class="row-actions">
                    <?php if ($st !== 'approved'): ?>
                        <form method="post" action="<?= $e($url('/admin/venues.php')) ?>" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="venue_id" value="<?= $vid ?>">
                            <input type="hidden" name="decision" value="approve">
                            <button type="submit" class="btn btn-success btn-sm"><?= $e($t('admin.venues_approve')) ?></button>
                        </form>
                    <?php endif; ?>

                    <?php if ($st !== 'pending'): ?>
                        <form method="post" action="<?= $e($url('/admin/venues.php')) ?>" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="venue_id" value="<?= $vid ?>">
                            <input type="hidden" name="decision" value="pending">
                            <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('admin.venues_pending')) ?></button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="<?= $e($url('/admin/venues.php')) ?>" class="row-actions">
                        <?= $csrfField ?>
                        <input type="hidden" name="venue_id" value="<?= $vid ?>">
                        <input type="hidden" name="decision" value="reject">
                        <input class="form-control" style="width:280px;" type="text" name="reason" placeholder="<?= $e($t('admin.venues_reject_placeholder')) ?>" required minlength="5">
                        <button type="submit" class="btn btn-danger btn-sm"><?= $e($t('admin.venues_reject')) ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
