<?php $package = $package ?? []; $accounts = $accounts ?? []; ?>
<?php function pkgFmt($v, $suffix = '') { return e($v) . ' ' . $suffix; } ?>

<div class="cards-grid">
  <div class="card"><div class="card-label"><?= e(t('adm.disk_quota')) ?></div><div class="card-value"><?= e($package['disk_quota_mb']) ?> MB</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.bandwidth')) ?></div><div class="card-value"><?= e($package['bandwidth_mb']) ?> MB</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.domains')) ?></div><div class="card-value"><?= $package['max_domains'] === null ? t('dashboard.unlimited') : e((string) $package['max_domains']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.subdomains')) ?></div><div class="card-value"><?= e($package['max_subdomains']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.databases')) ?></div><div class="card-value"><?= e($package['max_databases']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.email')) ?></div><div class="card-value"><?= e($package['max_email_accounts']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.mail_out_hour')) ?></div><div class="card-value"><?= e($package['mail_max_out_per_hour']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.mail_out_day')) ?></div><div class="card-value"><?= e($package['mail_max_out_per_day']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.mail_out_mailbox')) ?></div><div class="card-value"><?= e($package['mailbox_max_out_per_hour']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.max_mailbox_size')) ?></div><div class="card-value"><?= empty($package['mailbox_quota_max_mb']) ? t('dashboard.unlimited') : e($package['mailbox_quota_max_mb']) . ' MB' ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.mysql_conn_user')) ?></div><div class="card-value"><?= e($package['mysql_max_user_connections'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.mysql_queries_hour')) ?></div><div class="card-value"><?= e($package['mysql_max_queries_per_hour'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.mysql_kill_over')) ?></div><div class="card-value"><?= e($package['mysql_max_statement_sec'] ?? '—') ?>s</div></div>
  <div class="card"><div class="card-label"><?= e(t('common.ftp')) ?></div><div class="card-value"><?= e($package['max_ftp_accounts']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.cron')) ?></div><div class="card-value"><?= e($package['max_cron_jobs']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.nodejs')) ?></div><div class="card-value"><?= $package['max_nodejs_apps'] === null ? t('dashboard.unlimited') : e((string) $package['max_nodejs_apps']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.python')) ?></div><div class="card-value"><?= $package['max_python_apps'] === null ? t('dashboard.unlimited') : e((string) $package['max_python_apps']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.cpu')) ?></div><div class="card-value"><?= e($package['max_cpu_percent']) ?>%</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.memory')) ?></div><div class="card-value"><?= e($package['max_memory_mb']) ?> MB</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.processes')) ?></div><div class="card-value"><?= e($package['max_processes']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.io')) ?></div><div class="card-value"><?= e($package['max_io_mbs'] ?? 0) ?> MB/s</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.iops')) ?></div><div class="card-value"><?= empty($package['max_iops']) ? t('dashboard.unlimited') : e($package['max_iops']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('dashboard.inodes')) ?></div><div class="card-value"><?= empty($package['disk_inodes']) ? t('dashboard.unlimited') : e($package['disk_inodes']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.php_workers')) ?></div><div class="card-value"><?= empty($package['php_max_children']) ? t('adm.default_8') : e($package['php_max_children']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.php_memory')) ?></div><div class="card-value"><?= empty($package['php_memory_limit_mb']) ? t('adm.default_256mb') : e($package['php_memory_limit_mb']) . ' MB' ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.php_timeout')) ?></div><div class="card-value"><?= empty($package['php_max_execution_time']) ? t('adm.default_120s') : e($package['php_max_execution_time']) . ' s' ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.node_memory')) ?></div><div class="card-value"><?= empty($package['max_node_memory_mb']) ? t('adm.account_cap') : e($package['max_node_memory_mb']) . ' MB' ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.python_memory')) ?></div><div class="card-value"><?= empty($package['max_python_memory_mb']) ? t('adm.account_cap') : e($package['max_python_memory_mb']) . ' MB' ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.db_storage')) ?></div><div class="card-value"><?= empty($package['database_quota_mb']) ? t('dashboard.unlimited') : e($package['database_quota_mb']) . ' MB' ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.connections')) ?></div><div class="card-value"><?= empty($package['max_connections']) ? t('dashboard.unlimited') : e($package['max_connections']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.backup_storage')) ?></div><div class="card-value"><?= empty($package['backup_quota_mb']) ? t('dashboard.unlimited') : e($package['backup_quota_mb']) . ' MB' ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.status')) ?></div><div class="card-value"><?= $package['is_active'] ? '<span class="status status-active">' . e(t('common.active')) . '</span>' : '<span class="status status-disabled">' . e(t('adm.inactive')) . '</span>' ?></div></div>
</div>

<?php if ($package['description']): ?>
  <h2 class="section-title"><?= e(t('adm.description')) ?></h2>
  <div class="panel" style="padding:16px"><?= e($package['description']) ?></div>
<?php endif; ?>

<h2 class="section-title"><?= e(t('adm.features')) ?></h2>
<div class="panel" style="padding:16px">
  <?php $features = $features ?? []; ?>
  <?php if (empty($features)): ?>
    <p class="text-muted"><?= e(t('adm.all_features')) ?></p>
  <?php else: ?>
    <div class="check-grid">
      <?php foreach ($features as $key => $on): ?>
        <div><?= $on ? '<span class="status status-active">' . e(t('website.on')) . '</span>' : '<span class="status status-disabled">' . e(t('website.off_lc')) . '</span>' ?> <?= e(\Modules\Packages\Services\FeatureService::label((string) $key)) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<h2 class="section-title"><?= e(t('adm.assigned_accounts')) ?></h2>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('common.username')) ?></th><th><?= e(t('common.domain')) ?></th><th><?= e(t('common.status')) ?></th></tr></thead>
    <tbody>
      <?php if (empty($accounts)): ?>
        <?= empty_state(3, t('adm.no_accounts_package')) ?>
      <?php else: ?>
        <?php foreach ($accounts as $a): ?>
          <tr>
            <td><?= e($a['username']) ?></td>
            <td><?= e($a['domain']) ?></td>
            <td><?= e($a['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
