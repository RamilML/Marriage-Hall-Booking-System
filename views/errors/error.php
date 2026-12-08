<div class="card" style="max-width: 560px; margin: 24px auto;">
    <h1 class="page-title"><?= $e($t('error.title', ['status' => (int) ($status ?? 500)])) ?></h1>
    <p class="mt-2"><?= $e($message ?? $t('error.server')) ?></p>
    <div class="row-actions mt-3">
        <?php if (!empty($currentUser) && ($currentUser['role'] ?? '') === 'admin'): ?>
            <a class="btn btn-primary" href="<?= $e($url('/admin/dashboard.php')) ?>"><?= $e($t('nav.admin')) ?></a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= $e($url('/client/reviews.php')) ?>"><?= $e($t('nav.reviews')) ?></a>
            <a class="btn btn-secondary" href="<?= $e($url('/client/profile.php')) ?>"><?= $e($t('error.to_cabinet')) ?></a>
        <?php endif; ?>
    </div>
</div>
