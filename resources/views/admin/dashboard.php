<?php
use Modules\Core\Services\SystemInfo;

$system = $system ?? [];
$counts = $counts ?? [];
$audit = $audit ?? [];
$failedBackups = $failedBackups ?? [];
$failedJobs = $failedJobs ?? [];
$expiringSsl = $expiringSsl ?? [];
$suspendedAccounts = $suspendedAccounts ?? [];
$recentWebsites = $recentWebsites ?? [];

$attentionItems = [];

foreach ($failedBackups as $fb) {
    $attentionItems[] = [
        'label' => t('adm.att_backup', ['name' => (($fb['username'] ?? 'account #' . $fb['account_id']) . ' - ' . $fb['name'])]),
        'href' => url('admin/backups'),
    ];
}
foreach ($failedJobs as $fj) {
    $attentionItems[] = [
        'label' => t('adm.att_job', ['type' => $fj['type'] ?? 'job', 'status' => $fj['status'] ?? '']),
        'href' => url('admin/jobs'),
    ];
}
foreach ($expiringSsl as $ssl) {
    $attentionItems[] = [
        'label' => t('adm.att_ssl', ['domain' => $ssl['domain_name'], 'date' => $ssl['expires_at'] ?? 'soon']),
        'href' => url('admin/ssl'),
    ];
}
foreach ($suspendedAccounts as $sa) {
    $attentionItems[] = [
        'label' => t('adm.att_account', ['user' => $sa['username'], 'status' => $sa['status']]),
        'href' => url('admin/accounts'),
    ];
}
?>
<section class="panel" style="padding:16px">
  <h3 class="panel-title"><?= e(t('adm.needs_attention')) ?></h3>
  <?php if (!$attentionItems): ?>
    <p class="empty" style="margin:12px 0 0"><?= e(t('adm.nothing_attention')) ?></p>
  <?php else: ?>
    <ul style="margin:12px 0 0;padding-left:18px;line-height:1.9">
      <?php foreach ($attentionItems as $item): ?>
        <li><a href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<div class="stats-grid">
  <div class="stat">
    <span class="stat-value"><?= e($counts['accounts'] ?? 0) ?></span>
    <span class="stat-label"><?= e(t('adm.accounts')) ?></span>
  </div>
  <div class="stat">
    <span class="stat-value"><?= e($counts['websites'] ?? 0) ?></span>
    <span class="stat-label"><?= e(t('adm.title_websites')) ?></span>
  </div>
  <div class="stat">
    <span class="stat-value"><?= e($counts['doms'] ?? 0) ?></span>
    <span class="stat-label"><?= e(t('common.my_domains')) ?></span>
  </div>
  <div class="stat">
    <span class="stat-value"><?= e($counts['suspended'] ?? 0) ?></span>
    <span class="stat-label"><?= e(t('adm.suspended_accounts')) ?></span>
  </div>
</div>

<h2 class="section-title"><?= e(t('adm.system')) ?></h2>
<div class="cards-grid">
  <div class="card"><div class="card-label"><?= e(t('adm.load')) ?></div><div class="card-value"><?= e(($system['load']['1m'] ?? 0) . ' / ' . ($system['load']['5m'] ?? 0) . ' / ' . ($system['load']['15m'] ?? 0)) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.memory')) ?></div><div class="card-value"><?= e(SystemInfo::formatBytes(($system['memory']['used'] ?? 0) * 1024) . ' / ' . SystemInfo::formatBytes(($system['memory']['total'] ?? 0) * 1024)) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.disk')) ?></div><div class="card-value"><?= e(SystemInfo::formatBytes($system['disk']['used'] ?? 0) . ' / ' . SystemInfo::formatBytes($system['disk']['total'] ?? 0)) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.uptime')) ?></div><div class="card-value"><?= e($system['uptime']['human'] ?? '—') ?></div></div>
</div>

<h2 class="section-title"><?= e(t('adm.recent_websites')) ?></h2>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('website.website')) ?></th><th><?= e(t('common.domain')) ?></th><th><?= e(t('adm.account')) ?></th></tr></thead>
    <tbody>
      <?php if (!$recentWebsites): ?>
        <?= empty_state(3, t('adm.no_websites')) ?>
      <?php else: foreach ($recentWebsites as $w): ?>
        <tr><td><?= e($w['label']) ?></td><td><?= e($w['domain_name'] ?? '—') ?></td><td><?= e($w['username'] ?? '—') ?></td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<h2 class="section-title"><?= e(t('adm.recent_activity')) ?></h2>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('common.user')) ?></th><th><?= e(t('common.action')) ?></th><th><?= e(t('common.resource')) ?></th><th><?= e(t('common.ip')) ?></th><th><?= e(t('common.time')) ?></th></tr></thead>
    <tbody>
      <?php if (empty($audit)): ?>
        <?= empty_state(5, t('adm.no_activity')) ?>
      <?php else: foreach ($audit as $row): ?>
        <tr>
          <td><?= e($row['email'] ?? 'system') ?></td>
          <td><?= e($row['action'] ?? '') ?></td>
          <td><?= e($row['resource_type'] ?? '') ?><?= $row['resource_id'] ? ' #' . e($row['resource_id']) : '' ?></td>
          <td><?= e($row['ip_address'] ?? '') ?></td>
          <td class="nowrap"><?= e($row['created_at'] ?? '') ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
