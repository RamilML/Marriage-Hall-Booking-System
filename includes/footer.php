<?php require_once __DIR__ . '/icons.php'; ?>
<footer class="site-footer" id="contacts">
    <div class="container footer-inner">
        <a class="footer-brand" href="<?= $e($url('/')) ?>">
            <?= tz_icon('logo', 'brand-logo') ?>
            <span class="brand-text">
                <span class="brand-name"><?= $e($t('brand.name')) ?></span>
                <span class="brand-slogan"><?= $e($t('brand.slogan')) ?></span>
            </span>
        </a>

        <nav class="footer-links" aria-label="<?= $e($t('footer.nav_aria')) ?>">
            <a href="<?= $e($url('/')) ?>"><?= $e($t('nav.home')) ?></a>
            <a href="<?= $e($url('/client/venues.php')) ?>"><?= $e($t('nav.venues')) ?></a>
            <a href="<?= $e($url('/') . '#about') ?>"><?= $e($t('nav.about')) ?></a>
            <a href="#contacts"><?= $e($t('nav.contacts')) ?></a>
        </nav>

        <div class="footer-contacts">
            <a href="mailto:<?= $e($t('footer.email')) ?>"><?= tz_icon('mail') ?><?= $e($t('footer.email')) ?></a>
            <span><?= tz_icon('pin') ?><?= $e($t('footer.city')) ?></span>
        </div>

        <div class="footer-social">
            <a href="#contacts" aria-label="Instagram"><?= tz_icon('instagram') ?></a>
            <a href="#contacts" aria-label="Telegram"><?= tz_icon('telegram') ?></a>
            <a href="#contacts" aria-label="YouTube"><?= tz_icon('youtube') ?></a>
        </div>

        <div class="footer-copy">
            <span>© <?= date('Y') ?> <?= $e($t('brand.name')) ?>. <?= $e($t('footer.rights')) ?></span>
            <a href="<?= $e($url('/team.php')) ?>"><?= $e($t('footer.team')) ?></a>
            <?php if (!empty($currentUser) && ($currentUser['role'] ?? '') === 'admin'): ?>
                <span class="footer-mode"><?= $e($t('common.mode_label')) ?>: <strong><?= $e($integrationMode ?? 'stub') ?></strong></span>
            <?php endif; ?>
        </div>
    </div>
</footer>
</body>
</html>
