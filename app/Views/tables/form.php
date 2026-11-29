<section class="page-heading">
    <div><p class="eyebrow">Seating plan</p><h1><?= h($pageTitle) ?></h1><p class="muted">Table numbers must be unique.</p></div>
    <a class="button button-outline" href="<?= h(url('tables')) ?>">← Back to tables</a>
</section>
<section class="form-panel">
    <?php if (!empty($errors['form'])): ?><div class="alert alert-error"><?= h($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= h(url('table-save')) ?>" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="table_id" value="<?= (int)($record['table_id'] ?? 0) ?>">
        <div class="field"><label for="table_number">Table number</label><input id="table_number" name="table_number" value="<?= h($input['table_number'] ?? '') ?>" required maxlength="20">
            <?php if (!empty($errors['table_number'])): ?><span class="field-error"><?= h($errors['table_number']) ?></span><?php endif; ?></div>
        <div class="field"><label for="capacity">Capacity</label><input id="capacity" name="capacity" type="number" min="1" max="255" step="1" value="<?= h($input['capacity'] ?? '') ?>" required>
            <?php if (!empty($errors['capacity'])): ?><span class="field-error"><?= h($errors['capacity']) ?></span><?php endif; ?></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status" required>
            <?php foreach (['available', 'occupied', 'reserved'] as $status): ?>
                <option value="<?= h($status) ?>" <?= ($input['status'] ?? '') === $status ? 'selected' : '' ?>><?= h(ucfirst($status)) ?></option>
            <?php endforeach; ?>
        </select><?php if (!empty($errors['status'])): ?><span class="field-error"><?= h($errors['status']) ?></span><?php endif; ?></div>
        <div class="form-actions"><button class="button button-primary" type="submit">Save table</button><a class="button button-quiet" href="<?= h(url('tables')) ?>">Cancel</a></div>
    </form>
</section>
