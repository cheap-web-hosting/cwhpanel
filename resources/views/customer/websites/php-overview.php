<?php $websites = $websites ?? []; ?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('website.php_overview')) ?></h2>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('website.website')) ?></th><th><?= e(t('common.domain')) ?></th><th><?= e(t('website.php_version')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($websites)): ?>
          <?= empty_state(4, t('common.no_websites')) ?>
        <?php else: ?>
          <?php foreach ($websites as $w): ?>
            <tr>
              <td><strong><?= e($w['label']) ?></strong></td>
              <td><?= e($w['domain_name'] ?? '—') ?></td>
              <td><code><?= e($w['php_version'] ?? '—') ?></code></td>
              <td class="actions">
                <a href="<?= e(url('panel/websites/' . $w['id'] . '/php')) ?>" class="btn btn-sm btn-primary"><?= e(t('website.change_php')) ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
