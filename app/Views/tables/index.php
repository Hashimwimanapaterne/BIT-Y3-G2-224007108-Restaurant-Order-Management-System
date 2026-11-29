<section class="page-heading">
    <div><p class="eyebrow">Seating plan</p><h1>Restaurant tables</h1><p class="muted">Track capacity and current table status.</p></div>
    <a class="button button-primary" href="<?= h(url('table-form')) ?>">＋ Add table</a>
</section>
<section class="panel">
    <?php if (!$tables): ?>
        <div class="empty-state"><strong>No tables have been added.</strong></div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Table</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($tables as $table): ?>
                <tr>
                    <td class="strong"><?= h($table['table_number']) ?></td>
                    <td><?= (int)$table['capacity'] ?> seats</td>
                    <td><span class="status status-<?= h($table['status']) ?>"><?= h(ucfirst($table['status'])) ?></span></td>
                    <td class="actions">
                        <a class="button button-small button-outline" href="<?= h(url('table-form', ['id' => $table['table_id']])) ?>">Edit</a>
                        <form method="post" action="<?= h(url('table-delete')) ?>" data-confirm="Delete this table? Tables referenced by orders cannot be deleted.">
                            <?= csrf_field() ?><input type="hidden" name="table_id" value="<?= (int)$table['table_id'] ?>">
                            <button class="button button-small button-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
