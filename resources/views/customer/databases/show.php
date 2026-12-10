<?php $database = $database ?? []; $size = $size ?? 0; $users = $users ?? []; $mysqlRemote = $mysqlRemote ?? false; ?>
<div class="panel-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
<a href="<?= e(url('phpmyadmin/')) ?>" target="_blank" rel="noopener" class="btn btn-primary"><?= icon('database', 14) ?> <?= e(t('db.open_phpmyadmin')) ?></a>
</div>
<div class="cards-grid"><div class="card"><div class="card-label"><?= e(t('db.database')) ?></div><div class="card-value"><code><?= e($database['name']) ?></code></div></div>
<div class="card"><div class="card-label"><?= e(t('common.user')) ?></div><div class="card-value"><code><?= e($database['username']) ?></code></div></div>
<div class="card"><div class="card-label"><?= e(t('db.size')) ?></div><div class="card-value"><?= round($size/1048576,2) ?> MB</div></div>
<div class="card"><div class="card-label"><?= e(t('common.status')) ?></div><div class="card-value"><?= e($database['status']) ?></div></div></div>
<h2 class="section-title"><?= e(t('db.users')) ?></h2>
<div class="panel" style="padding:16px">
<form method="post" action="<?= e(url('panel/databases/'.$database['id'].'/add-user')) ?>" class="filter-bar" style="border-bottom:0;padding:0"><?= csrf_field() ?>
<input class="input" type="text" name="username" placeholder="<?= e(t('db.username_ph')) ?>" required><input class="input" type="password" autocomplete="new-password" name="password" placeholder="<?= e(t('db.password_ph')) ?>" title="<?= e(t('common.min_chars')) ?>" required minlength="10">
<button type="submit" class="btn btn-primary btn-sm"><?= e(t('db.add_user')) ?></button></form></div>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('common.username')) ?></th><th><?= e(t('db.remote_hosts')) ?></th><th></th></tr></thead>
<tbody><?php if (empty($users)): ?><?= empty_state(3, t('db.no_users')) ?>
<?php else: foreach ($users as $u): ?><tr><td><code><?= e($u['username']) ?></code></td>
<td><?php if (empty($u['hosts'])): ?><span class="text-muted"><?= e(t('db.localhost_only')) ?></span><?php else: ?><?php foreach ($u['hosts'] as $h): ?><code><?= e($h['host']) ?></code>
<form method="post" action="<?= e(url('panel/databases/'.$database['id'].'/users/'.$u['id'].'/hosts/'.$h['id'].'/delete')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('db.revoke_confirm', ['host' => $h['host']])) ?>"><?= e(t('db.revoke')) ?></button></form><br><?php endforeach; ?><?php endif; ?>
<form method="post" action="<?= e(url('panel/databases/'.$database['id'].'/users/'.$u['id'].'/hosts')) ?>" class="inline-form"><?= csrf_field() ?><input class="input" type="text" name="host" placeholder="<?= e(t('db.host_ph')) ?>" required style="max-width:140px" <?= $mysqlRemote ? '' : 'disabled' ?>><input class="input" type="password" autocomplete="new-password" name="password" placeholder="<?= e(t('db.user_password_ph')) ?>" required style="max-width:140px" <?= $mysqlRemote ? '' : 'disabled' ?>><button type="submit" class="btn btn-sm" <?= $mysqlRemote ? '' : 'disabled' ?>><?= e(t('db.allow')) ?></button></form>
<?php if (!$mysqlRemote): ?><p class="field-help"><?= e(t('db.remote_disabled')) ?></p>
<?php else: ?><p class="field-help"><?= e(t('db.ipv4_hint')) ?></p><?php endif; ?></td>
<td class="actions"><form method="post" action="<?= e(url('panel/databases/'.$database['id'].'/delete-user/'.$u['id'])) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('db.remove_user_confirm')) ?>"><?= e(t('db.remove_user')) ?></button></form></td>
</tr><?php endforeach; endif; ?></tbody></table></div>
<div class="panel" style="padding:16px"><div class="form-actions">
<form method="post" action="<?= e(url('panel/databases/'.$database['id'].'/rotate-password')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn" data-confirm="<?= e(t('db.rotate_confirm')) ?>"><?= e(t('db.rotate')) ?></button></form>
<form method="post" action="<?= e(url('panel/databases/'.$database['id'].'/delete')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-danger" data-confirm="<?= e(t('db.delete_confirm')) ?>"><?= e(t('db.delete')) ?></button></form>
</div></div>