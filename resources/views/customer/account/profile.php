<?php $user = $user ?? null; $role = $role ?? '—'; $hosting = $hosting ?? null; $sshMode = $sshMode ?? null; $sessions = $sessions ?? []; $minLen = (int) config('auth.min_password_length', 10); ?>

<div class="cards-grid">
  <div class="card">
    <div class="card-label"><?= e(t('account.name')) ?></div>
    <div class="card-value"><?= e($user->name ?? '—') ?></div>
  </div>
  <div class="card">
    <div class="card-label"><?= e(t('account.email')) ?></div>
    <div class="card-value"><?= e($user->email ?? '—') ?></div>
  </div>
  <div class="card">
    <div class="card-label"><?= e(t('account.role')) ?></div>
    <div class="card-value"><?= e($role) ?></div>
  </div>
  <div class="card">
    <div class="card-label"><?= e(t('account.last_login')) ?></div>
    <div class="card-value"><?= e($user->lastLoginAt ?? '—') ?></div>
  </div>
</div>

<div class="two-col">
  <div class="panel">
    <div class="panel-header"><h2 class="panel-title"><?= e(t('account.profile')) ?></h2></div>
    <form method="post" action="<?= e(url('panel/account')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <div class="field">
        <label class="field-label" for="name"><?= e(t('account.display_name')) ?></label>
        <input class="input" type="text" id="name" name="name" value="<?= e(old('name', $user->name ?? '')) ?>" required>
      </div>
      <div class="field">
        <label class="field-label" for="email"><?= e(t('account.email_address')) ?></label>
        <input class="input" type="email" id="email" value="<?= e($user->email ?? '') ?>" disabled>
        <p class="field-help"><?= e(t('account.email_change_note')) ?></p>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-header"><h2 class="panel-title"><?= e(t('account.change_panel_password')) ?></h2></div>
    <p class="text-muted" style="padding:0 16px"><?= t('account.panel_password_note', ['link' => '<a href="' . e(url('panel/account')) . '#logins">' . e(t('account.logins')) . '</a>']) ?></p>
    <form method="post" action="<?= e(url('panel/account/password')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <div class="field">
        <label class="field-label" for="current_password"><?= e(t('account.current_password')) ?></label>
        <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
      </div>
      <div class="field">
        <label class="field-label" for="password"><?= e(t('account.new_password')) ?></label>
        <input class="input" type="password" id="password" name="password" required minlength="<?= e($minLen) ?>" autocomplete="new-password">
        <p class="field-help"><?= e(t('account.min_chars', ['count' => $minLen])) ?></p>
      </div>
      <div class="field">
        <label class="field-label" for="password_confirmation"><?= e(t('account.confirm_password')) ?></label>
        <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary" data-confirm="<?= e(t('account.confirm_change')) ?>"><?= e(t('account.change_password')) ?></button>
      </div>
    </form>
  </div>
</div>

<div class="panel" style="margin-top:16px" id="logins">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('account.logins')) ?></h2></div>
  <div style="padding:16px">
<div class="panel" style="margin-top:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('account.active_sessions')) ?></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('account.session')) ?></th><th><?= e(t('account.ip_address')) ?></th><th><?= e(t('account.browser')) ?></th><th><?= e(t('account.last_active')) ?></th><th style="width:110px"></th></tr></thead>
    <tbody>
      <?php if (empty($sessions)): ?><?= empty_state(5, t('account.only_session')) ?>
      <?php else: foreach ($sessions as $s): ?>
        <tr>
          <td><code><?= e($s['short']) ?></code>
            <?php if (!empty($s['current'])): ?><br><span class="status status-active"><?= e(t('account.this_device')) ?></span><?php endif; ?></td>
          <td><?= e($s['ip'] ?? '—') ?></td>
          <td class="ellipsis"><?= e($s['agent'] ?? '—') ?></td>
          <td class="nowrap"><?= e(date('M j H:i', (int) $s['last_activity'])) ?></td>
          <td class="actions">
            <?php if (empty($s['current'])): ?><form method="post" action="<?= e(url('panel/account/sessions/revoke')) ?>" class="inline-form"><?= csrf_field() ?>
              <input type="hidden" name="session_id" value="<?= e($s['token']) ?>">
              <button type="submit" class="btn btn-sm" data-confirm="<?= e(t('account.confirm_revoke')) ?>"><?= e(t('account.revoke')) ?></button>
            </form><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <?php $others = count(array_filter($sessions, fn($s) => empty($s['current']))); ?>
  <?php if ($others > 0): ?>
  <form method="post" action="<?= e(url('panel/account/sessions/revoke-others')) ?>" style="padding:0 16px 16px" data-confirm="<?= e(t('account.confirm_sign_out_others', ['count' => $others])) ?>"><?= csrf_field() ?>
    <button type="submit" class="btn"><?= e(t('account.sign_out_others')) ?></button>
  </form>
  <?php endif; ?>
</div>

<?php if ($hosting): ?>
      <p><strong><?= e(t('account.system_username')) ?></strong> <code><?= e($hosting['username']) ?></code>
        <span class="text-muted"><?= e(t('account.system_username_note')) ?></span></p>
      <p><strong><?= e(t('account.ssh_access')) ?></strong> <?= e($sshMode ?? t('account.unknown')) ?></p>
      <p class="text-muted"><?= e(t('account.passwords_live')) ?>
        <a href="<?= e(url('panel/email')) ?>"><?= e(t('common.email')) ?></a> ·
        <a href="<?= e(url('panel/ftp')) ?>"><?= e(t('common.ftp')) ?></a> ·
        <a href="<?= e(url('panel/databases')) ?>"><?= e(t('common.databases')) ?></a></p>
    <?php else: ?>
      <p class="text-muted"><?= e(t('account.no_hosting')) ?></p>
    <?php endif; ?>
  </div>
</div>

<?php if ($hosting): ?>
<div class="panel" style="margin-top:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('account.change_system_password')) ?></h2></div>
  <p class="text-muted" style="padding:0 16px"><?= t('account.system_password_note', ['link' => '<a href="' . e(url('panel/security/ssh')) . '">' . e(t('common.ssh_access')) . '</a>']) ?></p>
  <form method="post" action="<?= e(url('panel/account/system-password')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="sys_current_password"><?= e(t('account.current_panel_password')) ?></label>
      <input class="input" type="password" id="sys_current_password" name="current_password" required autocomplete="current-password">
      <p class="field-help"><?= e(t('account.current_panel_hint')) ?></p>
    </div>
    <div class="field">
      <label class="field-label" for="sys_password"><?= e(t('account.new_system_password')) ?></label>
      <input class="input" type="password" id="sys_password" name="password" required minlength="<?= e($minLen) ?>" autocomplete="new-password">
      <p class="field-help"><?= e(t('account.system_password_hint', ['count' => $minLen])) ?></p>
    </div>
    <div class="field">
      <label class="field-label" for="sys_password_confirmation"><?= e(t('account.confirm_system_password')) ?></label>
      <input class="input" type="password" id="sys_password_confirmation" name="password_confirmation" required autocomplete="new-password">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary" data-confirm="<?= e(t('account.confirm_change_system')) ?>"><?= e(t('account.change_system_password_btn')) ?></button>
    </div>
  </form>
</div>
<?php endif; ?>
