<?php if (!$orders): ?>
    <div class="empty-state"><strong>No orders yet.</strong><span>Start with a new order when your table is ready.</span></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Order</th><th>Table</th><th>Waiter</th><th>Time</th><th>Status</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><span class="order-number">#<?= (int)$order['order_id'] ?></span></td>
                    <td><?= h($order['table_number']) ?></td>
                    <td><?= h($order['waiter_name']) ?></td>
                    <td><?= h(date('M j, Y · g:i a', strtotime($order['order_time']))) ?></td>
                    <td><span class="status status-<?= h($order['status']) ?>"><?= h(ucfirst($order['status'])) ?></span></td>
                    <td class="amount"><?= h(number_format((float)$order['total_amount'], 2)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
