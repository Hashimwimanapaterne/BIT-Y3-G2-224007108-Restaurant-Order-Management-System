<section class="page-heading">
    <div><p class="eyebrow">Kitchen catalog</p><h1><?= h($pageTitle) ?></h1><p class="muted">Item names and categories are limited to 100 and 50 characters.</p></div>
    <a class="button button-outline" href="<?= h(url('menu-items')) ?>">← Back to menu</a>
</section>
<section class="form-panel">
    <?php if (!empty($errors['form'])): ?><div class="alert alert-error"><?= h($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= h(url('menu-save')) ?>" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int)($record['item_id'] ?? 0) ?>">
        <div class="field"><label for="name">Name</label><input id="name" name="name" value="<?= h($input['name'] ?? '') ?>" required maxlength="100">
            <?php if (!empty($errors['name'])): ?><span class="field-error"><?= h($errors['name']) ?></span><?php endif; ?></div>
        <div class="field"><label for="category">Category</label><input id="category" name="category" value="<?= h($input['category'] ?? '') ?>" required maxlength="50">
            <?php if (!empty($errors['category'])): ?><span class="field-error"><?= h($errors['category']) ?></span><?php endif; ?></div>
        <div class="field"><label for="price">Price</label><input id="price" name="price" type="number" min="0.01" step="0.01" value="<?= h($input['price'] ?? '') ?>" required>
            <?php if (!empty($errors['price'])): ?><span class="field-error"><?= h($errors['price']) ?></span><?php endif; ?></div>
        <div class="field"><label for="available">Availability</label><select id="available" name="available">
            <option value="1" <?= (string)($input['available'] ?? '1') === '1' ? 'selected' : '' ?>>Available</option>
            <option value="0" <?= (string)($input['available'] ?? '') === '0' ? 'selected' : '' ?>>Unavailable</option>
        </select><?php if (!empty($errors['available'])): ?><span class="field-error"><?= h($errors['available']) ?></span><?php endif; ?></div>
        <div class="form-actions"><button class="button button-primary" type="submit">Save menu item</button><a class="button button-quiet" href="<?= h(url('menu-items')) ?>">Cancel</a></div>
    </form>
</section>
