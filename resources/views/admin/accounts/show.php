<?php $account = $account ?? []; $logs = $logs ?? []; $sshKeys = $sshKeys ?? []; $sshShell = $sshShell ?? 'unknown'; $sshEnabled = $sshEnabled ?? false; ?>

<div class="cards-grid">
  <div class="card"><div class="card-label"><?= e(t('common.username')) ?></div><div class="card-value"><?= e($account['username']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.domain')) ?></div><div class="card-value"><?= e($account['domain']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.email')) ?></div><div class="card-value"><?= e($account['email'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.package')) ?></div><div class="card-value"><?= e($account['package_name'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.home')) ?></div><div class="card-value"><code><?= e($account['home_dir'] ?? '—') ?></code></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.status')) ?></div><div class="card-value"><?= e($account['status']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.nginx_worker')) ?></div><div class="card-value"><?= e(!empty($account['nginx_worker_enabled']) ? t('adm.isolated') : t('adm.shared_lc')) ?></div></div>
</div>

<h2 class="section-title"><?= e(t('adm.resource_limits')) ?></h2>
<div class="cards-grid">
  <div class="card"><div class="card-label"><?= e(t('adm.disk')) ?></div><div class="card-value"><?= e($account['disk_quota_mb'] ?? 0) ?> MB</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.bandwidth')) ?></div><div class="card-value"><?= e($account['bandwidth_mb'] ?? 0) ?> MB</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.domains')) ?></div><div class="card-value"><?= ($account['max_domains'] ?? null) === null ? t('dashboard.unlimited') : e((string) $account['max_domains']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.databases')) ?></div><div class="card-value"><?= ($account['max_databases'] ?? null) === null ? t('dashboard.unlimited') : e((string) $account['max_databases']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.email')) ?></div><div class="card-value"><?= ($account['max_email_accounts'] ?? null) === null ? t('dashboard.unlimited') : e((string) $account['max_email_accounts']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.cpu')) ?></div><div class="card-value"><?= e($account['max_cpu_percent'] ?? 0) ?>%</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.memory')) ?></div><div class="card-value"><?= e($account['max_memory_mb'] ?? 0) ?> MB</div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.processes')) ?></div><div class="card-value"><?= e($account['max_processes'] ?? 0) ?></div></div>
</div>

<h2 class="section-title"><?= e(t('website.actions')) ?></h2>
<div class="panel" style="padding:16px">
  <div class="form-actions">
    <a href="<?= e(url('admin/accounts/' . $account['id'] . '/edit')) ?>" class="btn"><?= e(t('common.edit')) ?></a>
    <?php if ($account['status'] === 'active'): ?>
      <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/suspend')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn" data-confirm="<?= e(t('adm.confirm_suspend', ['user' => $account['username']])) ?>"><?= e(t('adm.suspend')) ?></button>
      </form>
    <?php elseif ($account['status'] === 'suspended'): ?>
      <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/unsuspend')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary"><?= e(t('adm.unsuspend')) ?></button>
      </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/reprovision')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn" data-confirm="<?= e(t('adm.confirm_reprovision', ['user' => $account['username']])) ?>"><?= e(t('adm.reprovision')) ?></button>
    </form>
    <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/toggle-nginx-worker')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn" data-confirm="<?= e(t('adm.confirm_toggle_isolated', ['user' => $account['username']])) ?>">
        <?= e(!empty($account['nginx_worker_enabled']) ? t('adm.disable_worker') : t('adm.enable_worker')) ?>
      </button>
    </form>
    <?php if ($account['status'] !== 'terminated'): ?>
      <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/terminate')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-danger" data-confirm="<?= e(t('adm.confirm_terminate', ['user' => $account['username']])) ?>"><?= e(t('adm.terminate')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php
