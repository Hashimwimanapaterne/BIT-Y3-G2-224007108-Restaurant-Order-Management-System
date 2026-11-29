<section class="page-heading">
    <div><p class="eyebrow"><?= $_SESSION['user']['role'] === 'kitchen' ? 'Kitchen' : 'Front of house' ?></p><h1><?= $_SESSION['user']['role'] === 'kitchen' ? 'Preparation tracking' : 'Orders' ?></h1><p class="muted"><?=
        $_SESSION['user']['role'] === 'manager'
            ? 'Monitor the kitchen and all active service.'
            : ($_SESSION['user']['role'] === 'kitchen' ? 'Advance active orders from new to preparing to ready.' : 'Manage the orders assigned to you.')
    ?></p></div>
    <?php if ($_SESSION['user']['role'] !== 'kitchen'): ?>
        <a class="button button-primary" href="<?= h(url('order-form')) ?>">＋ New order</a>
    <?php endif; ?>
</section>
<section class="panel">
    <form method="get" action="index.php" class="order-search">
        <input type="hidden" name="route" value="orders">
        <label for="order-search">Search orders</label>
        <div class="order-search-controls">
            <input id="order-search" name="search" type="search" value="<?= h($search) ?>"
                   placeholder="Order number, table, waiter, status, or total" maxlength="80">
            <button class="button button-primary" type="submit">Search</button>
            <?php if ($search !== ''): ?>
                <a class="button button-outline" href="<?= h(url('orders')) ?>">Clear</a>
            <?php endif; ?>
        </div>
        <p id="order-search-status" class="small muted" aria-live="polite">
            <?= $search !== '' ? count($orders) . ' matching order(s).' : count($orders) . ' order(s).' ?>
            Type to filter the table; matching orders keep their available actions.
        </p>
    </form>
    <?php if (!$orders): ?>
        <div class="empty-state">
            <strong><?= $search !== '' ? 'No matching orders.' : 'No orders found.' ?></strong>
            <span><?= $search !== '' ? 'Try another search term.' : ($_SESSION['user']['role'] === 'kitchen' ? 'New orders will appear here when service starts.' : 'Use “New order” to record an order.') ?></span>
        </div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table" id="orders-table">
            <thead><tr><th>Order</th><th>Table</th><th>Waiter</th><th>Time</th><th>Status</th><th>Total</th><th><?= $_SESSION['user']['role'] === 'kitchen' ? 'Preparation' : 'Actions' ?></th></tr></thead>
            <tbody><?php foreach ($orders as $order): ?>
                <tr data-order-row data-search="<?= h(implode(' ', [
                    $order['order_id'],
                    $order['table_number'],
                    $order['waiter_name'],
                    $order['status'],
                    number_format((float)$order['total_amount'], 2, '.', ''),
                ])) ?>">
                    <td><span class="order-number">#<?= (int)$order['order_id'] ?></span></td>
                    <td><?= h($order['table_number']) ?></td><td><?= h($order['waiter_name']) ?></td>
                    <td><?= h(date('M j, Y · g:i a', strtotime($order['order_time']))) ?></td>
                    <td><span class="status status-<?= h($order['status']) ?>"><?= h(ucfirst($order['status'])) ?></span></td>
                    <td class="amount"><?= h(number_format((float)$order['total_amount'], 2)) ?></td>
                    <td class="actions">
                        <?php if ($_SESSION['user']['role'] === 'kitchen'): ?>
                            <?php if ($order['status'] === 'new' || $order['status'] === 'preparing'): ?>
                                <?php $nextStatus = $order['status'] === 'new' ? 'preparing' : 'ready'; ?>
                                <form method="post" action="<?= h(url('preparation-save')) ?>">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                                    <input type="hidden" name="status" value="<?= h($nextStatus) ?>">
                                    <button class="button button-small button-primary" type="submit"><?= $nextStatus === 'preparing' ? 'Start preparing' : 'Mark ready' ?></button>
                                </form>
                            <?php else: ?>
                                <span class="small muted">Preparation complete</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <a class="button button-small button-outline" href="<?= h(url('order-form', ['id' => $order['order_id']])) ?>">Edit</a>
                            <form method="post" action="<?= h(url('order-delete')) ?>" data-confirm="Delete order #<?= (int)$order['order_id'] ?>?">
                                <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                                <button class="button button-small button-danger" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
                <tr id="order-search-empty" hidden><td colspan="7" class="muted">No matching orders.</td></tr>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
