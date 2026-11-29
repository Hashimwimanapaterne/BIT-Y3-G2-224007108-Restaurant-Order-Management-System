<section class="page-heading">
    <div>
        <p class="eyebrow">Service overview</p>
        <h1>Good service starts here.</h1>
        <p class="muted">Welcome, <?= h($_SESSION['user']['username']) ?>. Keep every table moving.</p>
    </div>
    <?php if ($_SESSION['user']['role'] !== 'kitchen'): ?>
        <a class="button button-primary" href="<?= h(url('order-form')) ?>">＋ New order</a>
    <?php endif; ?>
</section>

<?php if ($_SESSION['user']['role'] === 'manager'): ?>
    <section class="stats-grid" aria-label="Sales and order summary">
        <article class="stat-card stat-highlight">
            <span class="stat-label">Recorded sales today</span>
            <strong class="stat-value"><?= h(number_format((float)$todaySales, 2)) ?></strong>
            <span class="small">Excludes cancelled orders</span>
        </article>
        <?php foreach ($statuses as $status): ?>
            <article class="stat-card">
                <span class="stat-label"><?= h(ucfirst($status['status'])) ?> orders</span>
                <strong class="stat-value"><?= (int)$status['order_count'] ?></strong>
                <span class="small">Current order count</span>
            </article>
        <?php endforeach; ?>
    </section>
    <section class="panel">
        <div class="section-heading"><div><p class="eyebrow">Latest activity</p><h2>Recent orders</h2></div>
            <a class="text-link" href="<?= h(url('orders')) ?>">View all orders →</a></div>
        <?php $orders = $recentOrders; require __DIR__ . '/orders/table.php'; ?>
    </section>
<?php elseif ($_SESSION['user']['role'] === 'kitchen'): ?>
    <section class="panel">
        <div class="section-heading"><div><p class="eyebrow">Kitchen queue</p><h2>Orders in preparation</h2></div>
            <a class="text-link" href="<?= h(url('orders')) ?>">Track preparation →</a></div>
        <?php $orders = $recentOrders; require __DIR__ . '/orders/table.php'; ?>
    </section>
<?php else: ?>
    <section class="panel">
        <div class="section-heading"><div><p class="eyebrow">Your service</p><h2>Your orders</h2></div>
            <a class="text-link" href="<?= h(url('orders')) ?>">View all orders →</a></div>
        <?php $orders = $recentOrders; require __DIR__ . '/orders/table.php'; ?>
    </section>
<?php endif; ?>
