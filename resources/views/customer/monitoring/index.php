<?php
use Modules\Core\Services\SystemInfo;
$system = $system ?? []; $account = $account ?? null; $diskUsedBytes = $diskUsedBytes ?? null; $traffic = $traffic ?? null;
?>
<?php if (is_array($traffic)): ?>
<h2 class="section-title"><?= e(t('monitoring.traffic')) ?></h2>
<div class="cards-grid">
<div class="card"><div class="card-label"><?= e(t('monitoring.requests')) ?></div><div class="card-value"><?= e((string) ($traffic['totals']['requests'] ?? 0)) ?></div></div>
<div class="card"><div class="card-label"><?= e(t('monitoring.bandwidth')) ?></div><div class="card-value"><?= e(SystemInfo::formatBytes((float) ($traffic['totals']['bytes'] ?? 0))) ?></div></div>
<div class="card"><div class="card-label"><?= e(t('monitoring.visitors')) ?></div><div class="card-value"><?= e((string) ($traffic['totals']['visitors'] ?? 0)) ?></div></div>
</div>
<?php foreach (($traffic['sites'] ?? []) as $site): $st = $site['stats']; ?>
<h3 class="section-title"><?= e($site['label']) ?></h3>
<div class="panel"><div class="table-wrap"><table class="table">
<thead><tr><th><?= e(t('monitoring.metric')) ?></th><th><?= e(t('monitoring.value')) ?></th></tr></thead>
<tbody>
<tr><td><?= e(t('monitoring.requests')) ?></td><td><?= e((string) ($st['requests'] ?? 0)) ?></td></tr>
<tr><td><?= e(t('monitoring.bandwidth')) ?></td><td><?= e(SystemInfo::formatBytes((float) ($st['bytes'] ?? 0))) ?></td></tr>
<tr><td><?= e(t('monitoring.visitors')) ?></td><td><?= e((string) ($st['visitors'] ?? 0)) ?></td></tr>
<tr><td><?= e(t('monitoring.status')) ?></td><td><?= e((string) ($st['byStatus']['2xx'] ?? 0)) ?> / <?= e((string) ($st['byStatus']['3xx'] ?? 0)) ?> / <?= e((string) ($st['byStatus']['4xx'] ?? 0)) ?> / <?= e((string) ($st['byStatus']['5xx'] ?? 0)) ?></td></tr>
<tr><td><?= e(t('monitoring.top')) ?></td><td><?php if (empty($st['topPaths'])): ?>—<?php else: ?><?php foreach ($st['topPaths'] as $tp): ?><code><?= e($tp['path']) ?></code> (<?= e((string) $tp['hits']) ?>)<br><?php endforeach; ?><?php endif; ?></td></tr>
<tr><td><?= e(t('monitoring.by_day')) ?></td><td><?php if (empty($st['byDay'])): ?>—<?php else: ?><?php foreach ($st['byDay'] as $day => $row): ?><code><?= e($day) ?></code>: <?= e((string) $row['requests']) ?> <?= e(t('monitoring.requests')) ?>, <?= e(SystemInfo::formatBytes((float) $row['bytes'])) ?><br><?php endforeach; ?><?php endif; ?></td></tr>
</tbody>
</table></div></div>
<?php endforeach; ?>
<?php endif; ?>
<h2 class="section-title"><?= e(t('monitoring.usage')) ?></h2>
<div class="cards-grid">
<div class="card"><div class="card-label"><?= e(t('monitoring.disk_used')) ?></div><div class="card-value"><?= e($diskUsedBytes === null ? t('dashboard.not_measured') : SystemInfo::formatBytes((float) $diskUsedBytes)) ?></div></div>
<div class="card"><div class="card-label"><?= e(t('monitoring.disk_quota')) ?></div><div class="card-value"><?= e($account && $account['disk_quota_mb'] !== null ? SystemInfo::formatBytes(((float)$account['disk_quota_mb']) * 1024 * 1024) : '—') ?></div></div>
</div>
<h2 class="section-title"><?= e(t('monitoring.limits')) ?></h2>
<div class="cards-grid">
<?php if ($account): ?>
<div class="card"><div class="card-label"><?= e(t('monitoring.memory')) ?></div><div class="card-value"><?= e(SystemInfo::formatBytes(((float)($account['max_memory_mb']??0)) * 1024 * 1024)) ?></div></div>
<div class="card"><div class="card-label"><?= e(t('monitoring.cpu')) ?></div><div class="card-value"><?= e($account['max_cpu_percent']??0) ?>%</div></div>
<div class="card"><div class="card-label"><?= e(t('monitoring.package')) ?></div><div class="card-value"><?= e($account['package_name']??'—') ?></div></div>
<?php else: ?>
<div class="card"><div class="card-label"><?= e(t('monitoring.no_account')) ?></div><div class="card-value"><?= e(t('monitoring.not_linked')) ?></div></div>
<?php endif; ?>
<div class="card"><div class="card-label"><?= e(t('monitoring.server_php')) ?></div><div class="card-value"><?= e($system['php']??'—') ?></div></div>
</div>