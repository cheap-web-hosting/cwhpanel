<?php $app = $app ?? []; $venv = $venv ?? null; $base = $base ?? '/panel/nodejs'; $prefix = ltrim($base, '/'); ?>
<div class="cards-grid">
<div class="card"><div class="card-label"><?= e(t('common.name')) ?></div><div class="card-value"><?= e($app['name']) ?></div></div>
<div class="card"><div class="card-label"><?= e(t('apps.runtime')) ?></div><div class="card-value"><?= e($app['runtime']) ?> <?= e($app['runtime_version'] ?? '') ?></div></div>
<?php if ($venv !== null): ?>
<div class="card"><div class="card-label"><?= e(t('apps.environment')) ?></div><div class="card-value"><?= $venv ? '<span class="status status-active">' . e(t('apps.isolated_venv')) . '</span>' : '<span class="status status-disabled">' . e(t('apps.system_packages')) . '</span>' ?></div></div>
<?php endif; ?>
<div class="card"><div class="card-label"><?= e(t('common.status')) ?></div><div class="card-value"><?= e($app['status']) ?></div></div>
<div class="card"><div class="card-label"><?= e(t('apps.work_dir')) ?></div><div class="card-value"><code><?= e($app['work_dir']) ?></code></div></div>
</div>
<div class="panel" style="padding:16px"><div class="form-actions">
<a href="<?= e(url($prefix)) ?>" class="btn btn-ghost"><?= e(t('common.back')) ?></a>
<?php if ($app['status']!=='running'): ?><form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/start')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-primary"><?= e(t('apps.start')) ?></button></form>
<?php else: ?><form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/stop')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn"><?= e(t('apps.stop')) ?></button></form><?php endif; ?>
<form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/restart')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn"><?= e(t('apps.restart')) ?></button></form>
<?php if ($app['git_url']): ?><form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/deploy')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn"><?= e(t('apps.deploy')) ?></button></form><?php endif; ?>
<form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/update')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn" data-confirm="<?= e(t('apps.confirm_update')) ?>"><?= e(t('apps.update')) ?></button></form>
<form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/delete')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-danger" data-confirm="<?= e(t('apps.confirm_delete')) ?>"><?= e(t('common.delete')) ?></button></form>
</div></div>
<?php $appEnv = $appEnv ?? []; $parentApp = $parentApp ?? null; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('apps.env_vars')) ?></h2></div>
<form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/env')) ?>" class="form-stack" style="padding:12px 16px"><?= csrf_field() ?>
<label class="field-label" for="app-env"><?= e(t('apps.env_hint')) ?></label>
<textarea class="input" id="app-env" name="env" rows="5" style="width:100%;font-family:monospace" placeholder="NODE_ENV=production"><?= e(implode("\n", array_map(fn($k, $v) => $k . '=' . $v, array_keys($appEnv), $appEnv))) ?></textarea>
<div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('apps.save_env')) ?></button>
<span class="text-muted"><?= e(t('apps.env_next')) ?></span></div>
</form></div>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('apps.staging')) ?></h2></div>
<div style="padding:12px 16px">
<?php if ($parentApp): ?><p><span class="text-muted"><?= e(t('apps.staging_clone_of')) ?></span> <strong><?= e($parentApp['name']) ?></strong></p>
<form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/sync')) ?>" class="inline-form" data-confirm="<?= e(t('apps.sync_confirm', ['name' => $parentApp['name']])) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-primary"><?= e(t('apps.sync_files', ['name' => $parentApp['name']])) ?></button></form>
<p class="text-muted"><?= e(t('apps.promotes', ['name' => $parentApp['name']])) ?></p>
<?php endif; ?>
<form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/clone')) ?>" class="inline-form" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><?= csrf_field() ?>
<label class="field-label" for="clone-name"><?= e(t('apps.clone_as')) ?></label>
<input class="input" type="text" id="clone-name" name="name" value="<?= e($app['name']) ?>-staging" required maxlength="64" style="max-width:220px">
<button type="submit" class="btn"><?= e(t('apps.clone')) ?></button></form>
<p class="text-muted"><?= e(t('apps.clone_hint')) ?></p>
</div></div>

