<?php $domains = $domains ?? []; $search = $search ?? ''; ?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('adm.all_domains')) ?></h2>
    <a href="<?= e(url('admin/domains/create')) ?>" class="btn btn-primary"><?= e(t('domain.add')) ?></a>
  </div>
  <form method="get" action="<?= e(url('admin/domains')) ?>" class="filter-bar">
    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('adm.search_domain')) ?>">
    <button type="submit" class="btn"><?= e(t('wm.search')) ?></button>
  </form>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('common.domain')) ?></th><th><?= e(t('adm.account')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($domains)): ?>
          <?= empty_state(5, t('adm.no_domains_found') . ' <a href="' . e(url('admin/domains/create')) . '">' . e(t('adm.create_one')) . '</a>.') ?>
        <?php else: ?>
          <?php foreach ($domains as $d): ?>
            <tr>
              <td><strong><?= e($d['name']) ?></strong></td>
              <td><?= e($d['username'] ?? '—') ?></td>
              <td><?= e($d['type']) ?></td>
              <td><?= $d['status'] === 'active' ? '<span class="status status-active">' . e(t('common.active')) . '</span>' : '<span class="status status-disabled">' . e($d['status']) . '</span>' ?></td>
              <td class="actions">
                <a href="<?= e(url('admin/domains/' . $d['id'])) ?>" class="btn btn-sm"><?= e(t('common.view')) ?></a>
                <a href="<?= e(url('admin/domains/' . $d['id'] . '/edit')) ?>" class="btn btn-sm"><?= e(t('common.edit')) ?></a>
                <form method="post" action="<?= e(url('admin/domains/' . $d['id'] . '/delete')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('domain.confirm_delete', ['name' => $d['name']])) ?>"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>