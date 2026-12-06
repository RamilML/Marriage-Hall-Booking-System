<?php
$vid = (int) ($venue['id'] ?? 0);
$totalReviews = (int) ($summary['count'] ?? 0);
$average = (float) ($summary['average'] ?? 0.0);
$distribution = $summary['distribution'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$currentUserId = (int) ($user['id'] ?? 0);
?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($localized($venue, 'name')) ?> — <?= $e($t('nav.reviews')) ?></h1>
        <p class="subtitle"><?= $e($venue['city'] ?? '') ?>, <?= $e($venue['district'] ?? '') ?>, <?= $e($venue['address'] ?? '') ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= $e($url('/client/reviews.php')) ?>"><?= $e($t('reviews.back_all')) ?></a>
</div>

<div class="grid grid-2 mb-3">
    <section class="card">
        <h2 class="card-title"><?= $e($t('reviews.summary_title')) ?></h2>
        <div class="row-actions mb-3">
            <span style="font-size:2.2rem;font-weight:700;"><?= number_format($average, 1) ?></span>
            <div>
                <div class="stars" style="font-size:1.2rem;">★ <?= number_format($average, 2) ?> / 5</div>
                <div class="text-muted"><?= $e($t('reviews.based_on', ['count' => $totalReviews])) ?></div>
            </div>
        </div>
        <?php for ($star = 5; $star >= 1; $star--): ?>
            <?php
            $cnt = (int) ($distribution[$star] ?? 0);
            $pct = $totalReviews > 0 ? round(($cnt / $totalReviews) * 100) : 0;
            ?>
            <div class="rating-bar-row">
                <span style="width:42px;"><?= $star ?> ★</span>
                <div class="rating-bar-track">
                    <div class="rating-bar-fill" style="width: <?= $pct ?>%;"></div>
                </div>
                <span style="width:36px;text-align:right;"><?= $cnt ?></span>
            </div>
        <?php endfor; ?>
    </section>

    <section class="card" id="review-form">
        <h2 class="card-title"><?= $e($t('reviews.form_title')) ?></h2>
        <?php if ($user === null): ?>
            <p class="text-muted"><?= $e($t('reviews.login_prompt')) ?></p>
            <a class="btn btn-primary" href="<?= $e($url('/auth/login.php?redirect=' . urlencode('/client/reviews.php?venue_id=' . $vid))) ?>"><?= $e($t('auth.login_btn')) ?></a>
        <?php elseif (empty($eligibleBookings)): ?>
            <p class="text-muted"><?= $e($t('reviews.no_eligible')) ?></p>
            <a class="btn btn-secondary" href="<?= $e($url('/booking/my_bookings.php')) ?>"><?= $e($t('nav.bookings')) ?></a>
        <?php else: ?>
            <form method="post" action="<?= $e($url('/client/reviews.php')) ?>">
                <?= $csrfField ?>
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="redirect_to" value="/client/reviews.php?venue_id=<?= $vid ?>">

                <div class="form-group">
                    <label class="form-label" for="rev_booking"><?= $e($t('reviews.select_booking')) ?></label>
                    <select class="form-control" id="rev_booking" name="booking_id" required>
                        <?php foreach ($eligibleBookings as $eb): ?>
                            <option value="<?= (int) $eb['id'] ?>" <?= $oldVal('booking_id') == (string) $eb['id'] ? 'selected' : '' ?>>
                                #<?= (int) $eb['id'] ?> — <?= $e($eb['hall_name'] ?? '') ?> (<?= $e($eb['event_date'] ?? '') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="rev_rating"><?= $e($t('reviews.rating_label')) ?></label>
                    <select class="form-control" id="rev_rating" name="rating" required>
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <option value="<?= $s ?>" <?= $oldVal('rating', '5') == (string) $s ? 'selected' : '' ?>><?= $s ?> — <?= str_repeat('★', $s) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="rev_title"><?= $e($t('reviews.title_label')) ?></label>
                    <input class="form-control" type="text" id="rev_title" name="title" maxlength="150" value="<?= $e($oldVal('title')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="rev_comment"><?= $e($t('reviews.comment_label')) ?></label>
                    <textarea class="form-control" id="rev_comment" name="comment" rows="3" required minlength="10" maxlength="2000"><?= $e($oldVal('comment')) ?></textarea>
                    <?php if ($err = $fieldError('comment')): ?>
                        <div class="form-error"><?= $e($err) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary"><?= $e($t('reviews.submit_btn')) ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>

<h2 class="card-title"><?= $e($t('reviews.guests_reviews')) ?></h2>
<?php if (empty($reviews)): ?>
    <div class="card"><p class="text-muted"><?= $e($t('reviews.empty')) ?></p></div>
<?php else: ?>
    <div class="stack-md">
        <?php foreach ($reviews as $rev): ?>
            <article class="card">
                <div class="page-header mb-2">
                    <div>
                        <strong><?= $e($rev['author_name'] ?? '') ?></strong>
                        <span class="text-muted" style="font-size:0.85rem;"> • <?= $e($rev['created_at'] ?? '') ?></span>
                    </div>
                    <span class="stars"><?= str_repeat('★', (int) $rev['rating']) ?><?= str_repeat('☆', 5 - (int) $rev['rating']) ?></span>
                </div>
                <?php if (!empty($rev['title'])): ?>
                    <div style="font-weight:600;margin-bottom:4px;"><?= $e($rev['title']) ?></div>
                <?php endif; ?>
                <p><?= nl2br($e($rev['comment'] ?? '')) ?></p>

                <?php if ($currentUserId > 0 && (int) $rev['user_id'] === $currentUserId): ?>
                    <details class="mt-2">
                        <summary class="btn btn-secondary btn-sm"><?= $e($t('reviews.edit_toggle')) ?></summary>
                        <form class="mt-2" method="post" action="<?= $e($url('/client/reviews.php')) ?>">
                            <?= $csrfField ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                            <input type="hidden" name="redirect_to" value="/client/reviews.php?venue_id=<?= $vid ?>">
                            <div class="grid grid-2">
                                <div class="form-group">
                                    <label class="form-label"><?= $e($t('reviews.rating_label')) ?></label>
                                    <select class="form-control" name="rating">
                                        <?php for ($s = 5; $s >= 1; $s--): ?>
                                            <option value="<?= $s ?>" <?= (int) $rev['rating'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label"><?= $e($t('reviews.title_label')) ?></label>
                                    <input class="form-control" type="text" name="title" value="<?= $e($rev['title'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><?= $e($t('reviews.comment_label')) ?></label>
                                <textarea class="form-control" name="comment" rows="2" required minlength="10"><?= $e($rev['comment'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><?= $e($t('reviews.save_changes')) ?></button>
                        </form>
                        <form class="mt-2" method="post" action="<?= $e($url('/client/reviews.php')) ?>" data-confirm="<?= $e($t('reviews.delete_confirm')) ?>">
                            <?= $csrfField ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                            <input type="hidden" name="redirect_to" value="/client/reviews.php?venue_id=<?= $vid ?>">
                            <button type="submit" class="btn btn-danger btn-sm"><?= $e($t('reviews.delete_btn')) ?></button>
                        </form>
                    </details>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
