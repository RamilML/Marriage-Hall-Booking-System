<?php
$current = $currentPath ?? '/admin/dashboard.php';
?>
<nav class="admin-tabs" aria-label="Разделы администратора">
    <a class="tab-link<?= $current === '/admin/dashboard.php' ? ' active' : '' ?>" href="<?= $e($url('/admin/dashboard.php')) ?>"><?= $e($t('admin.nav_overview')) ?></a>
    <a class="tab-link<?= $current === '/admin/venues.php' ? ' active' : '' ?>" href="<?= $e($url('/admin/venues.php')) ?>"><?= $e($t('admin.nav_venues')) ?></a>
    <a class="tab-link<?= $current === '/admin/users.php' ? ' active' : '' ?>" href="<?= $e($url('/admin/users.php')) ?>"><?= $e($t('admin.nav_users')) ?></a>
    <a class="tab-link<?= $current === '/admin/reviews.php' ? ' active' : '' ?>" href="<?= $e($url('/admin/reviews.php')) ?>"><?= $e($t('admin.nav_reviews')) ?></a>
    <a class="tab-link<?= $current === '/admin/logs.php' ? ' active' : '' ?>" href="<?= $e($url('/admin/logs.php')) ?>"><?= $e($t('admin.nav_logs')) ?></a>
    <a class="tab-link<?= $current === '/admin/integration.php' ? ' active' : '' ?>" href="<?= $e($url('/admin/integration.php')) ?>"><?= $e($t('admin.nav_integration')) ?></a>
</nav>
