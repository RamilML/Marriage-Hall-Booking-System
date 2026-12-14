<?php if (!empty($user) && empty($user['email_verified_at'])): ?>
    <div class="alert alert-warning mb-3" role="status">
        <?= $e($t('verify.banner', ['email' => (string) ($user['email'] ?? '')])) ?>
        <form method="post" action="<?= $e($url('/auth/verify.php')) ?>" class="mt-2">
            <?= $csrfField ?>
            <input type="hidden" name="redirect" value="<?= $e($verifyRedirect ?? '/client/profile.php') ?>">
            <button type="submit" class="btn btn-secondary"><?= $e($t('verify.resend_btn')) ?></button>
        </form>
    </div>
<?php endif; ?>
