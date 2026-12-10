<?php $events = $events ?? []; $myIps = $myIps ?? []; $sslLink = $sslLink ?? '/panel/ssl'; ?>
<div class="cards-grid">
<?php if (feature_enabled('ssl')): ?><div class="card"><div class="card-label">SSL</div><div class="card-value"><a href="<?= e($sslLink) ?>"><?= e(t('security.manage_certificates')) ?></a></div></div><?php endif; ?>
</div>
<h2 class="section-title"><?= e(t('security.ip_control')) ?></h2>
<div class="panel" style="padding:16px">
<form method="post" action="<?= e(url('panel/security/ip-block')) ?>" class="filter-bar" style="border-bottom:0;padding:0"><?= csrf_field() ?>
<input class="input" type="text" name="ip" placeholder="<?= e(t('security.block_placeholder')) ?>" required>
<button type="submit" class="btn btn-danger"><?= e(t('security.block_ip')) ?></button>
</form>
<?php if ($myIps): ?><div class="table-wrap" style="margin-top:12px"><table class="table"><thead><tr><th><?= e(t('common.ip')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($myIps as $ip): ?><tr><td><code><?= e($ip['ip_address']) ?></code></td><td><span class="badge badge-warning"><?= e($ip['action']) ?></span></td>
<td class="actions"><form method="post" action="<?= e(url('panel/security/ip-block/'.$ip['id'].'/remove')) ?>" class="inline-form" data-confirm="<?= e(t('security.unblock_confirm')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-sm"><?= e(t('security.unblock')) ?></button></form></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<h2 class="section-title"><?= e(t('security.events')) ?></h2>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('common.action')) ?></th><th><?= e(t('common.resource')) ?></th><th><?= e(t('common.ip')) ?></th><th><?= e(t('common.time')) ?></th></tr></thead>
<tbody><?php if (empty($events)): ?><?= empty_state(4, t('security.no_events')) ?>
<?php else: foreach ($events as $e): ?><tr><td><?= e($e['action']) ?></td><td><?= e($e['resource_type']??'') ?></td><td><?= e($e['ip_address']??'') ?></td><td class="nowrap"><?= e($e['created_at']) ?></td></tr>
<?php endforeach; endif; ?></tbody></table></div>