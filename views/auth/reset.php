<div class="card" style="max-width: 480px; margin: 0 auto;">
    <h1 class="page-title"><?= $e($t('reset.title')) ?></h1>
    <p class="subtitle mb-3"><?= $e($t('reset.subtitle')) ?></p>

    <form method="post" action="<?= $e($url('/auth/reset.php')) ?>">
        <?= $csrfField ?>
        <input type="hidden" name="token" value="<?= $e($token ?? '') ?>">

        <div class="form-group">
            <label class="form-label" for="reset_password"><?= $e($t('cabinet.new_password')) ?></label>
            <input class="form-control" type="password" id="reset_password" name="password" required autocomplete="new-password">
            <div class="form-hint"><?= $e($t('auth.password_hint')) ?></div>
            <?php if ($err = $fieldError('password')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="reset_password_confirmation"><?= $e($t('cabinet.confirm_new_password')) ?></label>
            <input class="form-control" type="password" id="reset_password_confirmation" name="password_confirmation" required autocomplete="new-password">
            <?php if ($err = $fieldError('password_confirmation')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary"><?= $e($t('reset.submit')) ?></button>
        </div>
    </form>
</div>
