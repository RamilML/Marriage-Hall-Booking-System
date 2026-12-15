<?php require_once dirname(__DIR__) . '/includes/icons.php'; ?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $e($t('team.title')) ?></h1>
        <p class="subtitle"><?= $e($t('team.subtitle')) ?></p>
    </div>
</div>

<div class="grid grid-2 team-grid">
    <?php foreach ($members as $m): ?>
        <article class="card team-card">
            <div class="team-head">
                <span class="team-icon"><?= tz_icon($m['icon']) ?></span>
                <div>
                    <span class="team-num"><?= $e($t('team.member', ['num' => $m['num']])) ?></span>
                    <h2 class="team-name"><?= $e($m['name']) ?></h2>
                </div>
            </div>
            <h3 class="team-module"><?= $e($m['module']) ?></h3>
            <ul class="team-tasks">
                <?php foreach ($m['tasks'] as $task): ?>
                    <li><?= $e($task) ?></li>
                <?php endforeach; ?>
            </ul>
        </article>
    <?php endforeach; ?>
</div>
