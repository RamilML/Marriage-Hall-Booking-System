<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('notif.title')) ?></h1>
        <p class="subtitle"><?= $e($t('notif.subtitle')) ?></p>
    </div>
    <div class="row-actions">
        <form method="post" action="<?= $e($url('/client/notifications.php')) ?>" class="inline-form" data-ajax-action="mark_all_read">
            <?= $csrfField ?>
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('notif.mark_all')) ?></button>
        </form>
        <a class="btn btn-secondary btn-sm" href="<?= $e($url('/client/profile.php')) ?>"><?= $e($t('bookings.back_cabinet')) ?></a>
    </div>
</div>

<div class="filter-tabs">
    <a class="tab-link<?= !$onlyUnread ? ' active' : '' ?>" href="<?= $e($url('/client/notifications.php')) ?>"><?= $e($t('notif.filter_all')) ?></a>
    <a class="tab-link<?= $onlyUnread ? ' active' : '' ?>" href="<?= $e($url('/client/notifications.php?filter=unread')) ?>"><?= $e($t('notif.filter_unread')) ?></a>
</div>

<?php if (empty($notifications)): ?>
    <div class="card">
        <p class="text-muted"><?= $e($t('notif.empty')) ?></p>
    </div>
<?php else: ?>
    <div class="stack-md" id="notifications-list">
        <?php foreach ($notifications as $n): ?>
            <?php
            $nid = (int) ($n['id'] ?? 0);
            $isRead = (int) ($n['is_read'] ?? 0) === 1;
            ?>
            <article class="card<?= !$isRead ? ' notification-unread' : '' ?>" data-notification-id="<?= $nid ?>">
                <div class="page-header mb-2">
                    <div>
                        <strong><?= $e($n['title'] ?? '') ?></strong>
                        <?php if (!$isRead): ?>
                            <span class="badge badge-pending notif-badge"><?= $e($t('notif.badge_new')) ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="text-muted" style="font-size:0.85rem;"><?= $e($n['created_at'] ?? '') ?></span>
                </div>
                <p><?= nl2br($e($n['message'] ?? '')) ?></p>
                <div class="row-actions mt-2">
                    <?php if (!empty($n['action_url'])): ?>
                        <a class="btn btn-primary btn-sm" href="<?= $e($url($n['action_url'])) ?>"><?= $e($t('common.open')) ?></a>
                    <?php endif; ?>
                    <?php if (!$isRead): ?>
                        <form method="post" action="<?= $e($url('/client/notifications.php')) ?>" class="inline-form" data-ajax-action="mark_read" data-id="<?= $nid ?>">
                            <?= $csrfField ?>
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="id" value="<?= $nid ?>">
                            <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('notif.mark_read')) ?></button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="<?= $e($url('/client/notifications.php')) ?>" class="inline-form" data-ajax-action="delete" data-id="<?= $nid ?>">
                        <?= $csrfField ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $nid ?>">
                        <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('common.delete')) ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
