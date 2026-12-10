<?php $domains = $domains ?? []; ?>
<?php
$typeLabel = function (string $t): string {
    switch ($t) {
        case 'main': return t('domains.main');
        case 'addon': return t('domains.addon');
        case 'parked': return t('domains.parked');
        case 'subdomain': return t('domains.subdomain');
        default: return ucfirst($t);
    }
};
?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('common.my_domains')) ?></h2>
    <a href="<?= e(url('panel/domains/create')) ?>" class="btn btn-primary"><?= e(t('common.add_domain')) ?></a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('common.domain')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('common.document_root')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($domains)): ?>
          <?= empty_state(5, t('domains.empty', [e(url('panel/domains/create'))])) ?>
        <?php else: ?>
          <?php foreach ($domains as $d): ?>
            <tr>
              <td><strong><?= e($d['name']) ?></strong></td>
              <td><?= e($typeLabel($d['type'])) ?></td>
              <td><code><?= e($d['document_root'] ?? '—') ?></code></td>
              <td><?= $d['status'] === 'active' ? '<span class="status status-active">' . e(t('common.active')) . '</span>' : '<span class="status status-disabled">' . e($d['status']) . '</span>' ?></td>
              <td class="actions">
                <a href="<?= e(url('panel/domains/' . $d['id'])) ?>" class="btn btn-sm"><?= e(t('common.manage')) ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>