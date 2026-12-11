<?php $users = $users ?? []; ?>
<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(tx('Admin Users')) ?></h2>
    <a href="<?= e(url('admin/access/users/create')) ?>" class="btn btn-primary btn-sm"><?= e(tx('Add admin user')) ?></a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(tx('Email')) ?></th><th><?= e(tx('Name')) ?></th><th><?= e(tx('Role')) ?></th><th><?= e(tx('Status')) ?></th><th><?= e(tx('Last login')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($users)): ?>
          <?= empty_state(6, 'No admin users.') ?>
        <?php else: ?>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= e($u['email']) ?></td>
              <td><?= e($u['name']) ?></td>
              <td><?= e($u['role_name'] ?? '—') ?><br><small class="text-muted"><?= e($u['role_slug'] ?? '') ?></small></td>
              <td><?= ($u['status'] ?? 'active') === 'active' ? '<span class="status status-active">' . e(tx('Active')) . '</span>' : '<span class="status status-disabled">' . e(tx('Disabled')) . '</span>' ?></td>
              <td class="nowrap"><?= e($u['last_login_at'] ?? '—') ?></td>
              <td class="actions"><a href="<?= e(url('admin/access/users/' . $u['id'])) ?>" class="btn btn-sm"><?= e(tx('Manage')) ?></a></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="text-muted" style="padding:8px 16px"><?= e(tx('Admin logins pass the admin gate via')) ?> <code>is_admin</code>; what they can touch afterwards comes from their role's permissions. Customer logins are managed through Accounts, not here.</p>
</div>
