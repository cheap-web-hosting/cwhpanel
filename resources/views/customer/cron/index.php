<?php $jobs = $jobs ?? []; ?>
<?php $dur = function ($ms) { if ($ms === null || $ms === '') return '—'; $ms = (int) $ms; return $ms < 1000 ? $ms . ' ms' : number_format($ms / 1000, 2) . ' s'; }; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('cron.my_jobs')) ?></h2><a href="<?= e(url('panel/cron/create')) ?>" class="btn btn-primary"><?= e(t('cron.add')) ?></a></div>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('common.schedule')) ?></th><th><?= e(t('common.command')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('cron.last_run')) ?></th><th><?= e(t('cron.exit')) ?></th><th><?= e(t('cron.duration')) ?></th><th><?= e(t('common.output')) ?></th><th></th></tr></thead>
<tbody><?php if (empty($jobs)): ?><?= empty_state(8, t('cron.no_jobs')) ?>
<?php else: foreach ($jobs as $j): ?><tr><td><code><?= e($j['schedule']) ?></code></td><td><code><?= e($j['command']) ?></code></td>
<td><?= $j['status']==='enabled'?'<span class="status status-active">' . e(t('common.enabled')) . '</span>':'<span class="status status-disabled">' . e(t('common.disabled')) . '</span>' ?></td>
<td class="nowrap"><?= e($j['last_run_at'] ?? '—') ?></td>
<td><?= ($j['last_exit'] ?? null) === null ? '—' : ((int) $j['last_exit'] === 0 ? '<span class="status status-active">0</span>' : '<span class="status status-error">' . (int) $j['last_exit'] . '</span>') ?></td>
<td class="nowrap"><?= e($dur($j['last_duration_ms'] ?? null)) ?></td>
<td class="ellipsis" title="<?= e($j['last_output'] ?? '') ?>"><?= e(mb_substr((string) ($j['last_output'] ?? ''), 0, 120)) ?></td>
<td class="actions"><form method="post" action="<?= e(url('panel/cron/'.$j['id'].'/run')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm"><?= e(t('cron.run_now')) ?></button></form>
<form method="post" action="<?= e(url('panel/cron/'.$j['id'].'/toggle')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm"><?= e(t('cron.toggle')) ?></button></form>
<form method="post" action="<?= e(url('panel/cron/'.$j['id'].'/delete')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('cron.delete_confirm')) ?>"><?= e(t('common.delete')) ?></button></form></td></tr>
<?php endforeach; endif; ?></tbody></table></div></div>