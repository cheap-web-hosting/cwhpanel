<?php $websites = $websites ?? []; $search = $search ?? ''; ?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('adm.all_websites')) ?></h2>
    <a href="<?= e(url('admin/websites/create')) ?>" class="btn btn-primary"><?= e(t('adm.add_website')) ?></a>
  </div>
  <form method="get" action="<?= e(url('admin/websites')) ?>" class="filter-bar">
    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('adm.search_label_domain')) ?>">
    <button type="submit" class="btn"><?= e(t('wm.search')) ?></button>
  </form>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('website.label')) ?></th><th><?= e(t('common.domain')) ?></th><th><?= e(t('adm.account')) ?></th><th><?= e(t('common.php')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($websites)): ?>
          <?= empty_state(6, t('adm.no_websites') . ' <a href="' . e(url('admin/websites/create')) . '">' . e(t('adm.create_one')) . '</a>.') ?>
        <?php else: ?>
          <?php foreach ($websites as $w): ?>
            <tr>
              <td><strong><?= e($w['label']) ?></strong></td>
              <td><?= e($w['domain_name'] ?? '—') ?></td>
              <td><?= e($w['username'] ?? '—') ?></td>
              <td><?= e($w['php_version'] ?? '—') ?></td>
              <td><?= $w['status'] === 'active' ? '<span class="status status-active">' . e(t('common.active')) . '</span>' : '<span class="status status-disabled">' . e($w['status']) . '</span>' ?></td>
              <td class="actions">
                <a href="<?= e(url('admin/websites/' . $w['id'])) ?>" class="btn btn-sm"><?= e(t('common.view')) ?></a>
                <a href="<?= e(url('admin/websites/' . $w['id'] . '/edit')) ?>" class="btn btn-sm"><?= e(t('common.edit')) ?></a>
                <a href="<?= e(url('admin/websites/' . $w['id'] . '/nginx')) ?>" class="btn btn-sm"><?= e(t('adm.nginx')) ?></a>
                <form method="post" action="<?= e(url('admin/websites/' . $w['id'] . '/delete')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('website.confirm_delete', ['label' => $w['label']])) ?>"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>