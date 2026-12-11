<?php $packages = $packages ?? []; ?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('adm.all_packages')) ?></h2>
    <a href="<?= e(url('admin/packages/create')) ?>" class="btn btn-primary"><?= e(t('adm.add_package')) ?></a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th><?= e(t('common.name')) ?></th>
          <th><?= e(t('adm.disk')) ?></th>
          <th><?= e(t('adm.bandwidth')) ?></th>
          <th><?= e(t('adm.domains')) ?></th>
          <th><?= e(t('adm.databases')) ?></th>
          <th><?= e(t('common.email')) ?></th>
          <th><?= e(t('adm.cpu')) ?></th>
          <th><?= e(t('adm.accounts')) ?></th>
          <th><?= e(t('common.status')) ?></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($packages)): ?>
          <?= empty_state(10, t('adm.no_packages') . ' <a href="' . e(url('admin/packages/create')) . '">' . e(t('adm.create_one')) . '</a>.') ?>
        <?php else: ?>
          <?php foreach ($packages as $p): ?>
            <tr>
              <td>
                <strong><?= e($p['name']) ?></strong>
                <?php if ($p['is_system']): ?><span class="badge"><?= e(t('adm.system_badge')) ?></span><?php endif; ?>
                <div><small class="text-muted"><?= e($p['slug']) ?></small></div>
              </td>
              <td><?= e($p['disk_quota_mb']) ?> MB</td>
              <td><?= e($p['bandwidth_mb']) ?> MB</td>
              <td><?= $p['max_domains'] === null ? t('dashboard.unlimited') : e((string) $p['max_domains']) ?></td>
              <td><?= $p['max_databases'] === null ? t('dashboard.unlimited') : e((string) $p['max_databases']) ?></td>
              <td><?= $p['max_email_accounts'] === null ? t('dashboard.unlimited') : e((string) $p['max_email_accounts']) ?></td>
              <td><?= e($p['max_cpu_percent']) ?>%</td>
              <td><?= e($p['account_count'] ?? 0) ?></td>
              <td>
                <?php if ($p['is_active']): ?>
                  <span class="status status-active"><?= e(t('common.active')) ?></span>
                <?php else: ?>
                  <span class="status status-disabled"><?= e(t('adm.inactive')) ?></span>
                <?php endif; ?>
              </td>
              <td class="actions">
                <a href="<?= e(url('admin/packages/' . $p['id'])) ?>" class="btn btn-sm"><?= e(t('common.view')) ?></a>
                <a href="<?= e(url('admin/packages/' . $p['id'] . '/edit')) ?>" class="btn btn-sm"><?= e(t('common.edit')) ?></a>
                <form method="post" action="<?= e(url('admin/packages/' . $p['id'] . '/duplicate')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm"><?= e(t('adm.duplicate')) ?></button>
                </form>
                <?php if (!$p['is_system']): ?>
                  <form method="post" action="<?= e(url('admin/packages/' . $p['id'] . '/delete')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('adm.confirm_delete_package', ['name' => $p['name']])) ?>"><?= e(t('common.delete')) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>