$webEngines = $webEngines ?? [];
$webEngineEffective = $webEngineEffective ?? 'nginx';
$webEngineDefault = $webEngineDefault ?? 'nginx';
$webEngineStatus = $webEngineStatus ?? 'unknown';
$webOverride = (string) ($account['web_engine'] ?? '');
?>
<h2 class="section-title"><?= e(tx('Site web server')) ?></h2>
<div class="panel" style="padding:16px">
  <p class="text-muted" style="margin-top:0"><?= e(tx('Nginx stays the public edge (TLS, ACME, WAF, rate limits, IP denies). The selected engine serves this account on a loopback backend and executes PHP through the same PHP-FPM masters.')) ?></p>
  <p>
    <?= e(tx('Effective engine')) ?>: <strong><?= e($webEngines[$webEngineEffective]['label'] ?? $webEngineEffective) ?></strong>
    <span class="text-muted">(<?= e($webOverride === '' ? tx('inherits the default') : tx('explicit override')) ?>)</span>
    &middot; <?= e(tx('Default')) ?>: <code><?= e($webEngineDefault) ?></code>
    &middot; <?= e(tx('Backend')) ?>: <code><?= e($webEngineStatus) ?></code>
  </p>
  <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/web-engine')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="web-engine"><?= e(tx('Engine for this account')) ?></label>
      <select class="input" id="web-engine" name="engine" style="max-width:280px">
        <option value="" <?= $webOverride === '' ? 'selected' : '' ?>><?= e(tx('Inherit default')) ?></option>
        <?php foreach ($webEngines as $id => $meta): if (empty($meta['available'])) { continue; } ?>
          <option value="<?= e($id) ?>" <?= $webOverride === $id ? 'selected' : '' ?>>
            <?= e($meta['label']) ?><?= !empty($meta['paid']) ? ' (' . e(tx('paid')) . ')' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(tx('Switch engine')) ?></button>
    </div>
  </form>
</div>

<h2 class="section-title"><?= e(t('sec.ssh_access')) ?></h2>
<?php if (!empty($agentError)): ?>
  <div class="flash flash-error" style="margin-bottom:12px"><?= e($agentError) ?></div>
<?php endif; ?>
<div class="panel" style="padding:16px">
  <?php $sshMode = $sshMode ?? ($sshEnabled ? 'full' : 'off'); ?>
  <p><?= e(t('sec.login_shell')) ?> <code><?= e($sshShell) ?></code>
    <?php if ($sshMode === 'jailed'): ?><span class="status status-active"><?= e(t('sec.jailed')) ?></span>
    <?php elseif ($sshMode === 'full'): ?><span class="status status-active"><?= e(t('adm.full_legacy_switch')) ?></span>
    <?php elseif ($sshMode === 'unknown'): ?><span class="status status-disabled"><?= e(t('sec.unknown_agent')) ?></span>
    <?php else: ?><span class="status status-disabled"><?= e(t('sec.ssh_disabled')) ?></span><?php endif; ?></p>
  <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/ssh/shell')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="check"><input type="radio" name="mode" value="jailed" <?= $sshMode === 'jailed' ? 'checked' : '' ?>> <span><?= e(t('sec.jailed')) ?> <span class="text-muted"><?= e(t('adm.jailed_hint')) ?></span></span></label>
      <label class="check"><input type="radio" name="mode" value="off" <?= $sshMode === 'off' ? 'checked' : '' ?>> <span><?= e(t('sec.ssh_disabled')) ?> <span class="text-muted"><?= e(t('sec.disabled_hint')) ?></span></span></label>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('sec.update_ssh')) ?></button>
    </div>
  </form>
</div>
<div class="table-wrap"><table class="table">
  <thead><tr><th>#</th><th><?= e(t('common.type')) ?></th><th><?= e(t('sec.comment')) ?></th><th><?= e(t('sec.fingerprint')) ?></th><th class="actions"><?= e(t('website.actions')) ?></th></tr></thead>
  <tbody>
    <?php if (empty($sshKeys)): ?>
      <?= empty_state(5, t('sec.no_keys')) ?>
    <?php else: ?>
      <?php foreach ($sshKeys as $k): ?>
        <tr>
          <td><?= e((string) ($k['index'] + 1)) ?></td>
          <td><code><?= e($k['type']) ?></code></td>
          <td><?= e($k['comment'] !== '' ? $k['comment'] : '—') ?></td>
          <td><code><?= e($k['fingerprint']) ?></code></td>
          <td class="actions">
            <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/ssh/keys/' . $k['index'] . '/delete')) ?>" class="inline-form">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('sec.remove_key_confirm')) ?>"><?= e(t('sec.remove')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table></div>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/ssh/keys')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="ssh-key"><?= e(t('sec.add_public_key')) ?></label>
      <textarea class="input" id="ssh-key" name="key" rows="3" required placeholder="<?= e(t('sec.public_key_ph')) ?>" style="font-family:monospace"></textarea>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('sec.add_key')) ?></button>
    </div>
  </form>
