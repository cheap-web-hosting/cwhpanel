<?php
$schedules = $schedules ?? [];
$remotes = $remotes ?? [];
$frequencies = $frequencies ?? ['daily' => 86400, 'weekly' => 604800];
$types = $types ?? ['full', 'files', 'databases'];
$fmtTs = function ($ts) { return empty($ts) ? '—' : date('M j, Y H:i', (int) $ts); };
?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('backup.schedules')) ?></h2></div>
  <p class="text-muted" style="padding:12px 16px 0"><?= e(t('backup.schedules_hint')) ?></p>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('backup.frequency')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('backup.keep_local')) ?></th><th><?= e(t('backup.remote')) ?></th><th><?= e(t('backup.keep_remote')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('backup.next_run')) ?></th><th style="width:200px"></th></tr></thead>
    <tbody>
      <?php if (empty($schedules)): ?><?= empty_state(9, t('backup.no_schedules')) ?>
      <?php else: foreach ($schedules as $s): ?>
        <tr<?= empty($s['enabled']) ? ' class="row-muted"' : '' ?>>
          <td><strong><?= e($s['name']) ?></strong></td>
          <td><?= e(t('backup.freq_' . $s['frequency'])) ?></td>
          <td><?= e(t('backup.t_' . $s['type'])) ?></td>
          <td><?= (int) $s['keep_local'] ?></td>
          <td><?= e($s['remote_name'] ?? '—') ?></td>
          <td><?= $s['remote_id'] ? (int) $s['keep_remote'] : '—' ?></td>
          <td>
            <?php if (empty($s['enabled'])): ?><span class="status status-disabled"><?= e(t('backup.paused')) ?></span>
            <?php elseif (($s['last_status'] ?? '') === 'failed'): ?><span class="status status-failed" title="<?= e($s['last_error'] ?? '') ?>"><?= e(t('backup.failed')) ?></span>
            <?php else: ?><span class="status status-active"><?= e(($s['last_status'] ?? '') !== '' ? $s['last_status'] : t('backup.scheduled')) ?></span><?php endif; ?>
          </td>
          <td class="nowrap"><?= e($fmtTs($s['next_run_at'] ?? null)) ?></td>
          <td class="actions">
            <form method="post" action="<?= e(url('panel/backups/schedules/' . $s['id'] . '/run')) ?>" class="inline-form"><?= csrf_field() ?>
              <button type="submit" class="btn btn-sm btn-primary"><?= e(t('backup.run_now')) ?></button>
            </form>
            <form method="post" action="<?= e(url('panel/backups/schedules/' . $s['id'] . '/toggle')) ?>" class="inline-form"><?= csrf_field() ?>
              <button type="submit" class="btn btn-sm"><?= e(empty($s['enabled']) ? t('common.enable') : t('backup.pause')) ?></button>
            </form>
            <form method="post" action="<?= e(url('panel/backups/schedules/' . $s['id'] . '/delete')) ?>" class="inline-form" data-confirm="<?= e(t('backup.delete_schedule_confirm', ['name' => $s['name']])) ?>"><?= csrf_field() ?>
              <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>

<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('backup.new_schedule')) ?></h2></div>
  <form method="post" action="<?= e(url('panel/backups/schedules')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
    <div class="field"><label class="field-label" for="sched-name"><?= e(t('common.name')) ?> <span class="text-muted">*</span></label>
      <input class="input" id="sched-name" type="text" name="name" value="<?= e(t('backup.name_default')) ?>" required maxlength="64"></div>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <div class="field"><label class="field-label" for="sched-freq"><?= e(t('backup.frequency')) ?></label>
        <select class="input" id="sched-freq" name="frequency"><?php foreach ($frequencies as $f => $secs): ?><option value="<?= e($f) ?>"><?= e(t('backup.freq_' . $f)) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label class="field-label" for="sched-type"><?= e(t('backup.contents')) ?></label>
        <select class="input" id="sched-type" name="type"><?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e(t('backup.t_' . $t)) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label class="field-label" for="sched-keep-local"><?= e(t('backup.keep_local_count')) ?></label>
        <input class="input" id="sched-keep-local" type="number" name="keep_local" value="7" min="1" max="90"></div>
    </div>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <div class="field"><label class="field-label" for="sched-remote"><?= e(t('backup.remote_storage')) ?></label>
        <select class="input" id="sched-remote" name="remote_id">
          <option value="0"><?= e(t('backup.local_only')) ?></option>
          <?php foreach ($remotes as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e($r['name']) ?> (<?= e($r['bucket']) ?>)</option><?php endforeach; ?>
        </select>
        <?php if (empty($remotes)): ?><p class="field-help"><?= e(t('backup.add_one_under')) ?> <a href="<?= e(url('panel/backups/remotes')) ?>"><?= e(t('backup.remote_storage_link')) ?></a> <?= e(t('backup.first')) ?></p><?php endif; ?></div>
      <div class="field"><label class="field-label" for="sched-keep-remote"><?= e(t('backup.keep_remote_count')) ?></label>
        <input class="input" id="sched-keep-remote" type="number" name="keep_remote" value="14" min="0" max="365"></div>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('backup.create_schedule')) ?></button></div>
  </form>
</div>
