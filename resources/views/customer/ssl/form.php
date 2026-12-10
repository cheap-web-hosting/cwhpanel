<?php $domains = $domains ?? []; ?>
<?php $opts = function () use ($domains) {
    $h = '<option value="">' . e(t('ssl.select')) . '</option>';
    foreach ($domains as $d) { $h .= '<option value="' . e($d['id']) . '">' . e($d['name']) . '</option>'; }
    return $h;
}; ?>

<div class="panel" style="margin-bottom:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('ssl.letsencrypt')) ?></h2></div>
  <form method="post" action="<?= e(url('panel/ssl')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <p class="text-muted" style="margin:0"><?= e(t('ssl.le_hint')) ?></p>
    <div class="field">
      <label class="field-label" for="le_domain_id"><?= e(t('common.domain')) ?> <span class="text-muted">*</span></label>
      <select class="input" id="le_domain_id" name="domain_id" required><?= $opts() ?></select>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('ssl.issue_le')) ?></button>
    </div>
  </form>
</div>

<div class="panel" style="margin-bottom:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('ssl.own_cert')) ?></h2></div>
  <form method="post" action="<?= e(url('panel/ssl/custom')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <p class="text-muted" style="margin:0"><?= e(t('ssl.own_hint')) ?></p>
    <div class="field">
      <label class="field-label" for="custom_domain_id"><?= e(t('common.domain')) ?> <span class="text-muted">*</span></label>
      <select class="input" id="custom_domain_id" name="domain_id" required><?= $opts() ?></select>
    </div>
    <div class="field">
      <label class="field-label" for="certificate"><?= e(t('ssl.cert_pem')) ?> <span class="text-muted">*</span></label>
      <textarea class="input" id="certificate" name="certificate" rows="8" required spellcheck="false" placeholder="-----BEGIN CERTIFICATE-----"></textarea>
    </div>
    <div class="field">
      <label class="field-label" for="private_key"><?= e(t('ssl.private_key_pem')) ?> <span class="text-muted">*</span></label>
      <textarea class="input" id="private_key" name="private_key" rows="8" required spellcheck="false" placeholder="-----BEGIN PRIVATE KEY-----"></textarea>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('ssl.install_custom')) ?></button>
    </div>
  </form>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('ssl.self_signed')) ?></h2></div>
  <form method="post" action="<?= e(url('panel/ssl/self-signed')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <p class="text-muted" style="margin:0"><?= e(t('ssl.self_hint')) ?></p>
    <div class="field">
      <label class="field-label" for="ss_domain_id"><?= e(t('common.domain')) ?> <span class="text-muted">*</span></label>
      <select class="input" id="ss_domain_id" name="domain_id" required><?= $opts() ?></select>
    </div>
    <div class="field">
      <label class="field-label" for="days"><?= e(t('ssl.validity')) ?></label>
      <input class="input" type="number" id="days" name="days" value="90" min="1" max="3650">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('ssl.issue_self')) ?></button>
      <a href="<?= e(url('panel/ssl')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
</div>
