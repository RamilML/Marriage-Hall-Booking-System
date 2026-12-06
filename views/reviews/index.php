<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('reviews.title')) ?></h1>
        <p class="subtitle"><?= $e($t('reviews.subtitle')) ?></p>
    </div>
</div>

<div class="grid grid-2 mb-3">
    <?php foreach ($venues as $v): ?>
        <?php
        $vid = (int) $v['id'];
        $stat = $ratings[$vid] ?? ['average' => 0.0, 'count' => 0];
        ?>
        <div class="card">
            <div class="page-header mb-2">
                <h2 class="card-title" style="margin:0;"><?= $e($localized($v, 'name')) ?></h2>
                <span class="stars">★ <?= number_format((float) $stat['average'], 1) ?> (<?= (int) $stat['count'] ?>)</span>
            </div>
            <p class="text-muted"><?= $e($v['city'] ?? '') ?>, <?= $e($v['district'] ?? '') ?>, <?= $e($v['address'] ?? '') ?></p>
            <a class="btn btn-primary btn-sm mt-2" href="<?= $e($url('/client/reviews.php?venue_id=' . $vid)) ?>"><?= $e($t('reviews.open_venue')) ?></a>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="card-title"><?= $e($t('reviews.latest')) ?></h2>
<?php if (empty($reviews)): ?>
    <div class="card"><p class="text-muted"><?= $e($t('reviews.empty')) ?></p></div>
<?php else: ?>
    <div class="stack-md">
        <?php foreach ($reviews as $rev): ?>
            <?php
            $vid = (int) ($rev['venue_id'] ?? 0);
            $vRow = $venueMap[$vid] ?? null;
            $vName = $vRow !== null ? $localized($vRow, 'name') : ('#' . $vid);
            ?>
            <article class="card">
                <div class="page-header mb-2">
                    <div>
                        <strong><?= $e($rev['author_name'] ?? '') ?></strong> <?= $e($t('reviews.about_venue')) ?>
                        <a href="<?= $e($url('/client/reviews.php?venue_id=' . $vid)) ?>"><strong><?= $e($vName) ?></strong></a>
                    </div>
                    <span class="stars"><?= str_repeat('★', (int) $rev['rating']) ?><?= str_repeat('☆', 5 - (int) $rev['rating']) ?></span>
                </div>
                <?php if (!empty($rev['title'])): ?>
                    <div style="font-weight:600;margin-bottom:4px;"><?= $e($rev['title']) ?></div>
                <?php endif; ?>
                <p><?= nl2br($e($rev['comment'] ?? '')) ?></p>
                <div class="text-muted" style="font-size:0.84rem;"><?= $e($rev['created_at'] ?? '') ?></div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
