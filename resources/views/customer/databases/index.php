<?php $dbs = $databases ?? []; $dbUsageBytes = $dbUsageBytes ?? null; $dbQuotaMb = (int) ($dbQuotaMb ?? 0); ?>
<?php if ($dbQuotaMb > 0): ?>
  <div class="panel" style="padding:12px 16px;margin-bottom:12px">
    <?php if ($dbUsageBytes === null): ?>
      <span class="text-muted"><?= e(t('common.db_usage_unavailable')) ?></span>
    <?php else: ?>
      Database storage: <strong><?= e(format_number($dbUsageBytes / 1048576, 1)) ?> <?= e(t('common.mb')) ?></strong> of <?= (int) $dbQuotaMb ?> MB
      <?php if ($dbUsageBytes >= $dbQuotaMb * 1048576): ?><span class="status status-disabled" style="margin-left:8px"><?= e(t('common.over_quota')) ?></span><?php endif; ?>
    <?php endif; ?>
  </div>
<?php endif; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('common.my_databases')) ?></h2><a href="<?= e(url('panel/databases/create')) ?>" class="btn btn-primary"><?= e(t('common.add_database')) ?></a></div>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('common.database')) ?></th><th><?= e(t('common.user')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
<tbody><?php if (empty($dbs)): ?><?= empty_state(4, t('databases.empty', [e(url('panel/databases/create'))])) ?>
<?php else: foreach ($dbs as $d): ?><tr><td><code><?= e($d['name']) ?></code></td><td><?= e($d['username']) ?></td>
<td><?= $d['status']==='active'?'<span class="status status-active">' . e(t('common.active')) . '</span>':'<span class="status status-disabled">'.e($d['status']).'</span>' ?></td>
<td class="actions"><a href="<?= e(url('panel/databases/'.$d['id'])) ?>" class="btn btn-sm"><?= e(t('common.manage')) ?></a></td></tr>
<?php endforeach; endif; ?></tbody></table></div></div>