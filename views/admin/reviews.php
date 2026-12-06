<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('admin.reviews_title')) ?></h1>
        <p class="subtitle"><?= $e($t('common.all')) ?>: <?= (int) $total ?></p>
    </div>
</div>

<form class="filter-bar" method="get" action="<?= $e($url('/admin/reviews.php')) ?>">
    <select class="form-control" name="venue_id">
        <option value="0"><?= $e($t('admin.reviews_all_venues')) ?></option>
        <?php foreach ($venues as $v): ?>
            <option value="<?= (int) $v['id'] ?>" <?= (int) $venueFilter === (int) $v['id'] ? 'selected' : '' ?>>
                <?= $e($localized($v, 'name')) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select class="form-control" name="status">
        <option value=""><?= $e($t('admin.users_all_statuses')) ?></option>
        <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>><?= $e($t('status.published')) ?></option>
        <option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>><?= $e($t('status.hidden')) ?></option>
    </select>
    <button type="submit" class="btn btn-secondary"><?= $e($t('common.filter')) ?></button>
</form>

<?php if (empty($reviews)): ?>
    <div class="card"><p class="text-muted"><?= $e($t('reviews.empty')) ?></p></div>
<?php else: ?>
    <div class="stack-md">
        <?php foreach ($reviews as $rev): ?>
            <?php
            $rid = (int) $rev['id'];
            $vid = (int) ($rev['venue_id'] ?? 0);
            $vRow = $venueMap[$vid] ?? null;
            $vName = $vRow !== null ? $localized($vRow, 'name') : ('#' . $vid);
            $st = (string) ($rev['status'] ?? 'published');
            ?>
            <article class="card">
                <div class="page-header mb-2">
                    <div>
                        <strong>#<?= $rid ?> • <?= $e($rev['author_name'] ?? '') ?></strong> (<?= $e($rev['author_email'] ?? '') ?>)
                        <div class="text-muted" style="font-size:0.87rem;"><?= $e($t('bookings.venue_label')) ?>: <?= $e($vName) ?> • #<?= (int) ($rev['booking_id'] ?? 0) ?></div>
                    </div>
                    <div class="row-actions">
                        <span class="stars"><?= str_repeat('★', (int) $rev['rating']) ?></span>
                        <span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span>
                    </div>
                </div>
                <?php if (!empty($rev['title'])): ?>
                    <div style="font-weight:600;"><?= $e($rev['title']) ?></div>
                <?php endif; ?>
                <p><?= nl2br($e($rev['comment'] ?? '')) ?></p>
                <div class="row-actions">
                    <?php if ($st !== 'published'): ?>
                        <form method="post" action="<?= $e($url('/admin/reviews.php')) ?>" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="review_id" value="<?= $rid ?>">
                            <input type="hidden" name="action" value="publish">
                            <button type="submit" class="btn btn-success btn-sm"><?= $e($t('admin.reviews_publish')) ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($st !== 'hidden'): ?>
                        <form method="post" action="<?= $e($url('/admin/reviews.php')) ?>" class="row-actions">
                            <?= $csrfField ?>
                            <input type="hidden" name="review_id" value="<?= $rid ?>">
                            <input type="hidden" name="action" value="hide">
                            <input class="form-control" style="width:220px;" type="text" name="note" placeholder="<?= $e($t('admin.reviews_hide_reason')) ?>">
                            <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('admin.reviews_hide')) ?></button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="<?= $e($url('/admin/reviews.php')) ?>" class="inline-form" data-confirm="<?= $e($t('reviews.delete_confirm')) ?>">
                        <?= $csrfField ?>
                        <input type="hidden" name="review_id" value="<?= $rid ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-danger btn-sm"><?= $e($t('common.delete')) ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
