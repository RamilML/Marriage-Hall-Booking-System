<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('admin.title')) ?></h1>
        <p class="subtitle"><?= $e($t('admin.subtitle')) ?></p>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('admin.stat_users')) ?></div>
        <div class="stat-value"><?= (int) ($stats['users']['total'] ?? 0) ?></div>
        <div class="text-muted" style="font-size:0.84rem;"><?= (int) ($stats['users']['active'] ?? 0) ?> / <?= (int) ($stats['users']['blocked'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('admin.stat_venues_pending')) ?></div>
        <div class="stat-value"><?= (int) ($stats['venues']['pending'] ?? 0) ?></div>
        <div class="text-muted" style="font-size:0.84rem;"><?= $e($t('admin.stat_venues_total')) ?>: <?= (int) ($stats['venues']['total'] ?? 0) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('admin.stat_reviews')) ?></div>
        <div class="stat-value"><?= (int) ($stats['reviews']['published'] ?? 0) ?></div>
        <div class="text-muted" style="font-size:0.84rem;"><?= $e($t('admin.stat_avg_rating')) ?>: ★ <?= number_format((float) ($stats['reviews']['average'] ?? 0), 2) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $e($t('admin.stat_notifications')) ?></div>
        <div class="stat-value"><?= (int) ($stats['notifications_total'] ?? 0) ?></div>
    </div>
</div>

<div class="grid grid-2">
    <section class="card">
        <div class="page-header mb-2">
            <h2 class="card-title" style="margin:0;"><?= $e($t('admin.pending_venues')) ?></h2>
            <a href="<?= $e($url('/admin/venues.php?status=pending')) ?>"><?= $e($t('common.all')) ?> →</a>
        </div>
        <?php if (empty($stats['pending_venues'])): ?>
            <p class="text-muted"><?= $e($t('admin.pending_empty')) ?></p>
        <?php else: ?>
            <div class="stack-sm">
                <?php foreach ($stats['pending_venues'] as $v): ?>
                    <div style="border-bottom:1px solid var(--border); padding-bottom:10px;">
                        <strong><?= $e($localized($v, 'name')) ?></strong> (<?= $e($v['city'] ?? '') ?>)
                        <div class="text-muted" style="font-size:0.85rem;"><?= $e($v['address'] ?? '') ?></div>
                        <div class="row-actions mt-2">
                            <form method="post" action="<?= $e($url('/admin/venues.php')) ?>" class="inline-form">
                                <?= $csrfField ?>
                                <input type="hidden" name="venue_id" value="<?= (int) $v['id'] ?>">
                                <input type="hidden" name="decision" value="approve">
                                <button type="submit" class="btn btn-success btn-sm"><?= $e($t('admin.venues_approve')) ?></button>
                            </form>
                            <a class="btn btn-secondary btn-sm" href="<?= $e($url('/admin/venues.php')) ?>"><?= $e($t('common.details')) ?></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="page-header mb-2">
            <h2 class="card-title" style="margin:0;"><?= $e($t('admin.recent_logs')) ?></h2>
            <a href="<?= $e($url('/admin/logs.php')) ?>"><?= $e($t('common.all')) ?> →</a>
        </div>
        <?php if (empty($stats['recent_logs'])): ?>
            <p class="text-muted"><?= $e($t('admin.logs_empty')) ?></p>
        <?php else: ?>
            <div class="stack-sm">
                <?php foreach ($stats['recent_logs'] as $log): ?>
                    <div style="border-bottom:1px solid var(--border); padding-bottom:8px;">
                        <strong><?= $e($log['action'] ?? '') ?></strong>
                        <span class="text-muted">• <?= $e($log['target_type'] ?? '') ?> #<?= $e($log['target_id'] ?? '') ?></span>
                        <div class="text-muted" style="font-size:0.84rem;">
                            <?= $e($log['admin_name'] ?? '') ?> • <?= $e($log['created_at'] ?? '') ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
