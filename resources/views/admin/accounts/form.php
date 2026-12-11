<?php
$account = $account ?? null;
$old = $old ?? [];
$packages = $packages ?? [];

function acctValue(?array $account, array $old, string $key, $default = '') {
    if (array_key_exists($key, $old)) return $old[$key];
    return $account[$key] ?? $default;
}
?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e($account ? t('adm.edit_account_lc') : t('adm.add_account_lc')) ?></h2>
  </div>
  <?php if (!$packages): ?>
    <p style="padding:16px"><?= e(t('adm.package_required')) ?> <a href="<?= e(url('admin/packages')) ?>"><?= e(t('adm.manage_packages')) ?></a></p>
  <?php else: ?>
  <form method="post" action="<?= e($account ? url('admin/accounts/' . $account['id']) : url('admin/accounts')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>

    <?php if (!$account): ?>
      <div class="field">
        <label class="field-label" for="username"><?= e(t('adm.system_username')) ?> <span class="text-muted">*</span></label>
        <input class="input" type="text" id="username" name="username" value="<?= e(acctValue($account, $old, 'username')) ?>" required pattern="[A-Za-z0-9_-]+">
        <p class="field-help"><?= e(t('adm.username_hint')) ?></p>
      </div>
    <?php else: ?>
      <div class="field">
        <label class="field-label"><?= e(t('adm.system_username')) ?></label>
        <input class="input" type="text" value="<?= e($account['username']) ?>" disabled>
      </div>
    <?php endif; ?>

    <div class="field">
      <label class="field-label" for="domain"><?= e(t('adm.primary_domain')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="domain" name="domain" value="<?= e(acctValue($account, $old, 'domain')) ?>" required>
    </div>

    <div class="field">
      <label class="field-label" for="email"><?= e(t('adm.contact_email')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="email" id="email" name="email" value="<?= e(acctValue($account, $old, 'email')) ?>" required>
      <p class="field-help"><?= e(t('adm.contact_email_hint')) ?></p>
    </div>

    <div class="field">
      <label class="field-label" for="package_id"><?= e(t('adm.hosting_package')) ?> <span class="text-muted">*</span></label>
      <select class="input" id="package_id" name="package_id" required>
        <option value=""><?= e(t('adm.select_package')) ?></option>
        <?php foreach ($packages as $p): ?>
          <option value="<?= e($p['id']) ?>" <?= (string) acctValue($account, $old, 'package_id') === (string) $p['id'] ? 'selected' : '' ?>>
            <?= e($p['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php if (!$account): ?>
      <div class="field">
        <label class="field-label" for="password"><?= e(t('common.password')) ?> <span class="text-muted">*</span></label>
        <input class="input" type="password" autocomplete="new-password" id="password" name="password" required minlength="<?= e(config('auth.min_password_length', 10)) ?>">
        <p class="field-help"><?= e(t('adm.password_hint', ['count' => (int) config('auth.min_password_length', 10)])) ?></p>
      </div>
    <?php endif; ?>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e($account ? t('adm.save_account') : t('adm.create_account')) ?></button>
      <a href="<?= e(url('admin/accounts')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
  <?php endif; ?>
</div>
