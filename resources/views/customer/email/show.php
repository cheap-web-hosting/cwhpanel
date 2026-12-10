<?php $domain = $domain ?? []; $mailboxes = $mailboxes ?? []; $forwarders = $forwarders ?? []; $lists = $lists ?? []; $listMembers = $listMembers ?? []; $quotaMax = $quotaMax ?? 1024; ?>
<div class="cards-grid"><div class="card"><div class="card-label"><?= e(t('common.domain')) ?></div><div class="card-value"><?= e($domain['domain']) ?></div></div>
<div class="card"><div class="card-label"><?= e(t('common.status')) ?></div><div class="card-value"><?= e($domain['status']) ?></div></div></div>
<h2 class="section-title" id="mailboxes"><?= e(t('email.add_mailbox')) ?></h2>
<div class="panel" style="padding:16px"><form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/mailbox')) ?>" class="filter-bar" style="border-bottom:0;padding:0;align-items:flex-end"><?= csrf_field() ?>
<label class="field" style="margin:0"><span class="field-label"><?= e(t('email.mailbox')) ?></span><input class="input" type="text" name="email" placeholder="name <?=e($domain['domain'])?>" required></label>
<label class="field" style="margin:0"><span class="field-label"><?= e(t('common.password')) ?></span><input class="input" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="<?= e(t('common.min_chars')) ?>" title="<?= e(t('common.min_chars')) ?>"></label>
<label class="field" style="margin:0"><span class="field-label"><?= e($quotaMax > 0 ? t('email.quota_max', ['max' => (int) $quotaMax]) : t('email.quota_plain')) ?></span><input class="input" type="number" name="quota_mb" value="100" min="1"<?= $quotaMax > 0 ? ' max="' . (int) $quotaMax . '"' : '' ?> inputmode="numeric" style="max-width:110px"></label>
<button type="submit" class="btn btn-primary btn-sm"><?= e(t('common.add')) ?></button></form></div>
<h2 class="section-title"><?= e(t('common.email_accounts')) ?></h2>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('common.email')) ?></th><th><?= e(t('common.quota')) ?></th><th></th></tr></thead>
<tbody><?php if (empty($mailboxes)): ?><?= empty_state(3, t('email.no_mailboxes')) ?>
<?php else: foreach ($mailboxes as $mb): ?><tr><td><?= e($mb['email']) ?></td><td><?= e($mb['quota_mb']) ?> MB</td>
<td class="actions"><?php if (feature_enabled('webmail')): ?><a href="<?= e(url('panel/webmail/open/'.$mb['id'])) ?>" class="btn btn-sm"><?= e(t('common.webmail')) ?></a><?php endif; ?><?php if (module_enabled('spamassassin')): ?><a href="<?= e(url('panel/email/spam/'.$mb['id'])) ?>" class="btn btn-sm"><?= e(t('email.spam_filter')) ?></a><?php endif; ?>
<form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/mailbox/'.$mb['id'].'/password')) ?>" class="inline-form"><?= csrf_field() ?><label class="sr-only" for="pw-<?= (int)$mb['id'] ?>"><?= e(t('email.new_password')) ?></label><input class="input" id="pw-<?= (int)$mb['id'] ?>" type="password" name="password" placeholder="<?= e(t('email.new_password_min')) ?>" title="<?= e(t('common.min_chars')) ?>" required minlength="8" autocomplete="new-password"><button type="submit" class="btn btn-sm"><?= e(t('email.change_password')) ?></button></form>
<form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/mailbox/'.$mb['id'].'/delete')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('email.confirm_delete_mailbox', ['email' => $mb['email']])) ?>"><?= e(t('common.delete')) ?></button></form></td></tr>
<?php endforeach; endif; ?></tbody></table></div>
<h2 class="section-title" id="forwarders"><?= e(t('email.add_forwarder')) ?></h2>
<div class="panel" style="padding:16px"><form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/forwarder')) ?>" class="filter-bar" style="border-bottom:0;padding:0;align-items:flex-end"><?= csrf_field() ?>
<label class="field" style="margin:0"><span class="field-label"><?= e(t('email.from')) ?></span><input class="input" type="text" name="source" placeholder="name <?=e($domain['domain'])?>" required></label>
<label class="field" style="margin:0"><span class="field-label"><?= e(t('email.to')) ?></span><input class="input" type="text" name="destination" placeholder="destination@example.com" required spellcheck="false"></label>
<button type="submit" class="btn btn-primary btn-sm"><?= e(t('common.add')) ?></button></form></div>
<h2 class="section-title" id="catch-all"><?= e(t('email.default_catchall')) ?></h2>
<div class="panel" style="padding:16px"><form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/catchall')) ?>" class="filter-bar" style="border-bottom:0;padding:0;align-items:flex-end"><?= csrf_field() ?>
<label class="field" style="margin:0"><span class="field-label"><?= e(t('email.catchall_short')) ?></span><input class="input" type="text" name="catchall" value="<?= e($domain['catchall'] ?? '') ?>" placeholder="catchall@example.com" spellcheck="false"></label>
<button type="submit" class="btn btn-primary btn-sm"><?= e(t('common.save')) ?></button></form></div>
<h2 class="section-title"><?= e(t('email.forwarders')) ?></h2>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('email.from')) ?></th><th><?= e(t('email.to')) ?></th><th></th></tr></thead>
<tbody><?php if (empty($forwarders)): ?><?= empty_state(3, t('email.no_forwarders_short')) ?>
<?php else: foreach ($forwarders as $f): ?><tr><td><?= e($f['source']) ?></td><td><?= e($f['destination']) ?></td>
<td class="actions"><form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/forwarder/'.$f['id'].'/delete')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button></form></td>
</tr><?php endforeach; endif; ?></tbody></table></div>