<?php $webhookUrl = $webhook_url ?? ''; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('apps.webhook')) ?></h2></div>
<div style="padding:12px 16px">
<?php if (empty($app['git_url'])): ?>
<span class="text-muted"><?= e(t('apps.webhook_no_git')) ?></span>
<?php else: ?>
<p><span class="text-muted"><?= e(t('apps.payload_url')) ?></span><br><code><?= e($webhookUrl) ?></code></p>
<?php if (!empty($app['last_deploy_at'])): ?><p><span class="text-muted"><?= e(t('apps.last_deploy')) ?></span> <?= e($app['last_deploy_at']) ?> (<?= e($app['last_deploy_status'] ?? '—') ?>)</p><?php endif; ?>
<div class="form-actions">
<form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/webhook')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="enabled" value="<?= empty($app['webhook_enabled']) ? '1' : '0' ?>"><button type="submit" class="btn"><?= e(empty($app['webhook_enabled']) ? t('apps.enable_webhook') : t('apps.disable_webhook')) ?></button></form>
<?php if (!empty($app['webhook_secret'])): ?><form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/webhook/rotate')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn" data-confirm="<?= e(t('apps.rotate_confirm')) ?>"><?= e(t('apps.rotate_secret')) ?></button></form><?php endif; ?>
</div>
<?php if (!empty($app['webhook_secret'])): ?><p><span class="text-muted"><?= e(t('apps.secret')) ?></span><br><code><?= e($app['webhook_secret']) ?></code></p><?php endif; ?>
<p><span class="text-muted"><?= e(t('apps.webhook_status')) ?></span> <?= !empty($app['webhook_enabled']) ? '<span class="status status-active">' . e(t('common.enabled')) . '</span>' : '<span class="status status-disabled">' . e(t('common.disabled')) . '</span>' ?></p>
<?php endif; ?>
</div></div>

<?php if (($app['runtime'] ?? '') === 'python'): $packages = $packages ?? []; $packageCatalog = $packageCatalog ?? []; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('apps.py_packages')) ?></h2></div>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('apps.package')) ?></th><th><?= e(t('apps.installed_version')) ?></th><th style="width:120px"></th></tr></thead>
<tbody>
<?php if (empty($packages)): ?><?= empty_state(3, t('apps.no_packages')) ?>
<?php else: foreach ($packages as $pname => $pver): ?>
<tr><td><strong><?= e($pname) ?></strong></td><td><?= e($pver) ?></td>
<td class="actions"><?php if (isset($packageCatalog[$pname])): ?><form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/packages/remove')) ?>" class="inline-form" data-confirm="<?= e(t('appinstaller.uninstall')) ?> <?= e($pname) ?>?"><?= csrf_field() ?><input type="hidden" name="package" value="<?= e($pname) ?>"><button type="submit" class="btn btn-sm btn-danger"><?= e(t('apps.remove')) ?></button></form><?php else: ?><span class="text-muted" title="<?= e(t('apps.dep_title')) ?>"><?= e(t('apps.dep')) ?></span><?php endif; ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div>
<form method="post" action="<?= e(url($prefix.'/'.$app['id'].'/packages')) ?>" style="padding:12px 16px;display:flex;gap:8px;align-items:center;flex-wrap:wrap"><?= csrf_field() ?>
<label class="field-label" for="pkg-add"><?= e(t('apps.add_package')) ?></label>
<select class="input" id="pkg-add" name="package" style="max-width:280px"><?php foreach ($packageCatalog as $pname => $blurb): if (isset($packages[$pname])) continue; ?><option value="<?= e($pname) ?>"><?= e($pname) ?> — <?= e($blurb) ?></option><?php endforeach; ?></select>
<button type="submit" class="btn btn-primary btn-sm"><?= e(t('apps.install')) ?></button>
<span class="text-muted"><?= e(t('apps.install_hint')) ?></span>
</form></div>
<?php endif; ?>
