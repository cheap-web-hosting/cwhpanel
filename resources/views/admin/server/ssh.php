<?php
$currentPort = $currentPort ?? 22;
$defaultPort = $defaultPort ?? 22;
$readError = $readError ?? null;
?>
<?php if ($readError !== null): ?>
  <div class="alert alert-warning">⚠ <?= e(t('adm.ssh_port_error')) ?> <code><?= e($readError) ?></code> — showing the default. The change form still works, but verify the live port before relying on it.</div>
<?php endif; ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.ssh_server_port')) ?></h2></div>
  <div class="panel-body" style="padding:16px">
    <p class="text-muted" style="margin-top:0">
      <?= e(t('adm.ssh_port_hint')) ?>
    </p>
    <div class="stat" style="margin-bottom:16px"><span class="stat-label"><?= e(t('adm.current_ssh_port')) ?></span><span class="stat-value"><?= e($currentPort) ?></span></div>
    <form method="post" action="<?= e(url('admin/server/ssh/port')) ?>" class="form-stack" style="max-width:420px">
      <?= csrf_field() ?>
      <div class="field">
        <label class="field-label" for="port"><?= e(t('adm.new_ssh_port')) ?></label>
        <input class="input" type="number" id="port" name="port" min="1024" max="65535" required placeholder="<?= e(t('adm.port_ph')) ?>">
        <p class="field-help"><?= e(t('adm.port_hint')) ?></p>
      </div>
      <label class="check" style="margin:8px 0 16px">
        <input type="checkbox" name="keep_old" value="1" checked>
        <span><?= e(t('adm.keep_port')) ?></span>
      </label>
      <button type="submit" class="btn btn-primary" data-confirm="<?= e(t('adm.confirm_change_port')) ?>"><?= e(t('adm.change_port')) ?></button>
    </form>
  </div>
</div>
