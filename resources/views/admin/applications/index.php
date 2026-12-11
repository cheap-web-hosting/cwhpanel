<?php $apps = $apps ?? []; $search = $search ?? ''; $runtime = $runtime ?? 'node'; $base = $base ?? '/admin/nodejs'; $prefix = ltrim($base, '/'); $label = $runtime === 'python' ? 'Python' : 'Node.js'; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('adm.apps_label_index', ['label' => $label])) ?></h2><a href="<?= e(url($prefix . '/create')) ?>" class="btn btn-primary"><?= e(t('adm.add_app_label_btn', ['label' => $label])) ?></a></div>
<form method="get" action="<?= e(url($prefix)) ?>" class="filter-bar"><input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Search…"><button type="submit" class="btn"><?= e(tx('Search')) ?></button></form>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(tx('Name')) ?></th><th><?= e(tx('Account')) ?></th><th><?= e(tx('Status')) ?></th><th></th></tr></thead>
<tbody><?php if (empty($apps)): ?><?= empty_state(4, 'No ' . e($label) . ' applications yet.') ?>
<?php else: foreach ($apps as $app): ?><tr><td><strong><?= e($app['name']) ?></strong></td><td><?= e($app['username']??'—') ?></td>
<td><?= $app['status']==='running'?'<span class="status status-active">' . e(t('apps.running')) . '</span>':'<span class="status status-disabled">'.e($app['status']).'</span>' ?></td>
<td class="actions"><a href="<?= e(url($prefix . '/' . $app['id'])) ?>" class="btn btn-sm"><?= e(tx('Manage')) ?></a></td></tr>
<?php endforeach; endif; ?></tbody></table></div></div>
