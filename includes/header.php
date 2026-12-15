<?php
require_once __DIR__ . '/icons.php';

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
$isHome = in_array($path, ['/', '/index.php'], true);
$homeUrl = $url('/');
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
    <link rel="stylesheet" href="<?= $e($url('/assets/css/theme.css')) ?>">
    <script src="<?= $e($url('/assets/js/app.js')) ?>" defer></script>
</head>
<body class="<?= $isHome ? 'is-home' : '' ?>">
<?php
$isAdmin = !empty($currentUser) && ($currentUser['role'] ?? '') === 'admin';
$isOwner = !empty($currentUser) && ($currentUser['role'] ?? '') === 'restaurant_owner';
$navLink = static function (string $href, string $label, bool $active) use ($e, $url): string {
    return '<a class="nav-link' . ($active ? ' active' : '') . '" href="' . $e($url($href)) . '"'
        . ($active ? ' aria-current="page"' : '') . '>' . $e($label) . '</a>';
};
?>
<header class="site-header">
    <div class="container header-inner<?= !empty($currentUser) ? ' header-inner--stacked' : '' ?>">
        <a class="brand" href="<?= $e($url($isAdmin ? '/admin/dashboard.php' : ($isOwner ? '/owner/dashboard.php' : '/'))) ?>">
            <?= tz_icon('logo', 'brand-logo') ?>
            <span class="brand-text">
                <span class="brand-name"><?= $e($t('brand.name')) ?></span>
                <span class="brand-slogan"><?= $e($t('brand.slogan')) ?></span>
            </span>
        </a>

        <nav class="nav-links" aria-label="<?= $e($t('nav.main_aria')) ?>">
            <?php if ($isAdmin): ?>
                <?= $navLink('/admin/dashboard.php', $t('nav.admin'), str_starts_with($path, '/admin/')) ?>
                <?= $navLink('/client/settings.php', $t('cabinet.settings_btn'), $path === '/client/settings.php') ?>
            <?php elseif ($isOwner): ?>
                <?= $navLink('/owner/dashboard.php', $t('nav.owner'), str_starts_with($path, '/owner/')) ?>
                <?= $navLink('/client/reviews.php', $t('nav.reviews'), $path === '/client/reviews.php') ?>
                <a class="nav-link<?= $path === '/client/notifications.php' ? ' active' : '' ?>" href="<?= $e($url('/client/notifications.php')) ?>">
                    <?= $e($t('nav.notifications')) ?>
                    <span id="nav-unread-count" class="badge-count<?= ($unreadNotificationsCount ?? 0) === 0 ? ' hidden' : '' ?>"><?= (int) ($unreadNotificationsCount ?? 0) ?></span>
                </a>
                <?= $navLink('/client/settings.php', $t('cabinet.settings_btn'), $path === '/client/settings.php') ?>
            <?php elseif (!empty($currentUser)): ?>
                <?= $navLink('/', $t('nav.home'), $isHome) ?>
                <?= $navLink('/client/venues.php', $t('nav.venues'), str_starts_with($path, '/client/venue')) ?>
                <?= $navLink('/client/reviews.php', $t('nav.reviews'), $path === '/client/reviews.php') ?>
                <?= $navLink('/client/profile.php', $t('nav.cabinet'), $path === '/client/profile.php' || $path === '/client/settings.php') ?>
                <?= $navLink('/booking/my_bookings.php', $t('nav.bookings'), $path === '/booking/my_bookings.php') ?>
                <a class="nav-link<?= $path === '/client/notifications.php' ? ' active' : '' ?>" href="<?= $e($url('/client/notifications.php')) ?>">
                    <?= $e($t('nav.notifications')) ?>
                    <span id="nav-unread-count" class="badge-count<?= ($unreadNotificationsCount ?? 0) === 0 ? ' hidden' : '' ?>"><?= (int) ($unreadNotificationsCount ?? 0) ?></span>
                </a>
            <?php else: ?>
                <?= $navLink('/', $t('nav.home'), $isHome) ?>
                <?= $navLink('/client/venues.php', $t('nav.venues'), str_starts_with($path, '/client/venue')) ?>
                <a class="nav-link" href="<?= $e($homeUrl . '#about') ?>"><?= $e($t('nav.about')) ?></a>
                <a class="nav-link" href="#contacts"><?= $e($t('nav.contacts')) ?></a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <div class="lang-switcher" role="group" aria-label="Language switcher">
                <a class="lang-btn<?= $lang === 'ru' ? ' active' : '' ?>" href="<?= $e($switchLang('ru')) ?>">RU</a>
                <a class="lang-btn<?= $lang === 'kg' ? ' active' : '' ?>" href="<?= $e($switchLang('kg')) ?>">KG</a>
            </div>

            <?php if (!empty($currentUser)): ?>
                <?php
                $fullName = trim((string) ($currentUser['full_name'] ?? ''));
                $shortName = $fullName === '' ? '' : (preg_split('/\s+/u', $fullName)[0] ?? $fullName);
                ?>
                <form class="inline-form" method="post" action="<?= $e($url('/auth/logout.php')) ?>">
                    <?= $csrfField ?>
                    <button type="submit" class="btn-account" title="<?= $e($t('nav.logout') . ' (' . $fullName . ')') ?>">
                        <?= tz_icon('user') ?>
                        <span><?= $e($t('nav.logout')) ?><?= $shortName !== '' ? ' (' . $e($shortName) . ')' : '' ?></span>
                    </button>
                </form>
            <?php else: ?>
                <a class="btn-account<?= str_starts_with($path, '/auth/') ? ' active' : '' ?>" href="<?= $e($url('/auth/login.php')) ?>">
                    <?= tz_icon('user') ?>
                    <span><?= $e($t('nav.signin')) ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
