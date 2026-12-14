<?php
$mode = $mode ?? 'off';
$status = $status ?? [];
$rootForward = $rootForward ?? null;
$agentError = $agentError ?? null;
?>
<?php if ($agentError !== null): ?>
  <div class="flash flash-error" role="alert"><?= e($agentError) ?></div>
<?php endif; ?>

<?php $panelEdition = strtolower(trim((string) env('APP_EDITION', 'free'))); ?>
<p class="text-muted" style="margin:0 0 12px"><?= e(tx('Edition')) ?>: <strong><?= e($panelEdition === 'free' ? tx('Free') : tx('Pro')) ?></strong></p>

<?php $panelManagerBlocked = $panelManagerBlocked ?? false; ?>
<?php if ($panelManagerBlocked): ?>
  <div class="alert alert-warning" role="alert">
    <strong><?= e(t('adm.pm_blocked_title')) ?></strong> <?= e(t('adm.pm_blocked_text')) ?>
    <?php if (in_array($panelManagerLicenseStatus ?? '', ['invalid', 'expired', 'revoked'], true)): ?>
      <?= e(t('adm.pm_reason')) ?> <strong><?= e(t('adm.license')) ?> <?= e($panelManagerLicenseStatus) ?></strong>
      (<?= e($panelManagerLicenseReason) ?>). <?= e(t('adm.pm_license_hint')) ?>
    <?php endif; ?>
    <?php if (($s = $panelManagerStatus ?? null) !== null && !empty($s['at'])): ?>
      <?= e(t('adm.pm_last_sync', ['at' => (string) $s['at']])) ?>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if (($reboot = $reboot ?? null) !== null): ?>
  <div class="panel">
    <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.reboot_status')) ?></h2></div>
    <div style="padding:16px">
      <?php if (!empty($reboot['required'])): ?>
        <p style="margin:0">
          <span class="alert alert-warning" role="alert">
            <?= e(t('adm.reboot_required', ['running' => (string) $reboot['running_kernel'], 'newest' => (string) $reboot['newest_installed_kernel']])) ?>
            <?php if (!empty($reboot['detail'])): ?>
              <?= e(t('adm.reboot_detail')) ?> <?= e((string) $reboot['detail']) ?>
            <?php endif; ?>
          </span>
        </p>
        <form method="post" action="<?= e(url('admin/server/updates/reboot')) ?>" style="margin-top:12px">
          <?= csrf_field() ?>
          <label class="check" style="margin:0 0 10px">
            <input type="checkbox" name="confirm_reboot" value="1" required>
            <span><?= e(t('adm.reboot_ack')) ?></span>
          </label><br>
          <button type="submit" class="btn btn-sm btn-primary"><?= e(t('adm.reboot_now')) ?></button>
        </form>
      <?php else: ?>
        <p style="margin:0;color:#666"><?= e(t('adm.no_reboot')) ?></p>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.auto_updates')) ?></h2></div>
  <div style="padding:16px">
    <p style="margin-top:0;color:#666">
      <?= e(t('adm.auto_updates_hint')) ?>
    </p>
    <form method="post" action="<?= e(url('admin/server/updates/mode')) ?>" class="inline-form" style="margin-bottom:8px">
      <?= csrf_field() ?>
      <label for="mode" style="margin-right:8px;font-weight:600"><?= e(t('adm.mode')) ?></label>
      <select name="mode" id="mode">
        <option value="off" <?= $mode === 'off' ? 'selected' : '' ?>><?= e(t('adm.mode_off')) ?></option>
        <option value="security" <?= $mode === 'security' ? 'selected' : '' ?>><?= e(t('adm.mode_security')) ?></option>
        <option value="all" <?= $mode === 'all' ? 'selected' : '' ?>><?= e(t('adm.mode_all')) ?></option>
      </select>
      <button type="submit" class="btn btn-sm btn-primary"><?= e(t('common.save')) ?></button>
    </form>
    <p style="margin:0;color:#666">
      <?= e(t('adm.current_mode')) ?>
      <strong><?= e($mode === 'security' ? t('adm.mode_security_short') : ($mode === 'all' ? t('adm.mode_all_short') : t('adm.mode_off'))) ?></strong>
    </p>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.panel_version')) ?></h2></div>
  <div style="padding:16px">
    <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center">
      <div>
        <div style="font-size:12px;color:#6b7280"><?= e(t('adm.installed_lc')) ?></div>
        <div style="font-size:20px;font-weight:600"><?= e($panelVersion ?? 'unknown') ?></div>
      </div>
      <div>
        <div style="font-size:12px;color:#6b7280"><?= e(t('adm.latest_release')) ?></div>
        <div style="font-size:20px;font-weight:600">
          <?php if (($panelUpdate['latest'] ?? null) !== null): ?>
            <?= e('v' . $panelUpdate['latest']) ?>
            <?php if (!empty($panelUpdate['up_to_date'])): ?>
              <span class="status status-active"><?= e(t('adm.up_to_date')) ?></span>
            <?php else: ?>
              <span class="status status-active" style="background:#f59e0b"><?= e(t('adm.update_available')) ?></span>
            <?php endif; ?>
          <?php elseif (!empty($panelUpdate['checked_at'])): ?>
            <span style="color:#9ca3af;font-size:14px"><?= e(t('adm.no_releases')) ?></span>
          <?php else: ?>
            <span style="color:#9ca3af"><?= e(t('adm.unchecked')) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <div style="color:#6b7280;font-size:13px">
        <?php if (($panelUpdate['checked_at'] ?? null) !== null): ?>
          <?= e(t('adm.last_checked', ['date' => date('Y-m-d H:i', (int) $panelUpdate['checked_at'])])) ?>
        <?php endif; ?>
        <?php if (!empty($panelUpdate['remote'])): ?>
          · <?= e(t('adm.upstream')) ?> <code><?= e($panelUpdate['remote']) ?></code>
        <?php endif; ?>
      </div>
      <form method="post" action="<?= e(url('admin/server/updates/panel-check')) ?>" style="display:inline;margin:0">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm btn-primary"><?= e(t('adm.check_now')) ?></button>
      </form>
      <?php if (!empty($panelUpdate['latest']) && empty($panelUpdate['up_to_date'])): ?>
        <form method="post" action="<?= e(url('admin/server/updates/panel-apply')) ?>" style="display:inline;margin:0">
          <?= csrf_field() ?>
          <input type="hidden" name="version" value="<?= e($panelUpdate['latest']) ?>">
          <button type="submit" class="btn btn-sm" style="color:#7a2e0e;border-color:#d97706" data-confirm="<?= e(t('adm.apply_update_confirm', ['version' => $panelUpdate['latest']])) ?>"><?= e(t('adm.apply_update')) ?></button>
        </form>
      <?php endif; ?>
    </div>
    <div style="margin-top:12px;border-top:1px solid #e5e7eb;padding-top:12px;display:flex;flex-wrap:wrap;gap:12px;align-items:center">
      <form method="post" action="<?= e(url('admin/server/updates/panel-settings')) ?>" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0">
        <?= csrf_field() ?>
        <label for="panel_update_mode" style="font-weight:600;font-size:13px"><?= e(t('adm.auto_update')) ?></label>
        <select name="mode" id="panel_update_mode" class="input" style="width:auto">
          <option value="off" <?= $panelUpdateMode === 'off' ? 'selected' : '' ?>><?= e(t('adm.mode_off')) ?></option>
          <option value="notify" <?= $panelUpdateMode === 'notify' ? 'selected' : '' ?>><?= e(t('adm.auto_notify')) ?></option>
          <option value="auto" <?= $panelUpdateMode === 'auto' ? 'selected' : '' ?>><?= e(t('adm.auto_apply')) ?></option>
        </select>
        <button type="submit" class="btn btn-sm"><?= e(t('common.save')) ?></button>
      </form>
      <span style="font-size:12px;color:#6b7280">
        <?php if ($panelUpdateMode === 'auto'): ?>
          <?= e(t('adm.auto_auto_hint')) ?>
        <?php elseif ($panelUpdateMode === 'off'): ?>
          <?= e(t('adm.auto_off_hint')) ?>
        <?php else: ?>
          <?= e(t('adm.auto_notify_hint')) ?>
        <?php endif; ?>
      </span>
    </div>
    <p style="margin:10px 0 0;color:#6b7280;font-size:13px">
      <?= e(t('adm.panel_code_hint')) ?>
    </p>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.pending_updates')) ?></h2></div>
  <div style="padding:16px">
    <?php if (empty($status['checked_at'])): ?>
      <p style="margin-top:0;color:#666"><?= e(t('adm.no_check_yet')) ?></p>
    <?php else: ?>
      <p style="margin-top:0">
        <span class="status <?= ((int) ($status['total'] ?? 0)) > 0 ? 'status-active' : 'status-disabled' ?>">
          <?= e(t('adm.packages_pending', ['count' => (int) ($status['total'] ?? 0)])) ?>
        </span>
        pending
        <?php if ((int) ($status['security'] ?? 0) > 0): ?>
          - <strong><?= e(t('adm.security_count', ['count' => (int) $status['security']])) ?></strong>
        <?php endif; ?>
      </p>
      <p style="color:#666;margin:0 0 8px"><?= e(t('adm.last_checked_at', ['date' => (string) $status['checked_at']])) ?></p>
      <?php if (!empty($status['packages'])): ?>
        <details style="margin-bottom:8px">
          <summary style="cursor:pointer"><?= e(t('adm.show_packages')) ?></summary>
          <p style="font-family:monospace;color:#333;margin:8px 0 0">
            <?= e(implode(', ', array_map('strval', (array) $status['packages']))) ?><?= count((array) $status['packages']) >= 25 ? ', …' : '' ?>
          </p>
        </details>
      <?php endif; ?>
    <?php endif; ?>
    <form method="post" action="<?= e(url('admin/server/updates/check')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-sm"><?= e(t('adm.check_for_updates')) ?></button>
    </form>
    <form method="post" action="<?= e(url('admin/server/updates/apply')) ?>" class="inline-form" style="margin-top:8px" data-confirm="<?= e(t('adm.install_now_confirm', ['scope' => $mode === 'all' ? t('adm.install_all') : t('adm.install_security')])) ?>">
      <?= csrf_field() ?>
      <label for="apply-mode" style="margin-right:8px;font-weight:600"><?= e(t('adm.install_now')) ?></label>
      <select name="mode" id="apply-mode">
        <option value="security" <?= $mode === 'security' ? 'selected' : '' ?>><?= e(t('adm.install_security')) ?></option>
        <option value="all" <?= $mode === 'all' ? 'selected' : '' ?>><?= e(t('adm.install_all')) ?></option>
      </select>
      <button type="submit" class="btn btn-sm btn-primary"><?= e(t('adm.install_updates')) ?></button>
    </form>
    <p style="color:#666;margin:8px 0 0"><?= e(t('adm.install_async')) ?></p>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.recent_runs')) ?></h2></div>
  <div style="padding:16px">
    <?php $runs = $runs ?? []; ?>
    <?php if ($runs === []): ?>
      <p style="margin:0;color:#666"><?= e(t('adm.no_runs')) ?></p>
    <?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th><?= e(t('common.type')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('adm.queued')) ?></th><th><?= e(t('adm.result')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($runs as $run): ?>
            <tr>
              <td class="nowrap"><?= (int) $run['id'] ?></td>
              <td><code><?= e($run['type']) ?></code></td>
              <td>
                <span class="status status-<?= $run['status'] === 'completed' ? 'active' : ($run['status'] === 'failed' ? 'error' : 'disabled') ?>">
                  <?= e($run['status']) ?>
                </span>
              </td>
              <td class="nowrap"><?= e($run['created_at']) ?></td>
              <td style="max-width:480px"><small style="white-space:pre-wrap;word-break:break-word;color:#666"><?= e(mb_strimwidth($run['result'], 0, 400, '…')) ?></small></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.root_forward')) ?></h2></div>
  <div style="padding:16px">
    <p style="margin-top:0;color:#666">
      <?= e(t('adm.root_forward_hint')) ?>
    </p>
    <form method="post" action="<?= e(url('admin/server/updates/root-forward')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <input type="email" name="email" value="<?= e((string) ($rootForward ?? '')) ?>"
             placeholder="<?= e($hostname !== '' ? 'admin@' . $hostname : 'you@example.com') ?>" style="min-width:280px">
      <button type="submit" class="btn btn-sm btn-primary"><?= e(t('common.save')) ?></button>
    </form>
    <p style="margin:8px 0 0;color:#666">
      <?= e(t('adm.current')) ?>
      <strong><?= $rootForward !== null ? e((string) $rootForward) : e(t('adm.local_root')) ?></strong>
    </p>
  </div>
</div>