<h2 class="section-title" id="mailing-lists"><?= e(t('email.mailing_lists')) ?></h2>
<?php if (empty($lists)): ?>
<div class="panel" style="padding:16px"><p class="text-muted"><?= e(t('email.no_lists_short')) ?></p></div>
<?php else: ?>
<?php foreach ($lists as $l): ?>
<div class="panel" style="padding:16px;margin-bottom:12px">
<h3 class="panel-title"><code><?= e($l['name']) ?>@<?= e($domain['domain']) ?></code>
(<?= e($l['posting'] === 'members' ? t('email.members_lc') : t('email.anyone_lc')) ?>, <?= e(t('email.members_count', ['count' => (int) ($l['member_count'] ?? 0)])) ?>)</h3>
<div class="form-actions" style="margin-bottom:8px">
<form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/mailing-list/'.$l['id'].'/posting')) ?>" class="inline-form">
<?= csrf_field() ?>
<select class="input" name="posting" style="width:auto;display:inline-block">
<option value="members" <?= $l['posting'] === 'members' ? 'selected' : '' ?>><?= e(t('email.members_post')) ?></option>
<option value="open" <?= $l['posting'] === 'open' ? 'selected' : '' ?>><?= e(t('email.anyone_post')) ?></option>
</select>
<button type="submit" class="btn btn-sm"><?= e(t('common.save')) ?></button>
</form>
<form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/mailing-list/'.$l['id'].'/delete')) ?>" class="inline-form">
<?= csrf_field() ?>
<button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('email.delete_list_confirm', ['name' => $l['name']])) ?>"><?= e(t('common.delete')) ?></button>
</form>
</div>
<div class="table-wrap"><table class="table">
<thead><tr><th><?= e(t('email.member')) ?></th><th class="actions"><?= e(t('email.rule_actions')) ?></th></tr></thead>
<tbody>
<?php $members = $listMembers[(int)$l['id']] ?? []; ?>
<?php if (empty($members)): ?>
<?= empty_state(2, t('email.no_members')) ?>
<?php else: ?>
<?php foreach ($members as $m): ?>
<tr>
<td><code><?= e($m['email']) ?></code></td>
<td class="actions">
<form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/mailing-list/'.$l['id'].'/member/'.$m['id'].'/delete')) ?>" class="inline-form">
<?= csrf_field() ?>
<button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('email.remove_confirm', ['email' => $m['email']])) ?>"><?= e(t('email.remove')) ?></button>
</form>
</td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table></div>
<form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/mailing-list/'.$l['id'].'/member')) ?>" class="filter-bar" style="border-bottom:0;padding:12px 0 0">
<?= csrf_field() ?>
<label class="field" style="margin:0"><span class="field-label"><?= e(t('common.email')) ?></span><input class="input" type="email" name="email" required maxlength="255" placeholder="member@example.com"></label>
<button type="submit" class="btn btn-primary btn-sm"><?= e(t('email.subscribe')) ?></button>
</form>
</div>
<?php endforeach; ?>
<?php endif; ?>
<div class="panel" style="padding:16px">
<form method="post" action="<?= e(url('panel/email/domains/'.$domain['id'].'/mailing-list')) ?>" class="filter-bar" style="border-bottom:0;padding:0;align-items:flex-end">
<?= csrf_field() ?>
<label class="field" style="margin:0"><span class="field-label"><?= e(t('email.list_name')) ?></span><input class="input" type="text" name="name" required maxlength="64" placeholder="team" pattern="[A-Za-z0-9._-]+"></label>
<label class="field" style="margin:0"><span class="field-label"><?= e(t('email.posting')) ?></span><select class="input" name="posting"><option value="members"><?= e(t('email.members_post')) ?></option><option value="open"><?= e(t('email.anyone_post')) ?></option></select></label>
<button type="submit" class="btn btn-primary btn-sm"><?= e(t('email.create_list')) ?></button>
</form>
</div>
