<div class="card" style="max-width: 540px; margin: 0 auto;">
    <h1 class="page-title"><?= $e($t('auth.register_title')) ?></h1>
    <p class="subtitle mb-3"><?= $e($t('auth.register_subtitle')) ?></p>

    <form method="post" action="<?= $e($url('/auth/register.php')) ?>">
        <?= $csrfField ?>

        <div class="hp-field" aria-hidden="true">
            <input type="text" id="reg_hp_extra" name="hp_extra" value="" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore data-form-type="other">
        </div>

        <div class="form-group">
            <label class="form-label" for="reg_full_name"><?= $e($t('auth.full_name')) ?></label>
            <input class="form-control" type="text" id="reg_full_name" name="full_name" value="<?= $e($oldVal('full_name')) ?>" required minlength="2" maxlength="120">
            <?php if ($err = $fieldError('full_name')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="reg_email"><?= $e($t('auth.email')) ?></label>
            <input class="form-control" type="email" id="reg_email" name="email" value="<?= $e($oldVal('email')) ?>" required maxlength="190">
            <?php if ($err = $fieldError('email')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="reg_phone"><?= $e($t('auth.phone_optional')) ?></label>
            <input class="form-control" type="tel" id="reg_phone" name="phone" value="<?= $e($oldVal('phone')) ?>" placeholder="+996555123456">
            <?php if ($err = $fieldError('phone')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="reg_password"><?= $e($t('auth.password')) ?></label>
            <input class="form-control" type="password" id="reg_password" name="password" required minlength="8" autocomplete="new-password">
            <div class="form-hint"><?= $e($t('auth.password_hint')) ?></div>
            <?php if ($err = $fieldError('password')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="reg_password_conf"><?= $e($t('auth.password_confirm')) ?></label>
            <input class="form-control" type="password" id="reg_password_conf" name="password_confirmation" required minlength="8" autocomplete="new-password">
            <?php if ($err = $fieldError('password_confirmation')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary"><?= $e($t('auth.register_btn')) ?></button>
            <a class="btn btn-secondary" href="<?= $e($url('/auth/login.php')) ?>"><?= $e($t('auth.have_account')) ?></a>
        </div>
    </form>
</div>
