<?php
$domain = $domain ?? null;
$old = $old ?? [];
$accounts = $accounts ?? [];
$parentDomains = $parentDomains ?? [];
?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('domain.add_sub')) ?></h2></div>
  <form method="post" action="<?= e(url('admin/domains')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="subdomain">

    <div class="field">
      <label class="field-label" for="parent_domain_id"><?= e(t('domain.parent')) ?> <span class="text-muted">*</span></label>
      <select class="input" id="parent_domain_id" name="parent_domain_id" required>
        <option value=""><?= e(t('adm.select_parent')) ?></option>
        <?php foreach ($parentDomains as $p): ?>
          <option value="<?= e($p['id']) ?>" <?= (int)($old['parent_domain_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label class="field-label" for="subdomain"><?= e(t('domain.subdomain')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="subdomain" name="subdomain" value="<?= e($old['subdomain'] ?? '') ?>" placeholder="blog" required>
      <p class="field-help"><?= e(t('domain.creates')) ?> <code>blog.example.com</code>.</p>
    </div>

    <div class="field">
      <label class="field-label" for="account_id"><?= e(t('adm.account')) ?> <span class="text-muted"><?= e(t('adm.inherits_parent')) ?></span></label>
      <select class="input" id="account_id" name="account_id">
        <option value=""><?= e(t('adm.inherit_parent')) ?></option>
        <?php foreach ($accounts as $a): ?>
          <option value="<?= e($a['id']) ?>"><?= e($a['username']) ?> (<?= e($a['domain']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('domain.add_sub')) ?></button>
      <a href="<?= e(url('admin/domains')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
</div>