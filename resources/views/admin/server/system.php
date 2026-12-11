<?php $system = $system ?? []; ?>
<?php function fmtKb(int $kb): string { if ($kb===0) return '0 KB'; $u=['KB','MB','GB','TB']; $i=min(floor(log($kb,1024)),count($u)-1); return round($kb/pow(1024,$i),1).' '.$u[$i]; } ?>

<div class="table-wrap">
  <table class="table table-info">
    <tbody>
      <tr><th><?= e(t('adm.hostname')) ?></th><td><?= e($system['hostname'] ?? '—') ?></td></tr>
      <tr><th><?= e(t('adm.os')) ?></th><td><?= e($system['os']['pretty'] ?? '—') ?></td></tr>
      <tr><th><?= e(t('adm.kernel')) ?></th><td><?= e($system['kernel'] ?? '—') ?></td></tr>
      <tr><th><?= e(t('adm.uptime')) ?></th><td><?= e($system['uptime']['human'] ?? '—') ?> (<?= e($system['uptime']['seconds'] ?? 0) ?> <?= e(t('adm.uptime_seconds')) ?>)</td></tr>
      <tr><th><?= e(t('adm.load_windows')) ?></th><td><?= e(($system['load']['1m'] ?? 0) . ' / ' . ($system['load']['5m'] ?? 0) . ' / ' . ($system['load']['15m'] ?? 0)) ?></td></tr>
      <tr><th><?= e(t('adm.cpu')) ?></th><td><?= e(($system['cpu']['cores'] ?? 0) . ' ' . t('adm.cores') . ' - ' . ($system['cpu']['model'] ?? 'Unknown')) ?></td></tr>
      <tr><th><?= e(t('adm.memory_total')) ?></th><td><?= e(fmtKb($system['memory']['total'] ?? 0)) ?></td></tr>
      <tr><th><?= e(t('adm.memory_used')) ?></th><td><?= e(fmtKb($system['memory']['used'] ?? 0) . ' (' . ($system['memory']['used_percent'] ?? 0) . '%)') ?></td></tr>
      <tr><th><?= e(t('adm.disk_total')) ?></th><td><?= e(fmtKb($system['disk']['total'] ?? 0)) ?></td></tr>
      <tr><th><?= e(t('adm.disk_used')) ?></th><td><?= e(fmtKb($system['disk']['used'] ?? 0) . ' (' . ($system['disk']['used_percent'] ?? 0) . '%)') ?></td></tr>
      <tr><th><?= e(t('adm.php_version')) ?></th><td><?= e($system['php'] ?? '—') ?></td></tr>
      <tr><th><?= e(t('adm.db_version')) ?></th><td><?= e($system['database'] ?? '—') ?></td></tr>
    </tbody>
  </table>
</div>