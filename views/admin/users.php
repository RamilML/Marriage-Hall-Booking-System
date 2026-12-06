<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('admin.users_title')) ?></h1>
        <p class="subtitle"><?= $e($t('common.all')) ?>: <?= (int) ($counts['total'] ?? 0) ?> • <?= $e($t('status.active')) ?>: <?= (int) ($counts['active'] ?? 0) ?> • <?= $e($t('status.blocked')) ?>: <?= (int) ($counts['blocked'] ?? 0) ?></p>
    </div>
</div>

<section class="card mb-3">
    <h2 class="card-title"><?= $e($t('admin.users_add')) ?></h2>
    <form method="post" action="<?= $e($url('/admin/users.php')) ?>">
        <?= $csrfField ?>
        <input type="hidden" name="action" value="create">
        <div class="grid grid-4">
            <div class="form-group">
                <label class="form-label"><?= $e($t('auth.full_name')) ?></label>
                <input class="form-control" type="text" name="full_name" value="<?= $e($oldVal('full_name')) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label"><?= $e($t('auth.email')) ?></label>
                <input class="form-control" type="email" name="email" value="<?= $e($oldVal('email')) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label"><?= $e($t('admin.users_col_role')) ?></label>
                <select class="form-control" name="role">
                    <option value="client"><?= $e($t('role.client')) ?></option>
                    <option value="restaurant_owner"><?= $e($t('role.restaurant_owner')) ?></option>
                    <option value="admin"><?= $e($t('role.admin')) ?></option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label"><?= $e($t('auth.password')) ?></label>
                <input class="form-control" type="password" name="password" required minlength="8">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><?= $e($t('admin.users_create_btn')) ?></button>
    </form>
</section>

<form class="filter-bar" method="get" action="<?= $e($url('/admin/users.php')) ?>">
    <input class="form-control" type="text" name="q" value="<?= $e($q) ?>" placeholder="<?= $e($t('admin.users_search')) ?>">
    <select class="form-control" name="role">
        <option value=""><?= $e($t('admin.users_all_roles')) ?></option>
        <option value="client" <?= $roleFilter === 'client' ? 'selected' : '' ?>><?= $e($t('role.client')) ?></option>
        <option value="restaurant_owner" <?= $roleFilter === 'restaurant_owner' ? 'selected' : '' ?>><?= $e($t('role.restaurant_owner')) ?></option>
        <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>><?= $e($t('role.admin')) ?></option>
    </select>
    <select class="form-control" name="status">
        <option value=""><?= $e($t('admin.users_all_statuses')) ?></option>
        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>><?= $e($t('status.active')) ?></option>
        <option value="blocked" <?= $statusFilter === 'blocked' ? 'selected' : '' ?>><?= $e($t('status.blocked')) ?></option>
    </select>
    <button type="submit" class="btn btn-secondary"><?= $e($t('common.filter')) ?></button>
</form>

<div class="card table-wrap">
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th><?= $e($t('admin.users_col_user')) ?></th>
            <th><?= $e($t('admin.users_col_role')) ?></th>
            <th><?= $e($t('admin.users_col_status')) ?></th>
            <th><?= $e($t('admin.users_col_role_manage')) ?></th>
            <th><?= $e($t('admin.users_col_block')) ?></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <?php
            $uid = (int) $u['id'];
            $st = (string) ($u['status'] ?? 'active');
            $uRole = (string) ($u['role'] ?? 'client');
            ?>
            <tr>
                <td>#<?= $uid ?></td>
                <td>
                    <strong><?= $e($u['full_name'] ?? '') ?></strong><br>
                    <span class="text-muted"><?= $e($u['email'] ?? '') ?></span>
                    <?php if (!empty($u['phone'])): ?>
                        <br><span class="text-muted"><?= $e($u['phone']) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= $e($t('role.' . $uRole)) ?></td>
                <td>
                    <span class="badge badge-<?= $e($st) ?>"><?= $e($t('status.' . $st)) ?></span>
                    <?php if ($st === 'blocked' && !empty($u['blocked_reason'])): ?>
                        <div class="text-muted" style="font-size:0.82rem;margin-top:4px;"><?= $e($u['blocked_reason']) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" action="<?= $e($url('/admin/users.php')) ?>" class="row-actions">
                        <?= $csrfField ?>
                        <input type="hidden" name="action" value="role">
                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                        <select class="form-control" style="width:auto;" name="role">
                            <option value="client" <?= $uRole === 'client' ? 'selected' : '' ?>><?= $e($t('role.client')) ?></option>
                            <option value="restaurant_owner" <?= $uRole === 'restaurant_owner' ? 'selected' : '' ?>><?= $e($t('role.restaurant_owner')) ?></option>
                            <option value="admin" <?= $uRole === 'admin' ? 'selected' : '' ?>><?= $e($t('role.admin')) ?></option>
                        </select>
                        <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('admin.users_change_role')) ?></button>
                    </form>
                </td>
                <td>
                    <?php if ($st === 'active'): ?>
                        <form method="post" action="<?= $e($url('/admin/users.php')) ?>" class="row-actions">
                            <?= $csrfField ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                            <input type="hidden" name="status" value="blocked">
                            <input class="form-control" style="width:180px;" type="text" name="reason" placeholder="<?= $e($t('admin.users_block_reason')) ?>" required minlength="3">
                            <button type="submit" class="btn btn-danger btn-sm"><?= $e($t('admin.users_block_btn')) ?></button>
                        </form>
                    <?php else: ?>
                        <form method="post" action="<?= $e($url('/admin/users.php')) ?>" class="inline-form">
                            <?= $csrfField ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                            <input type="hidden" name="status" value="active">
                            <button type="submit" class="btn btn-success btn-sm"><?= $e($t('admin.users_unblock_btn')) ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
