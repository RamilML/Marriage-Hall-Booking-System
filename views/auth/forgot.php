<div class="card" style="max-width: 480px; margin: 0 auto;">
    <h1 class="page-title"><?= $e($t('forgot.title')) ?></h1>
    <p class="subtitle mb-3"><?= $e($t('forgot.subtitle')) ?></p>

    <form method="post" action="<?= $e($url('/auth/forgot.php')) ?>">
        <?= $csrfField ?>

        <div class="form-group">
            <label class="form-label" for="forgot_email"><?= $e($t('auth.email')) ?></label>
            <input class="form-control" type="email" id="forgot_email" name="email" value="<?= $e($oldVal('email')) ?>" required autocomplete="email">
            <?php if ($err = $fieldError('email')): ?>
                <div class="form-error"><?= $e($err) ?></div>
            <?php endif; ?>
        </div>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary"><?= $e($t('forgot.submit')) ?></button>
            <a class="btn btn-secondary" href="<?= $e($url('/auth/login.php')) ?>"><?= $e($t('forgot.back_login')) ?></a>
        </div>
    </form>
</div>
