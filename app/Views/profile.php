<section class="page-heading">
    <div><p class="eyebrow">Account settings</p><h1>My profile</h1><p class="muted">Update your username, email address, or password.</p></div>
</section>
<section class="form-panel">
    <?php if (!empty($errors['form'])): ?><div class="alert alert-error"><?= h($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= h(url('profile-save')) ?>" class="form-grid">
        <?= csrf_field() ?>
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
            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
            <?php if (!empty($errors['current_password'])): ?><span class="field-error"><?= h($errors['current_password']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="new_password">New password <span class="muted">(leave blank to keep current)</span></label>
            <input id="new_password" name="new_password" type="password" minlength="10" autocomplete="new-password">
            <?php if (!empty($errors['new_password'])): ?><span class="field-error"><?= h($errors['new_password']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="confirm_password">Confirm new password</label>
            <input id="confirm_password" name="confirm_password" type="password" minlength="10" autocomplete="new-password">
            <?php if (!empty($errors['confirm_password'])): ?><span class="field-error"><?= h($errors['confirm_password']) ?></span><?php endif; ?>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Save profile</button></div>
    </form>
</section>
