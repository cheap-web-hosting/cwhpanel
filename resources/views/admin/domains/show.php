<?php $domain = $domain ?? []; ?>

<div class="cards-grid">
  <div class="card"><div class="card-label"><?= e(t('common.domain')) ?></div><div class="card-value"><?= e($domain['name']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.account')) ?></div><div class="card-value"><?= e($domain['username'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.type')) ?></div><div class="card-value"><?= e($domain['type']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.status')) ?></div><div class="card-value"><?= e($domain['status']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.document_root')) ?></div><div class="card-value"><code><?= e($domain['document_root'] ?? '—') ?></code></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.redirect')) ?></div><div class="card-value"><?= e($domain['redirect_url'] ?? '—') ?></div></div>
</div>

<div class="panel" style="padding:16px">
  <div class="form-actions">
    <a href="<?= e(url('admin/domains/' . $domain['id'] . '/edit')) ?>" class="btn"><?= e(t('common.edit')) ?></a>
    <form method="post" action="<?= e(url('admin/domains/' . $domain['id'] . '/delete')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-danger" data-confirm="<?= e(t('domain.confirm_delete', ['name' => $domain['name']])) ?>"><?= e(t('common.delete')) ?></button>
    </form>
  </div>
</div>