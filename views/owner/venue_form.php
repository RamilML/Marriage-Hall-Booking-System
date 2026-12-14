<?php
require __DIR__ . '/_nav.php';

$v = $venue ?? [];
$isEdit = $venue !== null;
$num = static fn(mixed $x): string => rtrim(rtrim(number_format((float) $x, 2, '.', ''), '0'), '.');
$val = static fn(string $key, mixed $fallback = '') => $oldVal($key, (string) ($v[$key] ?? $fallback));

$field = function (string $name, string $labelKey, array $opts = []) use ($e, $t, $val, $fieldError): void {
    $type = $opts['type'] ?? 'text';
    $default = $opts['default'] ?? '';
    $hint = $opts['hint'] ?? null;
    $err = $fieldError($name);
    ?>
    <div class="form-group">
        <label class="form-label" for="f_<?= $e($name) ?>"><?= $e($t($labelKey)) ?><?= !empty($opts['required']) ? ' *' : '' ?></label>
        <?php if ($type === 'textarea'): ?>
            <textarea class="form-control" id="f_<?= $e($name) ?>" name="<?= $e($name) ?>" rows="4" maxlength="5000"><?= $e($val($name, $default)) ?></textarea>
        <?php else: ?>
            <input class="form-control" type="<?= $e($type) ?>" id="f_<?= $e($name) ?>" name="<?= $e($name) ?>"
                   value="<?= $e($val($name, $default)) ?>"
                   <?= !empty($opts['required']) ? 'required' : '' ?>
                   <?= isset($opts['maxlength']) ? 'maxlength="' . (int) $opts['maxlength'] . '"' : '' ?>
                   <?= isset($opts['placeholder']) ? 'placeholder="' . $e($opts['placeholder']) . '"' : '' ?>
                   <?= $type === 'number' ? 'min="' . (int) ($opts['min'] ?? 0) . '" step="' . $e($opts['step'] ?? '1') . '"' : '' ?>>
        <?php endif; ?>
        <?php if ($hint !== null): ?><div class="form-hint"><?= $e($t($hint)) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="form-error"><?= $e($err) ?></div><?php endif; ?>
    </div>
    <?php
};
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t($isEdit ? 'owner.form_edit_title' : 'owner.form_new_title')) ?></h1>
        <p class="subtitle"><?= $e($t($isEdit ? 'owner.form_edit_subtitle' : 'owner.form_new_subtitle')) ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= $e($url('/owner/venues.php')) ?>"><?= $e($t('common.back')) ?></a>
</div>

<?php if ($isEdit && ($v['status'] ?? '') === 'rejected'): ?>
    <div class="alert alert-error">
        <strong><?= $e($t('owner.rejected_reason')) ?>:</strong> <?= $e($v['rejection_reason'] ?? '—') ?><br>
        <?= $e($t('owner.hint_rejected')) ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= $e($url('/owner/venue_edit.php')) ?>" class="stack-md">
    <?= $csrfField ?>
    <input type="hidden" name="id" value="<?= $isEdit ? (int) $v['id'] : 0 ?>">

    <section class="card">
        <h2 class="card-title"><?= $e($t('owner.sec_main')) ?></h2>
        <div class="grid grid-2">
            <?php $field('name_ru', 'owner.f_name_ru', ['required' => true, 'maxlength' => 180]); ?>
            <?php $field('name_kg', 'owner.f_name_kg', ['maxlength' => 180, 'hint' => 'owner.h_name_kg']); ?>
        </div>
        <div class="grid grid-2">
            <?php $field('description_ru', 'owner.f_desc_ru', ['type' => 'textarea']); ?>
            <?php $field('description_kg', 'owner.f_desc_kg', ['type' => 'textarea']); ?>
        </div>
        <div class="form-group">
            <label class="form-label" for="f_category_id"><?= $e($t('owner.f_category')) ?></label>
            <select class="form-control" id="f_category_id" name="category_id">
                <option value=""><?= $e($t('owner.f_category_none')) ?></option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $val('category_id') === (string) $c['id'] ? 'selected' : '' ?>><?= $e($localized($c, 'name')) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($err = $fieldError('category_id')): ?><div class="form-error"><?= $e($err) ?></div><?php endif; ?>
        </div>
    </section>

    <section class="card">
        <h2 class="card-title"><?= $e($t('owner.sec_location')) ?></h2>
        <div class="grid grid-3">
            <?php $field('city', 'owner.f_city', ['required' => true, 'maxlength' => 100, 'default' => 'Бишкек']); ?>
            <?php $field('district', 'owner.f_district', ['maxlength' => 120]); ?>
            <?php $field('address', 'owner.f_address', ['required' => true, 'maxlength' => 255]); ?>
        </div>
    </section>

    <section class="card">
        <h2 class="card-title"><?= $e($t('owner.sec_conditions')) ?></h2>
        <div class="grid grid-2">
            <?php $field('capacity_min', 'owner.f_capacity_min', ['type' => 'number', 'required' => true, 'min' => 1, 'default' => $isEdit ? $v['capacity_min'] : 50]); ?>
            <?php $field('capacity_max', 'owner.f_capacity_max', ['type' => 'number', 'required' => true, 'min' => 1, 'default' => $isEdit ? $v['capacity_max'] : 300]); ?>
        </div>
        <div class="grid grid-2">
            <?php $field('price_per_person', 'owner.f_price', ['type' => 'number', 'required' => true, 'min' => 1, 'step' => '0.01', 'default' => $isEdit ? $num($v['price_per_person']) : '']); ?>
            <?php $field('deposit_amount', 'owner.f_deposit', ['type' => 'number', 'min' => 0, 'step' => '0.01', 'hint' => 'owner.h_deposit', 'default' => $isEdit ? $num($v['deposit_amount'] ?? 0) : '0']); ?>
        </div>
    </section>

    <section class="card">
        <h2 class="card-title"><?= $e($t('owner.sec_contacts')) ?></h2>
        <div class="grid grid-3">
            <?php $field('phone', 'owner.f_phone', ['type' => 'tel', 'placeholder' => '+996555123456']); ?>
            <?php $field('instagram', 'owner.f_instagram', ['placeholder' => '@my_restaurant', 'maxlength' => 190]); ?>
            <?php $field('website', 'owner.f_website', ['placeholder' => 'https://example.kg', 'maxlength' => 255]); ?>
        </div>
    </section>

    <div class="row-actions">
        <button type="submit" class="btn btn-primary"><?= $e($t($isEdit ? 'owner.btn_save' : 'owner.btn_create')) ?></button>
        <?php if ($isEdit): ?>
            <a class="btn btn-secondary" href="<?= $e($url('/owner/photos.php?venue_id=' . (int) $v['id'])) ?>"><?= $e($t('owner.btn_photos')) ?></a>
        <?php endif; ?>
    </div>
    <?php if (!$isEdit): ?>
        <p class="form-hint"><?= $e($t('owner.form_moderation_hint')) ?></p>
    <?php endif; ?>
</form>