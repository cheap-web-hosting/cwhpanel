<?php $statuses = $statuses ?? []; $agentError = $agentError ?? null; ?>
<?php if ($agentError !== null): ?>
  <div class="flash flash-error" role="alert"><?= e($agentError) ?></div>
<?php endif; ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.host_services')) ?></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('adm.service')) ?></th><th><?= e(t('adm.state')) ?></th><th class="actions"><?= e(t('website.actions')) ?></th></tr></thead>
    <tbody>
      <?php if (empty($statuses)): ?>
        <?= empty_state(3, t('adm.no_services')) ?>
      <?php else: ?>
        <?php foreach ($statuses as $s): ?>
          <tr>
            <td><code><?= e($s['name']) ?></code></td>
            <td><?= $s['active'] ? '<span class="status status-active">' . e($s['state']) . '</span>' : '<span class="status status-disabled">' . e($s['state']) . '</span>' ?></td>
            <td class="actions">
              <?php if ($s['active']): ?>
                <form method="post" action="<?= e(url('admin/server/services/control')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="service" value="<?= e($s['name']) ?>">
                  <input type="hidden" name="action" value="restart">
                  <button type="submit" class="btn btn-sm" data-confirm="<?= e(t('adm.confirm_restart', ['name' => $s['name']])) ?>"><?= e(t('adm.restart')) ?></button>
                </form>
                <form method="post" action="<?= e(url('admin/server/services/control')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="service" value="<?= e($s['name']) ?>">
                  <input type="hidden" name="action" value="stop">
                  <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('adm.confirm_stop', ['name' => $s['name']])) ?>"><?= e(t('adm.stop')) ?></button>
                </form>
              <?php else: ?>
                <form method="post" action="<?= e(url('admin/server/services/control')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="service" value="<?= e($s['name']) ?>">
                  <input type="hidden" name="action" value="start">
                  <button type="submit" class="btn btn-sm btn-primary"><?= e(t('adm.start')) ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table></div>
  <p style="padding:0 16px 16px;color:#666"><?= e(t('adm.service_allowlist')) ?></p>
</div>
