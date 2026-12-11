<?php $scans = $scans ?? []; $accounts = $accounts ?? []; ?>
<?php
$mailAv = $mailAv ?? [];
$mailAvError = $mailAvError ?? null;
$mailOn = ($mailAv['clamd'] ?? '') === 'active' && ($mailAv['milter'] ?? '') === 'active';
$dbAge = isset($mailAv['db_mtime']) && (int) $mailAv['db_mtime'] > 0 ? max(0, (int) floor((time() - (int) $mailAv['db_mtime']) / 86400)) : null;
?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(tx('Antivirus')) ?></h2></div>
<div class="panel" style="padding:16px;margin-bottom:16px">
<h3 style="margin:0 0 8px"><?= e(tx('Mail scanning')) ?></h3>
<?php if ($mailAvError !== null): ?>
<div class="flash flash-error">Mail scanning status unavailable: <?= e($mailAvError) ?></div>
<?php else: ?>
<p style="margin:0 0 8px"><?= e(tx('Status')) ?>: <?= $mailOn ? '<span class="status status-active">' . e(t('website.on')) . '</span>' : '<span class="status status-disabled">' . e(t('website.off_lc')) . '</span>' ?>
<?php if (!empty($mailAv['version'])): ?> · <?= e($mailAv['version']) ?><?php endif; ?>
<?php if ($dbAge !== null): ?> · signatures <?= (int) $dbAge ?> day(s) old<?php endif; ?>
</p>
<?php if (!$mailOn): ?><p class="text-muted" style="margin:0 0 8px"><?= e(tx('Mail is not virus-scanned. Enable the ClamAV milter to enforce scanning.')) ?></p><?php endif; ?>
<form method="post" action="<?= e(url('admin/security/antivirus/mail')) ?>"><?= csrf_field() ?>
<button type="submit" class="btn btn-primary"><?= $mailOn ? 'Repair / refresh mail scanning' : 'Enable mail scanning' ?></button>
</form>
<?php endif; ?>
</div>
<div class="panel" style="padding:16px">
<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;border-bottom:1px solid #e5e7eb;padding-bottom:12px;margin-bottom:12px">
<form method="post" action="<?= e(url('admin/security/antivirus/scan')) ?>" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin:0"><?= csrf_field() ?>
<select class="input" name="account_id" required><option value="">Select account to scan…</option><?php foreach ($accounts as $a): ?><option value="<?= e($a['id']) ?>"><?= e($a['username']) ?></option><?php endforeach; ?></select>
<button type="submit" class="btn btn-primary"><?= e(t('adm.run_scan')) ?></button>
</form>
<form method="post" action="<?= e(url('admin/security/antivirus/scan-all')) ?>" style="margin:0"><?= csrf_field() ?>
<button type="submit" class="btn btn-sm" data-confirm="Scan all active accounts? This can take a while."><?= e(tx('Scan all accounts')) ?></button>
</form>
</div>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(tx('Account')) ?></th><th><?= e(tx('Result')) ?></th><th><?= e(tx('Files')) ?></th><th><?= e(tx('Infected')) ?></th><th><?= e(tx('Duration')) ?></th><th><?= e(tx('Time')) ?></th></tr></thead>
<tbody><?php if (empty($scans)): ?><?= empty_state(6, 'No scans yet.') ?>
<?php else: foreach ($scans as $s): ?><tr><td><?= e($s['username']??'—') ?></td>
<td><?= $s['status']==='clean'?'<span class="status status-active">' . e(t('sec.clean')) . '</span>':'<span class="status status-disabled">' . e(t('sec.infected')) . '</span>' ?></td>
<td><?= e($s['scanned_files']) ?></td><td><?= $s['infected_files']?'<span class="badge badge-warning">'.e($s['infected_files']).'</span>':0 ?></td>
<td><?= e($s['duration_seconds']) ?>s</td><td class="nowrap"><?= e($s['created_at']) ?></td></tr>
<?php endforeach; endif; ?></tbody></table></div>
</div>