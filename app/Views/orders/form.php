<section class="page-heading">
    <div><p class="eyebrow">Front of house</p><h1><?= h($pageTitle) ?></h1><p class="muted">Set the table, assigned waiter, kitchen status, and recorded order total.</p></div>
    <a class="button button-outline" href="<?= h(url('orders')) ?>">← Back to orders</a>
</section>
<section class="form-panel">
    <div class="notice"><strong>Order contents:</strong> this four-entity version records the order total only. It does not store individual dishes or quantities.</div>
    <?php if (!empty($errors['form'])): ?><div class="alert alert-error"><?= h($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= h(url('order-save')) ?>" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)($record['order_id'] ?? 0) ?>">
        <div class="field"><label for="table_id">Table</label><select id="table_id" name="table_id" required>
            <option value="">Choose a table</option>
            <?php foreach ($tables as $table): ?>
                <option value="<?= (int)$table['table_id'] ?>" <?= (string)($input['table_id'] ?? '') === (string)$table['table_id'] ? 'selected' : '' ?>>
                    <?= h($table['table_number']) ?> · <?= (int)$table['capacity'] ?> seats (<?= h($table['status']) ?>)
                </option>
            <?php endforeach; ?>
        </select><?php if (!empty($errors['table_id'])): ?><span class="field-error"><?= h($errors['table_id']) ?></span><?php endif; ?></div>
        <?php if ($manager): ?>
            <div class="field"><label for="waiter_user_id">Waiter</label><select id="waiter_user_id" name="waiter_user_id" required>
                <option value="">Choose a waiter</option>
                <?php foreach ($waiters as $waiter): ?>
                    <option value="<?= (int)$waiter['user_id'] ?>" <?= (string)($input['waiter_user_id'] ?? '') === (string)$waiter['user_id'] ? 'selected' : '' ?>>
                        <?= h($waiter['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select><?php if (!empty($errors['waiter_user_id'])): ?><span class="field-error"><?= h($errors['waiter_user_id']) ?></span><?php endif; ?></div>
        <?php else: ?>
            <input type="hidden" name="waiter_user_id" value="<?= current_user_id() ?>">
            <div class="field"><label>Assigned waiter</label><input value="<?= h($_SESSION['user']['username']) ?>" readonly></div>
        <?php endif; ?>
        <div class="field"><label for="order_time">Order time</label><input id="order_time" name="order_time" type="datetime-local" value="<?= h(substr(str_replace(' ', 'T', (string)($input['order_time'] ?? '')), 0, 16)) ?>" required>
            <?php if (!empty($errors['order_time'])): ?><span class="field-error"><?= h($errors['order_time']) ?></span><?php endif; ?></div>
        <div class="field"><label for="status">Kitchen status</label><select id="status" name="status" required>
            <?php foreach (['new', 'preparing', 'ready', 'served', 'cancelled'] as $status): ?>
                <option value="<?= h($status) ?>" <?= ($input['status'] ?? '') === $status ? 'selected' : '' ?>><?= h(ucfirst($status)) ?></option>
            <?php endforeach; ?>
        </select><?php if (!empty($errors['status'])): ?><span class="field-error"><?= h($errors['status']) ?></span><?php endif; ?></div>
        <div class="field"><label for="total_amount">Total amount</label><input id="total_amount" name="total_amount" type="number" min="0" max="99999999.99" step="0.01" value="<?= h($input['total_amount'] ?? '') ?>" required>
            <?php if (!empty($errors['total_amount'])): ?><span class="field-error"><?= h($errors['total_amount']) ?></span><?php endif; ?></div>
        <div class="form-actions"><button class="button button-primary" type="submit">Save order</button><a class="button button-quiet" href="<?= h(url('orders')) ?>">Cancel</a></div>
    </form>
</section>
