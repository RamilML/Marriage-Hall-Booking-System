<?php
$lang = $currentLang ?? (function_exists('current_lang') ? current_lang() : 'ru');
$path = $currentPath ?? '/';
$query = $currentQuery ?? [];
$bUrl = $baseUrl ?? '';
$switchLang = static function (string $target) use ($translator, $path, $query, $bUrl): string {
    if (isset($translator)) {
        return $translator->switchUrl($path, $query, $target, $bUrl);
    }
    $q = array_merge($query, ['lang' => $target]);
    return rtrim($bUrl, '/') . '/' . ltrim($path, '/') . '?' . http_build_query($q);
};
?>
<!DOCTYPE html>
<html lang="<?= $e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $e($csrfToken ?? '') ?>">
    <meta name="base-url" content="<?= $e($bUrl) ?>">
    <title><?= $e($pageTitle ?? $t('brand.name')) ?></title>
    <link rel="stylesheet" href="<?= $e($url('/assets/css/app.css')) ?>">
    <script src="<?= $e($url('/assets/js/app.js')) ?>" defer></script>
</head>
<body>
<?php
$isAdmin = !empty($currentUser) && ($currentUser['role'] ?? '') === 'admin';
$isOwner = !empty($currentUser) && ($currentUser['role'] ?? '') === 'restaurant_owner';
?>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= $e($url($isAdmin ? '/admin/dashboard.php' : ($isOwner ? '/owner/dashboard.php' : '/'))) ?>">
            <span class="brand-mark">ТЗ</span>
            <span><?= $e($t('brand.name')) ?></span>
        </a>

        <nav class="nav-links" aria-label="Основная навигация">
            <?php if ($isAdmin): ?>
                <a class="nav-link<?= str_starts_with($path, '/admin/') ? ' active' : '' ?>" href="<?= $e($url('/admin/dashboard.php')) ?>"><?= $e($t('nav.admin')) ?></a>
                <a class="nav-link<?= $path === '/client/settings.php' ? ' active' : '' ?>" href="<?= $e($url('/client/settings.php')) ?>"><?= $e($t('cabinet.settings_btn')) ?></a>
                                <form class="inline-form" method="post" action="<?= $e($url('/auth/logout.php')) ?>">
                    <?= $csrfField ?>
                    <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('nav.logout')) ?> (<?= $e($currentUser['full_name'] ?? '') ?>)</button>
                </form>
            <?php elseif ($isOwner): ?>
                <a class="nav-link<?= str_starts_with($path, '/owner/') ? ' active' : '' ?>" href="<?= $e($url('/owner/dashboard.php')) ?>"><?= $e($t('nav.owner')) ?></a>
                <a class="nav-link<?= $path === '/client/reviews.php' ? ' active' : '' ?>" href="<?= $e($url('/client/reviews.php')) ?>"><?= $e($t('nav.reviews')) ?></a>
                <a class="nav-link<?= $path === '/client/notifications.php' ? ' active' : '' ?>" href="<?= $e($url('/client/notifications.php')) ?>">
                    <?= $e($t('nav.notifications')) ?>
                    <span id="nav-unread-count" class="badge-count<?= ($unreadNotificationsCount ?? 0) === 0 ? ' hidden' : '' ?>"><?= (int) ($unreadNotificationsCount ?? 0) ?></span>
                </a>
                <a class="nav-link<?= $path === '/client/settings.php' ? ' active' : '' ?>" href="<?= $e($url('/client/settings.php')) ?>"><?= $e($t('cabinet.settings_btn')) ?></a>
                <form class="inline-form" method="post" action="<?= $e($url('/auth/logout.php')) ?>">
                    <?= $csrfField ?>
                    <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('nav.logout')) ?> (<?= $e($currentUser['full_name'] ?? '') ?>)</button>
                </form>
            <?php elseif (!empty($currentUser)): ?>
                <a class="nav-link<?= ($path === '/' || $path === '/index.php') ? ' active' : '' ?>" href="<?= $e($url('/')) ?>"><?= $e($t('nav.home')) ?></a>
                <a class="nav-link<?= str_starts_with($path, '/client/venue') ? ' active' : '' ?>" href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('nav.catalog')) ?></a>
                <a class="nav-link<?= $path === '/client/reviews.php' ? ' active' : '' ?>" href="<?= $e($url('/client/reviews.php')) ?>"><?= $e($t('nav.reviews')) ?></a>
                <a class="nav-link<?= ($path === '/client/profile.php' || $path === '/client/settings.php') ? ' active' : '' ?>" href="<?= $e($url('/client/profile.php')) ?>"><?= $e($t('nav.cabinet')) ?></a>
                <a class="nav-link<?= $path === '/booking/my_bookings.php' ? ' active' : '' ?>" href="<?= $e($url('/booking/my_bookings.php')) ?>"><?= $e($t('nav.bookings')) ?></a>
                <a class="nav-link<?= $path === '/client/notifications.php' ? ' active' : '' ?>" href="<?= $e($url('/client/notifications.php')) ?>">
                    <?= $e($t('nav.notifications')) ?>
                    <span id="nav-unread-count" class="badge-count<?= ($unreadNotificationsCount ?? 0) === 0 ? ' hidden' : '' ?>"><?= (int) ($unreadNotificationsCount ?? 0) ?></span>
                </a>
                <form class="inline-form" method="post" action="<?= $e($url('/auth/logout.php')) ?>">
                    <?= $csrfField ?>
                    <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('nav.logout')) ?> (<?= $e($currentUser['full_name'] ?? '') ?>)</button>
                </form>
            <?php else: ?>
                <a class="nav-link<?= ($path === '/' || $path === '/index.php') ? ' active' : '' ?>" href="<?= $e($url('/')) ?>"><?= $e($t('nav.home')) ?></a>
                <a class="nav-link<?= str_starts_with($path, '/client/venue') ? ' active' : '' ?>" href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('nav.catalog')) ?></a>
                <a class="nav-link<?= $path === '/client/reviews.php' ? ' active' : '' ?>" href="<?= $e($url('/client/reviews.php')) ?>"><?= $e($t('nav.reviews')) ?></a>
                <a class="nav-link<?= $path === '/auth/login.php' ? ' active' : '' ?>" href="<?= $e($url('/auth/login.php')) ?>"><?= $e($t('nav.login')) ?></a>
                <a class="btn btn-primary btn-sm" href="<?= $e($url('/auth/register.php')) ?>"><?= $e($t('nav.register')) ?></a>
            <?php endif; ?>

            <div class="lang-switcher" role="group" aria-label="Language switcher">
                <a class="lang-btn<?= $lang === 'ru' ? ' active' : '' ?>" href="<?= $e($switchLang('ru')) ?>">RU</a>
                <a class="lang-btn<?= $lang === 'kg' ? ' active' : '' ?>" href="<?= $e($switchLang('kg')) ?>">KG</a>
            </div>
        </nav>
    </div>
</header>