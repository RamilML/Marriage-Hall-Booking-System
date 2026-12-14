<?php
$current = $currentPath ?? '/owner/dashboard.php';
$items = [
    '/owner/dashboard.php' => 'owner.nav_overview',
    '/owner/venues.php' => 'owner.nav_venues',
    '/owner/bookings.php' => 'owner.nav_bookings',
    '/owner/calendar.php' => 'owner.nav_calendar',
];
// Страницы редактирования/фото относятся к разделу «Мои залы».
$sectionAliases = [
    '/owner/venue_edit.php' => '/owner/venues.php',
    '/owner/photos.php' => '/owner/venues.php',
];
$active = $sectionAliases[$current] ?? $current;
?>
<link rel="stylesheet" href="<?= $e($url('/assets/css/owner.css')) ?>">
<nav class="admin-tabs" aria-label="<?= $e($t('owner.nav_aria')) ?>">
    <?php foreach ($items as $path => $label): ?>
        <a class="tab-link<?= $active === $path ? ' active' : '' ?>" href="<?= $e($url($path)) ?>"><?= $e($t($label)) ?></a>
    <?php endforeach; ?>
</nav>