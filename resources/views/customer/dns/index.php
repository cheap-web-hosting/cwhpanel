<?php $zones = $zones ?? []; ?>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('dns.my_zones')) ?></h2></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('dns.zone')) ?></th><th><?= e(t('dns.dnssec')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($zones)): ?>
          <?= empty_state(3, t('dns.no_zones')) ?>
        <?php else: ?>
          <?php foreach ($zones as $z): ?>
            <tr>
              <td><strong><?= e($z['name']) ?></strong></td>
              <td><?= $z['dnssec'] ? e(t('common.enabled')) : e(t('common.disabled')) ?></td>
              <td class="actions">
                <a href="<?= e(url('panel/dns/zones/' . $z['name'])) ?>" class="btn btn-sm"><?= e(t('common.manage')) ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
