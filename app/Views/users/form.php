<section class="page-heading">
    <div><p class="eyebrow">Team access</p><h1><?= h($pageTitle) ?></h1><p class="muted">Credentials are stored as a password hash.</p></div>
    <a class="button button-outline" href="<?= h(url('users')) ?>">← Back to users</a>
</section>
<section class="form-panel">
    <?php if (!empty($errors['form'])): ?><div class="alert alert-error"><?= h($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= h(url('user-save')) ?>" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="user_id" value="<?= (int)($record['user_id'] ?? 0) ?>">
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" value="<?= h($input['username'] ?? '') ?>" required maxlength="40" autocomplete="username">
            <?php if (!empty($errors['username'])): ?><span class="field-error"><?= h($errors['username']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= h($input['email'] ?? '') ?>" required maxlength="254" autocomplete="email">
            <?php if (!empty($errors['email'])): ?><span class="field-error"><?= h($errors['email']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role" required>
                <option value="waiter" <?= ($input['role'] ?? '') === 'waiter' ? 'selected' : '' ?>>Waiter</option>
                <option value="kitchen" <?= ($input['role'] ?? '') === 'kitchen' ? 'selected' : '' ?>>Kitchen staff</option>
                <option value="manager" <?= ($input['role'] ?? '') === 'manager' ? 'selected' : '' ?>>Manager</option>
            </select>
            <?php if (!empty($errors['role'])): ?><span class="field-error"><?= h($errors['role']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="password">Password <?= !empty($record) ? '(leave blank to keep current)' : '' ?></label>
            <input id="password" name="password" type="password" <?= empty($record) ? 'required' : '' ?> minlength="10" autocomplete="new-password">
            <?php if (!empty($errors['password'])): ?><span class="field-error"><?= h($errors['password']) ?></span><?php endif; ?>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Save user</button><a class="button button-quiet" href="<?= h(url('users')) ?>">Cancel</a></div>
    </form>
</section>
