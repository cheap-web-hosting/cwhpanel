<?php $websites = $websites ?? []; ?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('common.my_websites')) ?></h2>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('common.label')) ?></th><th><?= e(t('common.domain')) ?></th><th><?= e(t('common.php')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($websites)): ?>
          <?= empty_state(5, t('common.no_websites')) ?>
        <?php else: ?>
          <?php foreach ($websites as $w): ?>
            <tr>
              <td><strong><?= e($w['label']) ?></strong></td>
              <td><?= e($w['domain_name'] ?? '—') ?></td>
              <td><?= e($w['php_version'] ?? '—') ?></td>
              <td><?= $w['status'] === 'active' ? '<span class="status status-active">' . e(t('common.active')) . '</span>' : '<span class="status status-disabled">' . e($w['status']) . '</span>' ?></td>
              <td class="actions">
                <a href="<?= e(url('panel/websites/' . $w['id'])) ?>" class="btn btn-sm"><?= e(t('common.manage')) ?></a>
                <a href="<?= e(url('panel/websites/' . $w['id'] . '/php')) ?>" class="btn btn-sm" title="<?= e(t('common.php')) ?> settings (<?= e($w['php_version'] ?? '') ?>)"><?= icon('settings', 14) ?> PHP</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>