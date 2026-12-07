<div class="card" style="max-width: 480px; margin: 0 auto;">
    <h1 class="page-title"><?= $e($t('auth.login_title')) ?></h1>
    <p class="subtitle mb-3"><?= $e($t('auth.login_subtitle')) ?></p>

    <form method="post" action="<?= $e($url('/auth/login.php')) ?>">
        <?= $csrfField ?>
        <input type="hidden" name="redirect" value="<?= $e($redirect ?? '/client/profile.php') ?>">

        <div class="hp-field" aria-hidden="true">
            <label for="login_website">Website</label>
            <input type="text" id="login_website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="form-group">
            <label class="form-label" for="login_email"><?= $e($t('auth.email')) ?></label>
            <input class="form-control" type="email" id="login_email" name="email" value="<?= $e($oldVal('email')) ?>" required autocomplete="email">
            <?php if ($err = $fieldError('email')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="login_password"><?= $e($t('auth.password')) ?></label>
            <input class="form-control" type="password" id="login_password" name="password" required autocomplete="current-password">
            <?php if ($err = $fieldError('password')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary"><?= $e($t('auth.login_btn')) ?></button>
            <a class="btn btn-secondary" href="<?= $e($url('/auth/register.php')) ?>"><?= $e($t('auth.create_account')) ?></a>
        </div>
    </form>
</div>
