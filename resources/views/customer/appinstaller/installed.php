<?php $rows = $rows ?? []; ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('appinstaller.installed')) ?></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('appinstaller.application')) ?></th><th><?= e(t('appinstaller.version')) ?></th><th><?= e(t('common.domain')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <?= empty_state(5, t('appinstaller.no_installed') . ' <a href="' . e(url('panel/appinstaller')) . '">' . e(t('appinstaller.browse')) . '</a>.') ?>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= e($r['app_name']) ?></strong></td>
          <td><?= e($r['version']) ?></td>
          <td><?= e($r['domain']) ?><?= $r['directory'] ? '/' . e($r['directory']) : '' ?></td>
          <td><?= $r['status'] === 'completed' ? '<span class="status status-active">' . e(t('common.active')) . '</span>' : (($r['status'] === 'failed' ? '<span class="status status-failed">' . e(t('common.failed')) . '</span>' : '<span class="status status-disabled">'.e($r['status']).'</span>')) ?></td>
          <td class="actions"><a href="<?= e(url('panel/appinstaller/installed/'.$r['id'])) ?>" class="btn btn-sm"><?= e(t('appinstaller.manage')) ?></a></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>