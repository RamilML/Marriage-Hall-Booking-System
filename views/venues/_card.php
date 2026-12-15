<?php
/**
 * Карточка зала в каталоге. Используется дважды:
 *  - сервером для каждого зала ($card заполнен);
 *  - как <template> для живого поиска (assets/js/catalog.js заполняет поля [data-field]).
 *
 * @var array{detail_url:string, book_url:string, photo:string, name:string, category:string,
 *            verified:bool, deposit:string, rating:?string, location:string, capacity:string, price:string} $card
 */
?>
<article class="tz-venue-card">
    <a class="tz-venue-media" href="<?= $e($card['detail_url']) ?>" data-field="media-link" tabindex="-1">
        <img src="<?= $e($card['photo']) ?>" alt="<?= $e($card['name']) ?>" loading="lazy" data-field="photo">
        <span class="tz-venue-badges">
            <span class="tz-badge tz-badge-verified" data-field="verified"<?= $card['verified'] ? '' : ' hidden' ?>>✓ <?= $e($t('catalog.badge_verified')) ?></span>
            <span class="tz-badge tz-badge-deposit" data-field="deposit"><?= $e($card['deposit']) ?></span>
        </span>
    </a>

    <div class="tz-venue-body">
        <div class="tz-venue-top-row">
            <span class="tz-venue-cat" data-field="category"><?= $e($card['category']) ?></span>
            <span class="tz-venue-rating" data-field="rating"<?= $card['rating'] === null ? ' hidden' : '' ?>>
                <?= tz_icon('star', 'home-star') ?><span data-field="rating-value"><?= $e($card['rating'] ?? '') ?></span>
            </span>
        </div>

        <h3 class="tz-venue-title"><a href="<?= $e($card['detail_url']) ?>" data-field="name"><?= $e($card['name']) ?></a></h3>

        <ul class="tz-venue-meta">
            <li><?= tz_icon('pin') ?><span data-field="location"><?= $e($card['location']) ?></span></li>
            <li><?= tz_icon('guests') ?><span data-field="capacity"><?= $e($card['capacity']) ?></span></li>
        </ul>

        <div class="tz-venue-footer">
            <div>
                <span class="tz-venue-price-label"><?= $e($t('home.from_price')) ?></span>
                <span class="tz-venue-price-val" data-field="price"><?= $e($card['price']) ?></span>
            </div>
            <div class="tz-venue-actions">
                <a class="btn btn-secondary btn-sm" href="<?= $e($card['detail_url']) ?>" data-field="detail-link"><?= $e($t('common.details')) ?></a>
                <a class="btn btn-primary btn-sm" href="<?= $e($card['book_url']) ?>" data-field="book-link"><?= $e($t('catalog.book_btn')) ?></a>
            </div>
        </div>
    </div>
</article>
