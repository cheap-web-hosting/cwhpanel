<?php
$current = (string) ($current ?? '');
$domain = (string) ($domain ?? '');
$dns = $dns ?? ['state' => 'unknown', 'addrs' => []];
$cert = $cert ?? null;
$status = $status ?? null;

$dnsLabel = [
    'direct' => ['is-warning-does-not-exist', t('adm.dns_direct')],
    'remote' => ['status-disabled', t('adm.dns_remote')],
    'none' => ['status-disabled', t('adm.dns_none')],
    'unknown' => ['status-disabled', t('adm.dns_unknown')],
][$dns['state']] ?? ['status-disabled', $dns['state']];
?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.server_hostname')) ?></h2></div>
  <div style="padding:16px">
    <p style="margin-top:0">
      <?= e(t('adm.current_hostname')) ?> <strong><?= e($current) ?></strong>
      <span style="color:#666"><?= e(t('adm.domain_paren', ['domain' => $domain])) ?></span>
    </p>
    <p style="margin:0 0 4px">
      <?= e(t('adm.dns_label')) ?>
      <?php if (in_array($dns['state'], ['direct'], true)): ?>
        <span class="status status-active"><?= e(t('adm.dns_direct')) ?></span>
      <?php else: ?>
        <span class="status status-disabled"><?= e($dnsLabel[1]) ?></span>
      <?php endif; ?>
      <?php if (!empty($dns['addrs'])): ?>
        <code style="margin-left:6px"><?= e(implode(', ', (array) $dns['addrs'])) ?></code>
      <?php endif; ?>
    </p>
    <p style="margin:0 0 8px">
      <?= e(t('adm.certificate')) ?>
      <?php if ($cert !== null): ?>
        CN=<code><?= e((string) $cert['cn']) ?></code>,
        <?= e(t('adm.expires_in', ['days' => (int) $cert['days']])) ?>
        <?php if (!empty($cert['sans'])): ?> (<?= e(t('adm.sans')) ?> <code><?= e(implode(', ', (array) $cert['sans'])) ?></code>)<?php endif; ?>
      <?php else: ?>
        <span class="status status-disabled"><?= e(t('adm.none_installed')) ?></span>
      <?php endif; ?>
    </p>
    <form method="post" action="<?= e(url('admin/server/hostname/reprovision')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-sm"><?= e(t('adm.rerun_provisioning')) ?></button>
    </form>
    <p style="color:#666;margin:8px 0 0"><?= e(t('adm.reprovision_hint')) ?></p>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.change_hostname')) ?></h2></div>
  <div style="padding:16px">
    <p style="margin-top:0;color:#666">
      <?= e(t('adm.hostname_cascade')) ?>
    </p>
    <p style="margin:0 0 10px;color:#8a6d3b;background:#fcf8e3;border:1px solid #faebcc;padding:8px;border-radius:4px">
      <?= e(t('adm.hostname_before')) ?>
    </p>
    <form method="post" action="<?= e(url('admin/server/hostname/change')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <input type="text" name="fqdn" value="<?= e($current) ?>" placeholder="panel.example.com" style="min-width:280px">
      <button type="submit" class="btn btn-sm btn-danger"
              data-confirm="<?= e(t('adm.change_hostname_confirm')) ?>"><?= e(t('adm.change_hostname')) ?></button>
    </form>
  </div>
</div>

<?php if (is_array($status) && !empty($status['steps'])): ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.last_change', ['hostname' => (string) ($status['fqdn'] ?? ''), 'date' => isset($status['at']) ? ' - ' . (string) $status['at'] : ''])) ?></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('adm.step')) ?></th><th><?= e(t('adm.result')) ?></th><th><?= e(t('adm.detail')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($status['steps'] as $s): ?>
        <tr>
          <td><?= e((string) $s['step']) ?></td>
          <td><?= !empty($s['ok']) ? '<span class="status status-active">' . e(t('adm.ok')) . '</span>' : '<span class="status status-disabled">' . e(t('adm.failed')) . '</span>' ?></td>
          <td style="color:#666"><?= e((string) $s['detail']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>