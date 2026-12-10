<?php $scans = $scans ?? []; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('sec.antivirus')) ?></h2></div>
<div class="panel" style="padding:16px"><form method="post" action="<?= e(url('panel/security/antivirus/scan')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-primary" data-confirm="<?= e(t('sec.scan_confirm')) ?>"><?= e(t('sec.scan_my')) ?></button></form></div>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('sec.result')) ?></th><th><?= e(t('sec.files_scanned')) ?></th><th><?= e(t('sec.infected')) ?></th><th><?= e(t('sec.duration')) ?></th><th><?= e(t('common.time')) ?></th></tr></thead>
<tbody><?php if (empty($scans)): ?><?= empty_state(5, t('sec.no_scans')) ?>
<?php else: foreach ($scans as $s): ?><tr>
<td><?= $s['status']==='clean'?'<span class="status status-active">' . e(t('sec.clean')) . '</span>':'<span class="status status-disabled">' . e(t('sec.infected')) . '</span>' ?></td>
<td><?= e($s['scanned_files']) ?></td><td><?= $s['infected_files'] ? '<span class="badge badge-warning">'.e($s['infected_files']).'</span>' : 0 ?></td>
<td><?= e($s['duration_seconds']) ?>s</td><td class="nowrap"><?= e($s['created_at']) ?></td></tr>
<?php endforeach; endif; ?></tbody></table></div>
</div>