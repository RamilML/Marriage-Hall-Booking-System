<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('cabinet.settings_title')) ?></h1>
        <p class="subtitle"><?= $e($t('cabinet.settings_subtitle')) ?></p>
    </div>
    <?php if (($user['role'] ?? '') === 'admin'): ?>
        <a class="btn btn-secondary" href="<?= $e($url('/admin/dashboard.php')) ?>"><?= $e($t('admin.back_panel')) ?></a>
    <?php else: ?>
        <a class="btn btn-secondary" href="<?= $e($url('/client/profile.php')) ?>"><?= $e($t('bookings.back_cabinet')) ?></a>
    <?php endif; ?>
</div>

<?php $verifyRedirect = '/client/settings.php'; require __DIR__ . '/_verify_banner.php'; ?>

<div class="grid grid-2">
    <section class="card">
        <h2 class="card-title"><?= $e($t('cabinet.edit_profile')) ?></h2>
        <form method="post" action="<?= $e($url('/client/settings.php')) ?>">
            <?= $csrfField ?>
            <input type="hidden" name="action" value="profile">

            <div class="form-group">
                <label class="form-label" for="prof_name"><?= $e($t('auth.full_name')) ?></label>
                <input class="form-control" type="text" id="prof_name" name="full_name" value="<?= $e($oldVal('full_name', (string) ($user['full_name'] ?? ''))) ?>" required>
                <?php if ($err = $fieldError('full_name')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="prof_email"><?= $e($t('auth.email')) ?></label>
                <input class="form-control" type="email" id="prof_email" name="email" value="<?= $e($oldVal('email', (string) ($user['email'] ?? ''))) ?>" required>
                <?php if ($err = $fieldError('email')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="prof_phone"><?= $e($t('auth.phone')) ?></label>
                <input class="form-control" type="tel" id="prof_phone" name="phone" value="<?= $e($oldVal('phone', (string) ($user['phone'] ?? ''))) ?>">
                <?php if ($err = $fieldError('phone')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary"><?= $e($t('cabinet.save_profile')) ?></button>
        </form>
    </section>

    <section class="card">
        <h2 class="card-title"><?= $e($t('cabinet.change_password')) ?></h2>
        <form method="post" action="<?= $e($url('/client/settings.php')) ?>">
            <?= $csrfField ?>
            <input type="hidden" name="action" value="password">

            <div class="form-group">
                <label class="form-label" for="cur_pass"><?= $e($t('cabinet.current_password')) ?></label>
                <input class="form-control" type="password" id="cur_pass" name="current_password" required>
                <?php if ($err = $fieldError('current_password')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="new_pass"><?= $e($t('cabinet.new_password')) ?></label>
                <input class="form-control" type="password" id="new_pass" name="new_password" required minlength="8">
                <?php if ($err = $fieldError('new_password')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="conf_pass"><?= $e($t('cabinet.confirm_new_password')) ?></label>
                <input class="form-control" type="password" id="conf_pass" name="new_password_confirmation" required minlength="8">
                <?php if ($err = $fieldError('new_password_confirmation')): ?>
                    <div class="form-error"><?= $e($err) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-secondary"><?= $e($t('cabinet.update_password')) ?></button>
        </form>
    </section>
</div>
