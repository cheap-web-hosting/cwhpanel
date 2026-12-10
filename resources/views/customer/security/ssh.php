<?php $account = $account ?? []; $keys = $keys ?? []; $shell = $shell ?? 'unknown'; $sshEnabled = $sshEnabled ?? false; ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('sec.ssh_access')) ?></h2></div>
  <div style="padding:16px">
    <?php $sshMode = $sshMode ?? ($sshEnabled ? 'full' : 'off'); ?>
    <p><?= e(t('sec.login_shell')) ?> <code><?= e($shell) ?></code>
      <?php if ($sshMode === 'jailed'): ?><span class="status status-active"><?= e(t('sec.jailed')) ?></span>
      <?php elseif ($sshMode === 'full'): ?><span class="status status-active"><?= e(t('sec.full_legacy')) ?></span>
      <?php elseif ($sshMode === 'unknown'): ?><span class="status status-disabled"><?= e(t('sec.unknown_agent')) ?></span>
      <?php else: ?><span class="status status-disabled"><?= e(t('sec.ssh_disabled')) ?></span><?php endif; ?></p>
    <p class="text-muted"><?= e(t('sec.ssh_ftp_note')) ?></p>
    <form method="post" action="<?= e(url('panel/security/ssh/shell')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <div class="field">
        <label class="check"><input type="radio" name="mode" value="jailed" <?= $sshMode === 'jailed' ? 'checked' : '' ?>> <span><?= e(t('sec.jailed')) ?> <span class="text-muted"><?= e(t('sec.jailed_hint')) ?></span></span></label>
        <label class="check"><input type="radio" name="mode" value="off" <?= $sshMode === 'off' ? 'checked' : '' ?>> <span><?= e(t('sec.ssh_disabled')) ?> <span class="text-muted"><?= e(t('sec.disabled_hint')) ?></span></span></label>
      </div>
      <?php if ($sshMode === 'off'): ?>
      <div class="field">
        <label class="field-label" for="ssh_password"><?= e(t('sec.ssh_password')) ?> <span class="text-muted">*</span></label>
        <input class="input" type="password" id="ssh_password" name="password" autocomplete="new-password">
        <p class="field-help"><?= e(t('sec.required_enable', ['count' => (int) config('auth.min_password_length', 10)])) ?></p>
      </div>
      <div class="field">
        <label class="field-label" for="ssh_password_confirmation"><?= e(t('sec.confirm_ssh_password')) ?> <span class="text-muted">*</span></label>
        <input class="input" type="password" id="ssh_password_confirmation" name="password_confirmation" autocomplete="new-password">
      </div>
      <?php endif; ?>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e(t('sec.update_ssh')) ?></button>
      </div>
    </form>
  </div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>#</th><th><?= e(t('common.type')) ?></th><th><?= e(t('sec.comment')) ?></th><th><?= e(t('sec.fingerprint')) ?></th><th class="actions"><?= e(t('website.actions')) ?></th></tr></thead>
    <tbody>
      <?php if (empty($keys)): ?>
        <?= empty_state(5, t('sec.no_keys')) ?>
      <?php else: ?>
        <?php foreach ($keys as $k): ?>
          <tr>
            <td><?= e((string) ($k['index'] + 1)) ?></td>
            <td><code><?= e($k['type']) ?></code></td>
            <td><?= e($k['comment'] !== '' ? $k['comment'] : '—') ?></td>
            <td><code><?= e($k['fingerprint']) ?></code></td>
            <td class="actions">
              <form method="post" action="<?= e(url('panel/security/ssh/keys/' . $k['index'] . '/delete')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('sec.remove_key_confirm')) ?>"><?= e(t('sec.remove')) ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table></div>
  <form method="post" action="<?= e(url('panel/security/ssh/keys')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <h3 class="panel-title"><?= e(t('sec.add_public_key')) ?></h3>
    <div class="field">
      <label class="field-label" for="key"><?= e(t('sec.public_key')) ?></label>
      <textarea class="input" id="key" name="key" rows="3" required placeholder="<?= e(t('sec.public_key_ph')) ?>" style="font-family:monospace"></textarea>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('sec.add_key')) ?></button>
    </div>
  </form>
</div>

<div class="panel" style="margin-top:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('sec.ssh_password')) ?></h2></div>
  <form method="post" action="<?= e(url('panel/security/ssh/password')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <p class="text-muted"><?= e(t('sec.same_cred')) ?></p>
    <div class="field">
      <label class="field-label" for="ssh_current_password"><?= e(t('account.current_panel_password')) ?></label>
      <input class="input" type="password" id="ssh_current_password" name="current_password" required autocomplete="current-password">
      <p class="field-help"><?= e(t('account.current_panel_hint')) ?></p>
    </div>
    <div class="field">
      <label class="field-label" for="ssh_new_password"><?= e(t('account.new_system_password')) ?></label>
      <input class="input" type="password" id="ssh_new_password" name="password" required minlength="<?= e(config('auth.min_password_length', 10)) ?>" autocomplete="new-password">
      <p class="field-help"><?= e(t('account.min_chars', ['count' => (int) config('auth.min_password_length', 10)])) ?></p>
    </div>
    <div class="field">
      <label class="field-label" for="ssh_new_password_confirmation"><?= e(t('account.confirm_system_password')) ?></label>
      <input class="input" type="password" id="ssh_new_password_confirmation" name="password_confirmation" required autocomplete="new-password">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary" data-confirm="<?= e(t('account.confirm_change_system')) ?>"><?= e(t('account.change_system_password_btn')) ?></button>
    </div>
  </form>
</div>
