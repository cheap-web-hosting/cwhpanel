<?php
$package = $package ?? null;
$old = $old ?? [];
$fields = $fields ?? [];

function pkgValue(?array $package, array $old, string $key, $default = 0) {
    if (array_key_exists($key, $old)) return $old[$key];
    return $package[$key] ?? $default;
}

$labels = [
    'name' => t('pkgf.name'),
    'slug' => t('pkgf.slug'),
    'disk_quota_mb' => t('pkgf.disk_quota_mb'),
    'bandwidth_mb' => t('pkgf.bandwidth_mb'),
    'max_domains' => t('pkgf.max_domains'),
    'max_subdomains' => t('pkgf.max_subdomains'),
    'max_databases' => t('pkgf.max_databases'),
    'max_email_accounts' => t('pkgf.max_email_accounts'),
    'max_ftp_accounts' => t('pkgf.max_ftp_accounts'),
    'max_cron_jobs' => t('pkgf.max_cron_jobs'),
    'max_nodejs_apps' => t('pkgf.max_nodejs_apps'),
    'max_python_apps' => t('pkgf.max_python_apps'),
    'max_cpu_percent' => t('pkgf.max_cpu_percent'),
    'max_memory_mb' => t('pkgf.max_memory_mb'),
    'max_processes' => t('pkgf.max_processes'),
    'max_io_mbs' => t('pkgf.max_io_mbs'),
    'disk_inodes' => t('pkgf.disk_inodes'),
    'max_iops' => t('pkgf.max_iops'),
    'php_max_children' => t('pkgf.php_max_children'),
    'php_memory_limit_mb' => t('pkgf.php_memory_limit_mb'),
    'php_max_execution_time' => t('pkgf.php_max_execution_time'),
    'max_node_memory_mb' => t('pkgf.max_node_memory_mb'),
    'max_python_memory_mb' => t('pkgf.max_python_memory_mb'),
    'database_quota_mb' => t('pkgf.database_quota_mb'),
    'max_connections' => t('pkgf.max_connections'),
    'backup_quota_mb' => t('pkgf.backup_quota_mb'),
    'nginx_workers' => t('pkgf.nginx_workers'),
    'nginx_max_body_mb' => t('pkgf.nginx_max_body_mb'),
    'nginx_req_per_sec' => t('pkgf.nginx_req_per_sec'),
    'nginx_req_burst' => t('pkgf.nginx_req_burst'),
    'mail_max_out_per_hour' => t('pkgf.mail_max_out_per_hour'),
    'mail_max_out_per_day' => t('pkgf.mail_max_out_per_day'),
    'mailbox_max_out_per_hour' => t('pkgf.mailbox_max_out_per_hour'),
    'mailbox_quota_max_mb' => t('pkgf.mailbox_quota_max_mb'),
    'mysql_max_user_connections' => t('pkgf.mysql_max_user_connections'),
    'mysql_max_queries_per_hour' => t('pkgf.mysql_max_queries_per_hour'),
    'mysql_max_updates_per_hour' => t('pkgf.mysql_max_updates_per_hour'),
    'mysql_max_statement_sec' => t('pkgf.mysql_max_statement_sec'),
];
?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e($package ? t('pkg.edit_lc') : t('pkg.add_lc')) ?></h2>
  </div>
  <form method="post" action="<?= e($package ? url('admin/packages/' . $package['id']) : url('admin/packages')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>

    <div class="field">
      <label class="field-label" for="name"><?= e($labels['name']) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="name" name="name" value="<?= e(pkgValue($package, $old, 'name', '')) ?>" required>
    </div>

    <div class="field">
      <label class="field-label" for="slug"><?= e($labels['slug']) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="slug" name="slug" value="<?= e(pkgValue($package, $old, 'slug', '')) ?>" required pattern="[A-Za-z0-9_-]+">
      <p class="field-help"><?= e(t('pkg.slug_hint')) ?></p>
    </div>

    <div class="field">
      <label class="field-label" for="description"><?= e(t('adm.description')) ?></label>
      <textarea class="input" id="description" name="description" rows="3"><?= e($old['description'] ?? $package['description'] ?? '') ?></textarea>
    </div>

    <fieldset class="fieldset">
      <legend class="fieldset-legend"><?= e(t('pkg.resource_limits')) ?></legend>
      <p class="field-help"><?= e(t('pkg.limits_hint')) ?></p>
      <div class="check-grid">
        <?php
        $sentinels = ['php_max_children' => 64, 'php_memory_limit_mb' => -1, 'php_max_execution_time' => -1];
        // A limit is either removable (Unlimited) or a mechanism that can be
        // switched off (Disabled) — never both. Fields in $noToggle have no
        // meaningful off state (nginx_workers floors at 1), so no checkbox.
        $toggleLabels = [
            'mysql_max_statement_sec' => t('pkg.disabled_kill'),
            'nginx_req_per_sec' => t('pkg.disabled_throttle'),
        ];
        $countFields = ['max_domains', 'max_subdomains', 'max_databases', 'max_email_accounts',
            'max_ftp_accounts', 'max_cron_jobs', 'max_nodejs_apps', 'max_python_apps'];
        // Count limits need no toggle (blank = unlimited, 0 = none); neither
        // does nginx_workers (0 floors at 1).
        $noToggle = array_merge(['nginx_workers'], $countFields);
        foreach ($fields as $field): if ($field === 'php_pooled') { continue; }
          $isCount = in_array($field, $countFields, true);
          $stored = array_key_exists($field, $old) ? $old[$field] : ($package[$field] ?? null);
          if ($isCount) {
              // NULL = unlimited (blank input); 0 = none allowed.
              $isOff = ($stored === null || $stored === '');
              $rawVal = $isOff ? '' : (string) (int) $stored;
          } else {
              $rawVal = (int) ($stored ?? ($field === 'mailbox_quota_max_mb' ? 1024 : 0));
              $isOff = $rawVal === ($sentinels[$field] ?? 0);
          }
          $toggleLabel = $toggleLabels[$field] ?? t('pkg.unlimited_toggle');
        ?>
          <div class="field">
            <label class="field-label" for="<?= e($field) ?>"><?= e($labels[$field]) ?></label>
            <input class="input" type="number" id="<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e($rawVal) ?>" min="<?= in_array($field, ['php_memory_limit_mb', 'php_max_execution_time'], true) ? '-1' : '0' ?>" <?= $isCount ? '' : 'required' ?><?= $isCount ? ' placeholder="Unlimited"' : '' ?>>
            <?php if ($isCount): ?>
            <p class="field-help"><?= e(t('pkg.blank_unlimited')) ?></p>
            <?php elseif (!in_array($field, $noToggle, true)): ?>
            <label class="check" style="margin-top:4px">
              <input type="checkbox" name="unlimited[<?= e($field) ?>]" value="1" <?= $isOff ? 'checked' : '' ?>>
              <span class="text-muted"><?= e($toggleLabel) ?></span>
            </label>
            <?php else: ?>
            <p class="field-help"><?= e(t('pkg.falls_back_1')) ?></p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <div class="field">
      <label class="field-label" for="php_version"><?= e(t('pkg.default_php')) ?></label>
      <select class="input" id="php_version" name="php_version">
        <?php foreach (($phpVersions ?? []) as $vid => $vlabel): ?>
          <option value="<?= e((string) $vid) ?>" <?= (string) pkgValue($package, $old, 'php_version', '84') === (string) $vid ? 'selected' : '' ?>><?= e('PHP ' . $vlabel) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="field-help"><?= e(t('pkg.default_php_hint')) ?></p>
    </div>

    <div class="field">
      <label class="check">
        <input type="checkbox" name="php_pooled" value="1" <?= pkgValue($package, $old, 'php_pooled') ? 'checked' : '' ?>>
        <span><?= e(t('pkg.pooled')) ?> <span class="text-muted"><?= e(t('pkg.pooled_hint')) ?></span></span>
      </label>
    </div>

    <fieldset class="fieldset">
      <legend class="fieldset-legend"><?= e(t('pkg.features')) ?></legend>
      <p class="field-help"><?= e(t('pkg.features_hint')) ?></p>
      <div class="check-grid">
        <?php foreach (($featureCatalog ?? []) as $key => [$flabel, $fdesc]): ?>
          <label class="check">
            <input type="checkbox" name="features[]" value="<?= e($key) ?>" <?= !empty($featureStates[$key]) ? 'checked' : '' ?>>
            <span><?= e(t('feature.' . $key)) ?> <span class="text-muted">- <?= e(t('feature.' . $key . '.desc')) ?></span></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <div class="field">
      <label class="check">
        <input type="checkbox" name="is_active" value="1" <?= pkgValue($package, $old, 'is_active', 1) ? 'checked' : '' ?>>
        <span><?= e(t('common.active')) ?></span>
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('pkg.save')) ?></button>
      <a href="<?= e(url('admin/packages')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
</div>