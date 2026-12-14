<?php require __DIR__ . '/_nav.php'; $vid = (int) $venue['id']; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('owner.photos_title')) ?>: <?= $e($localized($venue, 'name')) ?></h1>
        <p class="subtitle"><?= $e($t('owner.photos_subtitle', ['max' => (int) $maxPhotos, 'mb' => (int) $maxMb])) ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= $e($url('/owner/venues.php')) ?>"><?= $e($t('common.back')) ?></a>
</div>

<section class="card mb-3">
    <h2 class="card-title"><?= $e($t('owner.photos_upload')) ?></h2>
    <form method="post" action="<?= $e($url('/owner/photos.php')) ?>" enctype="multipart/form-data">
        <?= $csrfField ?>
        <input type="hidden" name="venue_id" value="<?= $vid ?>">
        <input type="hidden" name="action" value="upload">

        <div class="form-group">
            <label class="form-label" for="photos"><?= $e($t('owner.photos_files')) ?></label>
            <input class="form-control" type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
            <div class="form-hint"><?= $e($t('owner.photos_hint')) ?></div>
        </div>
        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="caption_ru"><?= $e($t('owner.photos_caption_ru')) ?></label>
                <input class="form-control" type="text" id="caption_ru" name="caption_ru" maxlength="180">
            </div>
            <div class="form-group">
                <label class="form-label" for="caption_kg"><?= $e($t('owner.photos_caption_kg')) ?></label>
                <input class="form-control" type="text" id="caption_kg" name="caption_kg" maxlength="180">
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $e($t('owner.photos_upload_btn')) ?></button>
    </form>
</section>

<?php if (empty($photos)): ?>
    <div class="card"><p class="text-muted"><?= $e($t('owner.photos_empty')) ?></p></div>
<?php else: ?>
    <div class="photo-grid">
        <?php foreach ($photos as $p): ?>
            <?php $pid = (int) $p['id']; $isMain = (int) ($p['is_main'] ?? 0) === 1; ?>
            <figure class="photo-card<?= $isMain ? ' is-main' : '' ?>">
                <img src="<?= $e($url('/' . ltrim((string) $p['file_path'], '/'))) ?>" alt="<?= $e($localized($p, 'caption', (string) $localized($venue, 'name'))) ?>" loading="lazy">
                <figcaption>
                    <?php if ($isMain): ?><span class="badge badge-approved"><?= $e($t('owner.photo_main')) ?></span><?php endif; ?>
                    <?php $cap = $localized($p, 'caption'); if ($cap !== ''): ?><div class="text-muted"><?= $e($cap) ?></div><?php endif; ?>
                    <div class="row-actions">
                        <?php if (!$isMain): ?>
                            <form method="post" action="<?= $e($url('/owner/photos.php')) ?>" class="inline-form">
                                <?= $csrfField ?>
                                <input type="hidden" name="venue_id" value="<?= $vid ?>">
                                <input type="hidden" name="photo_id" value="<?= $pid ?>">
                                <input type="hidden" name="action" value="main">
                                <button type="submit" class="btn btn-secondary btn-sm"><?= $e($t('owner.photo_make_main')) ?></button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= $e($url('/owner/photos.php')) ?>" class="inline-form" onsubmit="return confirm('<?= $e($t('owner.photo_confirm_delete')) ?>');">
                            <?= $csrfField ?>
                            <input type="hidden" name="venue_id" value="<?= $vid ?>">
                            <input type="hidden" name="photo_id" value="<?= $pid ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-danger btn-sm"><?= $e($t('common.delete')) ?></button>
                        </form>
                    </div>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
<?php endif; ?>