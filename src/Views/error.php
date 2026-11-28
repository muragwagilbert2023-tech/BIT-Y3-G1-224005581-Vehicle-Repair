<section class="page-heading">
    <div><p class="eyebrow">Request not completed</p><h1><?= e($pageTitle ?? 'Request error') ?></h1></div>
</section>
<div class="panel error-panel">
    <p><?= e($message ?? 'The request could not be completed.') ?></p>
    <a class="button button-secondary" href="<?= e(url(isset($_SESSION['user']) ? 'dashboard' : 'login')) ?>">Return to a safe page</a>
</div>
