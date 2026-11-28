<section class="login-layout">
    <div class="login-story">
        <p class="eyebrow">The service desk, in sync</p>
        <h1>Good work starts with a clear view.</h1>
        <p>Keep customer vehicles, repair progress and your workshop team together in one place.</p>
        <div class="story-note"><span class="story-icon">↗</span><span>From first booking to completed repair,<br>your team has the details it needs.</span></div>
    </div>
    <div class="panel login-panel">
        <p class="eyebrow">Welcome back</p>
        <h2>Sign in to your workspace</h2>
        <p class="muted">Use your workshop account credentials.</p>
        <form method="post" action="<?= e(url('login')) ?>" class="stack-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" autocomplete="username" maxlength="40" required autofocus>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="button button-primary button-wide" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
        <p class="login-footnote">Need a repair? <a href="<?= e(url('booking')) ?>">Book a repair without an account</a>.</p>
    </div>
</section>
