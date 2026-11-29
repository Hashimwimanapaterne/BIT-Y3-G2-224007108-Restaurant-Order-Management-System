<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> | Table & Thyme</title>
    <link rel="stylesheet" href="assets/app.css">
    <script src="assets/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= h(url('dashboard')) ?>">Table <span>&amp;</span> Thyme</a>
    <?php if (!empty($_SESSION['user'])): ?>
        <nav class="main-nav" aria-label="Main navigation">
            <a href="<?= h(url('dashboard')) ?>">Dashboard</a>
            <a href="<?= h(url('orders')) ?>">Orders</a>
            <a href="<?= h(url('menu-items')) ?>">Menu</a>
            <?php if ($_SESSION['user']['role'] === 'manager'): ?>
                <a href="<?= h(url('tables')) ?>">Tables</a>
                <a href="<?= h(url('users')) ?>">Users</a>
            <?php endif; ?>
            <a href="<?= h(url('profile')) ?>">My profile</a>
        </nav>
        <div class="account">
            <span><?= h($_SESSION['user']['username']) ?> · <?= h(ucfirst($_SESSION['user']['role'])) ?></span>
            <form method="post" action="<?= h(url('logout')) ?>">
                <?= csrf_field() ?>
                <button class="button button-quiet" type="submit">Sign out</button>
            </form>
        </div>
    <?php endif; ?>
</header>
<main class="page-shell">
    <?php if (!empty($_SESSION['flash'])): ?>
        <div class="alert alert-<?= h($_SESSION['flash']['type']) ?>" role="status">
            <?= h($_SESSION['flash']['message']) ?>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <?= $content ?>
</main>
<footer class="site-footer">Restaurant Order Management · <?= date('Y') ?></footer>
</body>
</html>
