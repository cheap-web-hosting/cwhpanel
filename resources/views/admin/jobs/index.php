<?php $jobs = $jobs ?? []; $status = $status ?? ''; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(tx('Jobs')) ?></h2></div>
<form method="get" action="<?= e(url('admin/jobs')) ?>" class="filter-bar">
<select class="input" name="status"><option value=""><?= e(tx('All')) ?></option>
<option value="pending" <?= $status==='pending'?'selected':'' ?>><?= e(tx('Pending')) ?></option>
<option value="running" <?= $status==='running'?'selected':'' ?>><?= e(tx('Running')) ?></option>
<option value="failed" <?= $status==='failed'?'selected':'' ?>><?= e(tx('Failed')) ?></option>
<option value="completed" <?= $status==='completed'?'selected':'' ?>><?= e(tx('Completed')) ?></option>
<option value="cancelled" <?= $status==='cancelled'?'selected':'' ?>><?= e(tx('Cancelled')) ?></option>
</select><button type="submit" class="btn"><?= e(tx('Filter')) ?></button></form>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(tx('Type')) ?></th><th><?= e(tx('Status')) ?></th><th style="min-width:220px"><?= e(tx('Detail')) ?></th><th><?= e(tx('Attempts')) ?></th><th><?= e(tx('Created')) ?></th><th><?= e(tx('Finished')) ?></th><th></th></tr></thead>
<tbody><?php if (empty($jobs)): ?><?= empty_state(7, 'No jobs.') ?>
<?php else: foreach ($jobs as $j): ?><tr><td><code><?= e($j['type']) ?></code></td>
<td><?= match($j['status']){'completed'=>'<span class="status status-active">'.e(tx('Completed')).'</span>','failed'=>'<span class="badge badge-warning">'.e(tx('Failed')).'</span>','running'=>'<span class="status status-active">'.e(tx('Running')).'</span>','cancelled'=>'<span class="status status-disabled">'.e(tx('Cancelled')).'</span>',default=>'<span class="status status-disabled">'.e($j['status']).'</span>'} ?></td>
<td class="text-muted"><?= e($j['result'] ?? '') ?></td>
<td><?= e($j['attempts']) ?></td><td class="nowrap"><?= e($j['created_at']) ?></td><td class="nowrap"><?= e($j['finished_at']??'—') ?></td>
<td class="actions"><?php if ($j['status']==='failed'): ?><form method="post" action="<?= e(url('admin/jobs/'.$j['id'].'/retry')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm"><?= e(tx('Retry')) ?></button></form><?php endif; ?>
<?php if (in_array($j['status'],['pending','running'],true)): ?><form method="post" action="<?= e(url('admin/jobs/'.$j['id'].'/cancel')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-danger"><?= e(tx('Cancel')) ?></button></form><?php endif; ?></td></tr>
<?php endforeach; endif; ?></tbody></table></div></div>