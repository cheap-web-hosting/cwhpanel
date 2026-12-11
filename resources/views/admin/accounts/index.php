<?php
$accounts = $accounts ?? [];
$search = $search ?? '';
$status = $status ?? '';
?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('adm.all_accounts')) ?></h2>
    <a href="<?= e(url('admin/accounts/create')) ?>" class="btn btn-primary"><?= e(t('adm.add_account')) ?></a>
  </div>

  <form method="get" action="<?= e(url('admin/accounts')) ?>" class="filter-bar">
    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('adm.search_user_domain_email')) ?>">
    <select class="input" name="status">
      <option value=""><?= e(t('adm.all_statuses')) ?></option>
      <option value="active" <?= $status === 'active' ? 'selected' : '' ?>><?= e(t('common.active')) ?></option>
      <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>><?= e(t('adm.suspended')) ?></option>
      <option value="terminated" <?= $status === 'terminated' ? 'selected' : '' ?>><?= e(t('adm.terminated')) ?></option>
    </select>
    <button type="submit" class="btn"><?= e(t('adm.filter')) ?></button>
  </form>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th><?= e(t('common.username')) ?></th>
          <th><?= e(t('common.domain')) ?></th>
          <th><?= e(t('adm.package')) ?></th>
          <th><?= e(t('adm.disk')) ?></th>
          <th><?= e(t('common.status')) ?></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($accounts)): ?>
          <?= empty_state(6, t('adm.no_accounts') . ' <a href="' . e(url('admin/accounts/create')) . '">' . e(t('adm.create_one')) . '</a>.') ?>
        <?php else: ?>
          <?php foreach ($accounts as $a): ?>
            <tr>
              <td><strong><?= e($a['username']) ?></strong></td>
              <td><?= e($a['domain']) ?></td>
              <td><?= e($a['package_name'] ?? '—') ?></td>
              <td class="num"><?= e($a['disk_quota_mb'] ?? 0) ?> MB</td>
              <td>
                <?php if ($a['status'] === 'active'): ?><span class="status status-active"><?= e(t('common.active')) ?></span>
                <?php elseif ($a['status'] === 'suspended'): ?><span class="status status-disabled"><?= e(t('adm.suspended')) ?></span>
                <?php else: ?><span class="badge badge-warning"><?= e(t('adm.terminated')) ?></span><?php endif; ?>
              </td>
              <td class="actions">
                <a href="<?= e(url('admin/accounts/' . $a['id'])) ?>" class="btn btn-sm"><?= e(t('common.manage')) ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>