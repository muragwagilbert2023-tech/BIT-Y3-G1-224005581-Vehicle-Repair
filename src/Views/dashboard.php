<section class="welcome-row">
    <div>
        <p class="eyebrow">Workshop overview</p>
        <h1>Good day, <?= e($_SESSION['user']['username'] ?? 'team') ?>.</h1>
        <p class="muted">A clear snapshot of the work moving through your shop.</p>
    </div>
    <a class="button button-primary" href="<?= e(url('jobs', 'create')) ?>">＋ Book a repair</a>
</section>
<section class="stat-grid" aria-label="Workshop totals">
    <article class="stat-card"><span class="stat-icon icon-blue">◎</span><span class="stat-label">Customers</span><strong><?= e($counts['customers']) ?></strong><span class="stat-note">In your records</span></article>
    <article class="stat-card"><span class="stat-icon icon-violet">▰</span><span class="stat-label">Vehicles</span><strong><?= e($counts['vehicles']) ?></strong><span class="stat-note">Registered vehicles</span></article>
    <article class="stat-card"><span class="stat-icon icon-orange">↻</span><span class="stat-label">Open repairs</span><strong><?= e($counts['active_jobs']) ?></strong><span class="stat-note">Booked or in progress</span></article>
    <article class="stat-card"><span class="stat-icon icon-green">✓</span><span class="stat-label">Repair jobs</span><strong><?= e($counts['jobs']) ?></strong><span class="stat-note">All-time total</span></article>
</section>
<section class="dashboard-bottom">
    <article class="panel welcome-panel">
        <p class="eyebrow">Your workshop, organised</p>
        <h2>Everything in its right place.</h2>
        <p class="muted">Keep customer details up to date, register vehicles and follow each job through to completion.</p>
        <div class="shortcut-row">
            <a class="shortcut" href="<?= e(url('customers', 'create')) ?>"><span>＋</span><b>Add a customer</b><small>Start a new customer record</small></a>
            <a class="shortcut" href="<?= e(url('vehicles', 'create')) ?>"><span>＋</span><b>Register a vehicle</b><small>Link a vehicle to a customer</small></a>
        </div>
    </article>
    <aside class="tip-card"><span class="tip-kicker">Workshop tip</span><h2>Keep the whole team in the loop.</h2><p>Assign every repair to a mechanic and update its status as work progresses.</p><a href="<?= e(url('jobs')) ?>">View repair jobs <span aria-hidden="true">→</span></a></aside>
</section>
