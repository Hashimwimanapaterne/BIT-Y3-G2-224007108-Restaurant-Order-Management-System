<section class="page-heading">
    <div><p class="eyebrow">Team access</p><h1>Users</h1><p class="muted">Manage manager, waiter, and kitchen accounts.</p></div>
    <a class="button button-primary" href="<?= h(url('user-form')) ?>">＋ Add user</a>
</section>
<section class="panel">
    <?php if (!$users): ?>
        <div class="empty-state"><strong>No user accounts found.</strong></div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($users as $user): ?>
                <tr>
                    <td class="strong"><?= h($user['username']) ?></td><td><?= h($user['email']) ?></td>
                    <td><span class="status"><?= h(ucfirst($user['role'])) ?></span></td>
                    <td><?= h(date('M j, Y', strtotime($user['created_at']))) ?></td>
                    <td class="actions">
                        <a class="button button-small button-outline" href="<?= h(url('user-form', ['id' => $user['user_id']])) ?>">Edit</a>
                        <?php if ((int)$user['user_id'] !== current_user_id()): ?>
                            <form method="post" action="<?= h(url('user-delete')) ?>" data-confirm="Delete this user? Users referenced by orders cannot be deleted.">
                                <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$user['user_id'] ?>">
                                <button class="button button-small button-danger" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
