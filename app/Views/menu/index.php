<section class="page-heading">
    <div><p class="eyebrow">Kitchen catalog</p><h1>Menu items</h1><p class="muted">Keep prices and availability up to date.</p></div>
    <?php if ($_SESSION['user']['role'] === 'manager'): ?>
        <a class="button button-primary" href="<?= h(url('menu-form')) ?>">＋ Add menu item</a>
    <?php endif; ?>
</section>
<section class="panel search-panel">
    <label for="menu-search">Quick menu search</label>
    <input id="menu-search" type="search" placeholder="Search dish or category" autocomplete="off">
    <p id="menu-search-status" class="small muted" aria-live="polite">Type to filter the menu table.</p>
</section>
<section class="panel">
    <?php if (!$items): ?>
        <div class="empty-state"><strong>No menu items yet.</strong></div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Availability</th><?php if ($_SESSION['user']['role'] === 'manager'): ?><th>Actions</th><?php endif; ?></tr></thead>
            <tbody><?php foreach ($items as $item): ?>
                <tr data-menu-row data-item-id="<?= (int)$item['item_id'] ?>"
                    data-search="<?= h($item['name'] . ' ' . $item['category']) ?>">
                    <td class="strong"><?= h($item['name']) ?></td><td><?= h($item['category']) ?></td>
                    <td class="amount"><?= h(number_format((float)$item['price'], 2)) ?></td>
                    <td><span class="status <?= $item['available'] ? 'status-served' : 'status-cancelled' ?>"><?= $item['available'] ? 'Available' : 'Unavailable' ?></span></td>
                    <?php if ($_SESSION['user']['role'] === 'manager'): ?>
                        <td class="actions">
                            <a class="button button-small button-outline" href="<?= h(url('menu-form', ['id' => $item['item_id']])) ?>">Edit</a>
                            <form method="post" action="<?= h(url('menu-delete')) ?>" data-confirm="Delete this menu item?">
                                <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
                                <button class="button button-small button-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
                <tr id="menu-search-empty" hidden>
                    <td colspan="<?= $_SESSION['user']['role'] === 'manager' ? 5 : 4 ?>" class="muted">No matching menu items.</td>
                </tr>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
