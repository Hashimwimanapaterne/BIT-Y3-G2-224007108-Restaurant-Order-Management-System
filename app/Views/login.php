<section class="login-panel">
    <p class="eyebrow">Restaurant operations</p>
    <h1>Welcome back</h1>
    <p class="muted">Sign in to manage service, orders, and the menu.</p>
    <?php if (!empty($error)): ?>
        <div class="alert alert-error" role="alert"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= h(url('login')) ?>" class="stack-form">
        <?= csrf_field() ?>
        <label for="login">Username or email</label>
        <input id="login" name="login" value="<?= h($login ?? '') ?>" required autocomplete="username">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button class="button button-primary button-wide" type="submit">Sign in</button>
    </form>
    <p class="small muted">Demo accounts are listed in README.md.</p>
</section>