</div>

<?php if ($account['user_id']): ?>
  <h2 class="section-title"><?= e(t('adm.panel_login_password')) ?></h2>
  <p class="text-muted"><?= e(t('adm.panel_pw_hint')) ?></p>
  <div class="panel" style="padding:16px">
    <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/change-password')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <div class="field">
        <label class="field-label" for="password"><?= e(t('account.new_password')) ?></label>
        <input class="input" type="password" autocomplete="new-password" id="password" name="password" required minlength="<?= e(config('auth.min_password_length', 10)) ?>">
        <p class="field-help"><?= e(t('account.min_chars', ['count' => (int) config('auth.min_password_length', 10)])) ?></p>
      </div>
      <div class="field">
        <label class="field-label" for="password_confirmation"><?= e(t('adm.confirm_password')) ?></label>
        <input class="input" type="password" autocomplete="new-password" id="password_confirmation" name="password_confirmation" required>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e(t('account.change_password')) ?></button>
      </div>
    </form>
  </div>
<?php else: ?>
  <h2 class="section-title"><?= e(t('adm.panel_login_password')) ?></h2>
  <p class="text-muted"><?= e(t('adm.no_panel_login')) ?></p>
<?php endif; ?>

<?php if (!empty($has_system_user)): ?>
  <h2 class="section-title"><?= e(t('adm.system_password_ssh')) ?></h2>
  <p class="text-muted"><?= e(t('adm.system_pw_hint', ['user' => $account['username']])) ?></p>
  <div class="panel" style="padding:16px">
    <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/change-system-password')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <div class="field">
        <label class="field-label" for="sys_password"><?= e(t('account.new_system_password')) ?></label>
        <input class="input" type="password" autocomplete="new-password" id="sys_password" name="password" required minlength="<?= e(config('auth.min_password_length', 10)) ?>">
        <p class="field-help"><?= e(t('account.min_chars', ['count' => (int) config('auth.min_password_length', 10)])) ?></p>
      </div>
      <div class="field">
        <label class="field-label" for="sys_password_confirmation"><?= e(t('adm.confirm_system_password')) ?></label>
        <input class="input" type="password" autocomplete="new-password" id="sys_password_confirmation" name="password_confirmation" required>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e(t('account.change_system_password_btn')) ?></button>
      </div>
    </form>
  </div>
<?php endif; ?>

<?php if (!empty($account['user_id'])): ?>
<h2 class="section-title"><?= e(t('adm.impersonate')) ?></h2>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/impersonate')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <p class="text-muted" style="margin:0"><?= e(t('adm.impersonate_hint')) ?></p>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary" data-confirm="<?= e(t('adm.impersonate_confirm')) ?>"><?= e(t('adm.login_as_customer')) ?></button>
    </div>
  </form>
</div>
<?php endif; ?>

<h2 class="section-title"><?= e(t('adm.backup_encryption')) ?></h2>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/backup-encryption')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <input type="hidden" name="enabled" value="<?= !empty($account['backup_encrypted']) ? '0' : '1' ?>">
    <p class="text-muted" style="margin:0"><?= e(t('adm.backup_encryption_hint', ['state' => !empty($account['backup_encrypted']) ? t('adm.encrypted_state') : t('adm.unencrypted_state')])) ?></p>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(!empty($account['backup_encrypted']) ? t('adm.disable_encryption') : t('adm.enable_encryption')) ?></button>
    </div>
  </form>
</div>

<h2 class="section-title"><?= e(t('adm.provisioning_log')) ?></h2>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('adm.operation')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('common.command')) ?></th><th><?= e(t('common.time')) ?></th></tr></thead>
    <tbody>
      <?php if (empty($logs)): ?>
        <?= empty_state(4, t('adm.no_provisioning')) ?>
      <?php else: ?>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td><code><?= e($l['operation']) ?></code></td>
            <td><?= e($l['status']) ?></td>
            <td><code class="text-muted"><?= e($l['command'] ?? '') ?></code></td>
            <td class="nowrap"><?= e($l['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
