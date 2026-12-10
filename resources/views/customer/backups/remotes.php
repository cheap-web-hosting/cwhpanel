<?php $remotes = $remotes ?? []; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('backup.remote_storage')) ?></h2></div>
  <p class="text-muted" style="padding:12px 16px 0"><?= e(t('backup.remote_hint')) ?></p>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('backup.endpoint')) ?></th><th><?= e(t('backup.bucket')) ?></th><th><?= e(t('backup.prefix')) ?></th><th><?= e(t('common.status')) ?></th><th style="width:170px"></th></tr></thead>
    <tbody>
      <?php if (empty($remotes)): ?><?= empty_state(6, t('backup.no_remotes')) ?>
      <?php else: foreach ($remotes as $r): ?>
        <tr>
          <td><strong><?= e($r['name']) ?></strong></td>
          <td class="ellipsis"><?= e($r['endpoint']) ?></td>
          <td><?= e($r['bucket']) ?></td>
          <td><?= e($r['path_prefix'] !== '' ? $r['path_prefix'] . '/' : '—') ?></td>
          <td><?= ($r['status'] ?? '') === 'ok' ? '<span class="status status-active">' . e(t('backup.tested')) . '</span>' : ((($r['status'] ?? '') === 'failed' ? '<span class="status status-failed">' . e(t('backup.failed')) . '</span>' : '<span class="status status-disabled">' . e(t('backup.untested')) . '</span>')) ?></td>
          <td class="actions">
            <form method="post" action="<?= e(url('panel/backups/remotes/' . $r['id'] . '/test')) ?>" class="inline-form"><?= csrf_field() ?>
              <button type="submit" class="btn btn-sm"><?= e(t('backup.test')) ?></button>
            </form>
            <form method="post" action="<?= e(url('panel/backups/remotes/' . $r['id'] . '/delete')) ?>" class="inline-form" data-confirm="<?= e(t('backup.remove_remote_confirm', ['name' => $r['name']])) ?>"><?= csrf_field() ?>
              <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>

<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('backup.add_remote')) ?></h2></div>
  <form method="post" action="<?= e(url('panel/backups/remotes')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
    <div class="field"><label class="field-label" for="rem-name"><?= e(t('common.name')) ?> <span class="text-muted">*</span></label>
      <input class="input" id="rem-name" type="text" name="name" placeholder="<?= e(t('backup.name_ph')) ?>" required maxlength="64"></div>
    <div class="field"><label class="field-label" for="rem-endpoint"><?= e(t('backup.endpoint_url')) ?> <span class="text-muted">*</span></label>
      <input class="input" id="rem-endpoint" type="text" name="endpoint" placeholder="<?= e(t('backup.endpoint_ph')) ?>" required maxlength="255" spellcheck="false">
      <p class="field-help"><?= e(t('backup.endpoint_hint')) ?></p></div>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <div class="field"><label class="field-label" for="rem-bucket"><?= e(t('backup.bucket')) ?> <span class="text-muted">*</span></label>
        <input class="input" id="rem-bucket" type="text" name="bucket" required maxlength="128" spellcheck="false"></div>
      <div class="field"><label class="field-label" for="rem-region"><?= e(t('backup.region')) ?></label>
        <input class="input" id="rem-region" type="text" name="region" value="us-east-1" maxlength="32" spellcheck="false"></div>
      <div class="field"><label class="field-label" for="rem-prefix"><?= e(t('backup.path_prefix')) ?> <span class="text-muted"><?= e(t('domain.optional')) ?></span></label>
        <input class="input" id="rem-prefix" type="text" name="path_prefix" placeholder="backups" maxlength="128" spellcheck="false"></div>
    </div>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <div class="field"><label class="field-label" for="rem-key"><?= e(t('backup.access_key')) ?> <span class="text-muted">*</span></label>
        <input class="input" id="rem-key" type="text" name="access_key" required maxlength="255" spellcheck="false" autocomplete="off"></div>
      <div class="field"><label class="field-label" for="rem-secret"><?= e(t('backup.secret_key')) ?> <span class="text-muted">*</span></label>
        <input class="input" id="rem-secret" type="password" name="secret" required maxlength="500" autocomplete="new-password"></div>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('backup.add_remote')) ?></button></div>
  </form>
</div>
