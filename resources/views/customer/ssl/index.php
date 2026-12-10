<?php $certs = $certs ?? []; ?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('ssl.my_certificates')) ?></h2>
    <a href="<?= e(url('panel/ssl/create')) ?>" class="btn btn-primary"><?= e(t('ssl.issue')) ?></a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('common.domain')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('ssl.expires')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($certs)): ?>
          <?= empty_state(5, t('ssl.no_certificates') . ' <a href="' . e(url('panel/ssl/create')) . '">' . e(t('ssl.issue_one')) . '</a>.') ?>
        <?php else: ?>
          <?php foreach ($certs as $c): ?>
            <tr>
              <td><strong><?= e($c['domain_name']) ?></strong></td>
              <td><?= e($c['type']) ?></td>
              <td class="nowrap"><?= e($c['expires_at'] ?? '—') ?></td>
              <td><?= e($c['status']) ?></td>
              <td class="actions">
                <a href="<?= e(url('panel/ssl/' . $c['id'])) ?>" class="btn btn-sm"><?= e(t('common.view')) ?></a>
                <form method="post" action="<?= e(url('panel/ssl/' . $c['id'] . '/delete')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('ssl.delete_confirm')) ?>"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>