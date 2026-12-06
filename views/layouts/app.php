<?php
$root = $basePath ?? dirname(__DIR__, 2);
require $root . '/includes/header.php';
?>

<main class="site-main">
    <div class="container">
        <?php foreach (($alerts ?? []) as $alert): ?>
            <?php
            $alertClass = match ($alert['type'] ?? 'info') {
                'success' => 'alert-success',
                'error' => 'alert-error',
                'warning' => 'alert-warning',
                default => 'alert-info',
            };
            ?>
            <div class="alert <?= $alertClass ?>" role="alert">
                <?= nl2br($e($alert['message'] ?? '')) ?>
            </div>
        <?php endforeach; ?>

        <?= $content ?>
    </div>
</main>

<?php require $root . '/includes/footer.php'; ?>
