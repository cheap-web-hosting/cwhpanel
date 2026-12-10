<?php $settings = $settings ?? []; $wafInstalled = $wafInstalled ?? false; $blocks = $blocks ?? []; $blocksError = $blocksError ?? ''; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('sec.waf')) ?></h2></div>
<?php if (!$wafInstalled): ?>
<p class="text-muted" style="padding:0 16px 16px"><?= e(t('sec.waf_not_installed')) ?></p>
<?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('sec.website')) ?></th><th><?= e(t('common.domain')) ?></th><th><?= e(t('sec.waf_col')) ?></th><th><?= e(t('sec.disabled_rules')) ?></th><th></th></tr></thead>
<tbody>
<?php if (empty($settings)): ?><?= empty_state(5, t('sec.no_settings')) ?>
<?php else: foreach ($settings as $s): $excl = $s['exclusions'] ?? []; ?>
<tr><td><?= e($s['label']) ?></td><td><?= e($s['domain']) ?></td>
<td><?= $s['waf_enabled']?'<span class="status status-active">' . e(t('common.enabled')) . '</span>':'<span class="status status-disabled">' . e(t('common.disabled')) . '</span>' ?><?= $s['waf_enabled']?' <small class="text-muted">(' . e($s['waf_mode']) . ')</small>':'' ?></td>
<td><?php if (empty($excl)): ?><span class="text-muted">—</span><?php else: foreach ($excl as $rid): ?>
<form method="post" action="<?= e(url('panel/security/waf/exclusions/delete')) ?>" class="inline-form"><?= csrf_field() ?>
<input type="hidden" name="website_id" value="<?= e($s['website_id']) ?>">
<input type="hidden" name="rule_id" value="<?= (int)$rid ?>">
<code><?= (int)$rid ?></code> <button type="submit" class="btn btn-sm" data-confirm="<?= e(t('sec.reenable_confirm', ['rule' => (int)$rid])) ?>" title="<?= e(t('sec.reenable_title')) ?>">×</button></form>
<?php endforeach; endif; ?></td>
<td class="actions">
<?php if (!$s['waf_enabled']): ?><form method="post" action="<?= e(url('panel/security/waf/toggle')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="website_id" value="<?= e($s['website_id']) ?>"><input type="hidden" name="enabled" value="1"><button type="submit" class="btn btn-sm"><?= e(t('common.enable')) ?></button></form>
<?php else: ?><form method="post" action="<?= e(url('panel/security/waf/toggle')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="website_id" value="<?= e($s['website_id']) ?>"><input type="hidden" name="enabled" value="0"><button type="submit" class="btn btn-sm"><?= e(t('common.disable')) ?></button></form><?php endif; ?>
</td></tr>
<?php endforeach; endif; ?>
</tbody></table></div>
<?php endif; ?>
</div>

<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('sec.disable_by_id')) ?></h2></div>
<div style="padding:0 16px 16px">
<p class="text-muted"><?= e(t('sec.disable_hint')) ?></p>
<form method="post" action="<?= e(url('panel/security/waf/exclusions')) ?>"><?= csrf_field() ?>
<label class="field-label"><?= e(t('sec.website')) ?></label>
<select class="input" name="website_id"><?php foreach ($settings as $s): ?><option value="<?= e($s['website_id']) ?>"><?= e($s['label']) ?> (<?= e($s['domain']) ?>)</option><?php endforeach; ?></select>
<label class="field-label"><?= e(t('sec.rule_id')) ?></label>
<input class="input" type="text" name="rule_id" placeholder="<?= e(t('sec.rule_ph')) ?>" style="max-width:200px">
<div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('sec.disable_rule')) ?></button></div></form>
</div></div>

<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('sec.recent_blocks')) ?></h2></div>
<div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('common.time')) ?></th><th><?= e(t('sec.site')) ?></th><th><?= e(t('common.ip')) ?></th><th><?= e(t('sec.uri')) ?></th><th><?= e(t('sec.rule')) ?></th><th><?= e(t('sec.message')) ?></th><th><?= e(t('common.action')) ?></th><th></th></tr></thead>
<tbody><?php if ($blocksError !== ''): ?><tr><td colspan="8"><span class="status status-warn"><?= e(t('sec.attribution_unavailable')) ?></span> <span class="text-muted">— <?= e($blocksError) ?>. Your rules and exclusions still apply; ask the administrator to check the audit log.</span></td></tr>
<?php elseif (empty($blocks)): ?><?= empty_state(8, t('sec.no_hits')) ?>
<?php else: foreach ($blocks as $b): ?>
<tr><td><small><?= e($b['time']) ?></small></td><td><?= e($b['domain'] !== '' ? $b['domain'] : t('sec.unknown_host')) ?></td><td><code><?= e($b['ip']) ?></code></td>
<td><code><?= e(mb_substr($b['uri'], 0, 60)) ?></code></td><td><code><?= (int)$b['rule'] ?></code></td><td><?= e(mb_substr($b['msg'], 0, 80)) ?></td>
<td><?= $b['blocked'] ? '<span class="status status-disabled">' . e(t('sec.blocked')) . '</span>' : '<span class="status status-warn">' . e(t('sec.detected')) . '</span>' ?></td>
<td class="actions"><?php if (!empty($b['website_id'])): ?>
<form method="post" action="<?= e(url('panel/security/waf/exclusions')) ?>" class="inline-form"><?= csrf_field() ?>
<input type="hidden" name="website_id" value="<?= (int)$b['website_id'] ?>">
<input type="hidden" name="rule_id" value="<?= (int)$b['rule'] ?>">
<button type="submit" class="btn btn-sm" data-confirm="<?= e(t('sec.disable_rule_confirm', ['rule' => (int)$b['rule'], 'domain' => $b['domain']])) ?>" title="<?= e(t('sec.disable_rule_title')) ?>"><?= e(t('sec.disable_rule')) ?></button></form>
<?php endif; ?></td></tr>
<?php endforeach; endif; ?></tbody></table></div>
</div>