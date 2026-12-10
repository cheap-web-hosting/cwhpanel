<?php $old = $old ?? []; $domains = $domains ?? []; $phpVersions = $phpVersions ?? ['84' => '8.4 (system)']; ?>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('website.add')) ?></h2></div>
  <?php if (!$domains): ?>
    <p style="padding:16px"><?= e(t('website.add_domain_first')) ?> <a href="<?= e(url('panel/domains')) ?>"><?= e(t('website.manage_domains')) ?></a></p>
  <?php else: ?>
  <form method="post" action="<?= e(url('panel/websites')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="label"><?= e(t('website.label')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="label" name="label" value="<?= e($old['label'] ?? '') ?>" required>
    </div>
    <div class="field">
      <label class="field-label" for="domain_id"><?= e(t('common.domain')) ?> <span class="text-muted">*</span></label>
      <select class="input" id="domain_id" name="domain_id" required>
        <option value=""><?= e(t('common.select_domain')) ?></option>
        <?php foreach ($domains as $d): ?>
          <option value="<?= e($d['id']) ?>" <?= (string) ($old['domain_id'] ?? '') === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label class="field-label" for="document_root"><?= e(t('common.document_root')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="document_root" name="document_root" value="<?= e($old['document_root'] ?? '') ?>" placeholder="/home/username/public_html" required>
    </div>
    <div class="field">
      <label class="field-label" for="php_version"><?= e(t('website.php_version')) ?></label>
      <select class="input" id="php_version" name="php_version">
        <?php foreach ($phpVersions as $id => $label): $ver = substr($id,0,1) . '.' . substr($id,1,1); ?>
          <option value="<?= e($ver) ?>" <?= (($old['php_version'] ?? '8.4') === $ver ? 'selected' : '') ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('website.create')) ?></button>
      <a href="<?= e(url('panel/websites')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
  <?php endif; ?>
</div>
