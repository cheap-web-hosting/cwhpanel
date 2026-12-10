<?php
$apps = $apps ?? [];
$runtime = $runtime ?? 'node';
$base = $base ?? '/panel/nodejs';
$title = $runtime === 'python' ? t('apps.my_python') : t('apps.my_node');
?>
<?php $disabledRuntime = $disabledRuntime ?? false; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e($title) ?></h2><?php if (!$disabledRuntime): ?><a href="<?= e(url(ltrim($base, '/') . '/create')) ?>" class="btn btn-primary"><?= e(t('apps.add')) ?></a><?php endif; ?></div>
<?php if ($disabledRuntime): ?>
  <div class="panel" style="margin:12px 16px;padding:14px 16px;border-left:3px solid #b45309"><?= e(t('apps.disabled', ['label' => $label])) ?></div>
<?php endif; ?>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('apps.entry')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
<tbody><?php if (empty($apps)): ?><?= empty_state(4, t('apps.none', ['label' => $runtime === 'python' ? 'Python' : 'Node.js'])) ?>
<?php else: foreach ($apps as $app): ?><tr><td><strong><?= e($app['name']) ?></strong></td><td><?= e($app['entry_point']) ?></td>
<td><?= $app['status']==='running'?'<span class="status status-active">' . e(t('apps.running')) . '</span>':'<span class="status status-disabled">'.e($app['status']).'</span>' ?></td>
<td class="actions"><a href="<?= e(url(ltrim($base, '/') . '/' . $app['id'])) ?>" class="btn btn-sm"><?= e(t('common.manage')) ?></a></td></tr>
<?php endforeach; endif; ?></tbody></table></div></div>
