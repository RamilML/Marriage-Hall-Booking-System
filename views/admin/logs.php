<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('admin.logs_title')) ?></h1>
        <p class="subtitle"><?= $e($t('admin.logs_subtitle', ['total' => (int) $total])) ?></p>
    </div>
</div>

<form class="filter-bar" method="get" action="<?= $e($url('/admin/logs.php')) ?>">
    <select class="form-control" name="action">
        <option value=""><?= $e($t('admin.logs_all_actions')) ?></option>
        <?php foreach ($actions as $act): ?>
            <option value="<?= $e($act) ?>" <?= $actionFilter === $act ? 'selected' : '' ?>><?= $e($act) ?></option>
        <?php endforeach; ?>
    </select>
    <select class="form-control" name="target_type">
        <option value=""><?= $e($t('admin.logs_all_targets')) ?></option>
        <option value="venue" <?= $targetTypeFilter === 'venue' ? 'selected' : '' ?>>venue</option>
        <option value="user" <?= $targetTypeFilter === 'user' ? 'selected' : '' ?>>user</option>
        <option value="review" <?= $targetTypeFilter === 'review' ? 'selected' : '' ?>>review</option>
        <option value="booking" <?= $targetTypeFilter === 'booking' ? 'selected' : '' ?>>booking</option>
    </select>
    <button type="submit" class="btn btn-secondary"><?= $e($t('common.filter')) ?></button>
</form>

<div class="card table-wrap">
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Дата</th>
            <th>Администратор</th>
            <th>Действие</th>
            <th>Объект</th>
            <th>Детали</th>
            <th>IP</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td>#<?= (int) $log['id'] ?></td>
                <td><?= $e($log['created_at'] ?? '') ?></td>
                <td><?= $e($log['admin_name'] ?? '') ?></td>
                <td><code><?= $e($log['action'] ?? '') ?></code></td>
                <td><?= $e($log['target_type'] ?? '') ?> #<?= $e($log['target_id'] ?? '') ?></td>
                <td><code><?= $e($log['details'] ?? '') ?></code></td>
                <td><?= $e($log['ip_address'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
