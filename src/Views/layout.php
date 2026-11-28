<?php
$currentUser = $_SESSION['user'] ?? null;
$flashMessage = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Vehicle Repair Shop') . ' | Wrench & Wheel') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= e(url($currentUser !== null ? 'dashboard' : 'booking')) ?>"><span class="brand-mark">W</span><span>Wrench &amp; Wheel<small>Vehicle service desk</small></span></a>
    <?php if ($currentUser !== null): ?>
        <nav class="main-nav" aria-label="Main navigation">
            <a href="<?= e(url('dashboard')) ?>">Overview</a>
            <a href="<?= e(url('customers')) ?>">Customers</a>
            <a href="<?= e(url('vehicles')) ?>">Vehicles</a>
            <a href="<?= e(url('jobs')) ?>">Repair jobs</a>
            <a href="<?= e(url('parts')) ?>">Parts</a>
            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                <a href="<?= e(url('users')) ?>">Users</a>
            <?php endif; ?>
        </nav>
        <div class="account">
            <span><?= e($currentUser['username'] ?? '') ?><small><?= e(ucfirst($currentUser['role'] ?? '')) ?></small></span>
            <form method="post" action="<?= e(url('logout')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button class="button button-quiet button-small" type="submit">Sign out</button>
            </form>
        </div>
    <?php else: ?>
        <a class="button button-primary" href="<?= e(url('booking')) ?>">Request a repair</a>
    <?php endif; ?>
</header>
<main class="page-shell">
    <?php if ($flashMessage !== null): ?>
        <div class="notice notice-<?= e($flashMessage['type'] ?? 'success') ?>" role="status"><?= e($flashMessage['message'] ?? '') ?></div>
    <?php endif; ?>
    <?= $content ?>
</main>
<footer class="site-footer">Vehicle Repair Shop System <span>·</span> Keep every repair moving.</footer>
</body>
</html>
