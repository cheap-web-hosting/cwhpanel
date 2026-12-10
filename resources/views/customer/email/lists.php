<?php $lists = $lists ?? []; $listCounts = $listCounts ?? []; $listMembers = $listMembers ?? []; $domainOptions = $domainOptions ?? []; ?>
<div class="panel" style="padding:16px">
  <?php if (empty($domainOptions)): ?><p class="text-muted" style="margin:0"><?= e(t('email.add_domain_first_list')) ?></p>
  <?php else: ?>
  <form method="post" action="<?= e(url('panel/email/lists')) ?>" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end"><?= csrf_field() ?>
    <label class="field" style="flex:2 1 170px;margin:0"><span class="field-label"><?= e(t('common.domain')) ?></span><select class="input" name="domain" required>
      <option value=""><?= e(t('common.select_domain')) ?></option>
      <?php foreach ($domainOptions as $o): ?><option value="<?= e($o['name']) ?>"><?= e($o['name']) ?><?= empty($o['mail']) ? e(t('email.enables_mail')) : '' ?></option><?php endforeach; ?>
    </select></label>
    <label class="field" style="flex:2 1 150px;margin:0"><span class="field-label"><?= e(t('email.list_name')) ?></span><input class="input" type="text" name="name" placeholder="team" required maxlength="64" pattern="[A-Za-z0-9._-]+" spellcheck="false"></label>
    <label class="field" style="flex:1 1 150px;margin:0"><span class="field-label"><?= e(t('email.posting')) ?></span><select class="input" name="posting"><option value="members"><?= e(t('email.members_post')) ?></option><option value="open"><?= e(t('email.anyone_post')) ?></option></select></label>
    <button type="submit" class="btn btn-primary"><?= e(t('email.create_list')) ?></button>
  </form>
  <?php endif; ?>
</div>

<h2 class="section-title"><?= e(t('email.mailing_lists')) ?></h2>
<?php if (empty($lists)): ?>
<div class="panel" style="padding:16px"><p class="text-muted" style="margin:0"><?= e(t('email.no_lists')) ?></p></div>
<?php else: ?>
<?php foreach ($lists as $l): ?>
<div class="panel" style="padding:16px;margin-bottom:12px">
  <h3 class="panel-title"><code><?= e($l['name']) ?>@<?= e($l['domain']) ?></code>
  (<?= e($l['posting'] === 'members' ? t('email.members_lc') : t('email.anyone_lc')) ?>, <?= e(t('email.members_count', ['count' => (int) ($listCounts[(int) $l['id']] ?? 0)])) ?>)</h3>
  <div class="form-actions" style="margin-bottom:8px">
    <form method="post" action="<?= e(url('panel/email/domains/'.$l['domain_id'].'/mailing-list/'.$l['id'].'/posting')) ?>" class="inline-form">
      <?= csrf_field() ?><input type="hidden" name="return_to" value="/panel/email/lists">
      <select class="input" name="posting" style="width:auto;display:inline-block">
        <option value="members" <?= $l['posting'] === 'members' ? 'selected' : '' ?>><?= e(t('email.members_post')) ?></option>
        <option value="open" <?= $l['posting'] === 'open' ? 'selected' : '' ?>><?= e(t('email.anyone_post')) ?></option>
      </select>
      <button type="submit" class="btn btn-sm"><?= e(t('common.save')) ?></button>
    </form>
    <form method="post" action="<?= e(url('panel/email/domains/'.$l['domain_id'].'/mailing-list/'.$l['id'].'/delete')) ?>" class="inline-form">
      <?= csrf_field() ?><input type="hidden" name="return_to" value="/panel/email/lists">
      <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('email.delete_list_confirm', ['name' => $l['name']])) ?>"><?= e(t('common.delete')) ?></button>
    </form>
  </div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('email.member')) ?></th><th class="actions"><?= e(t('email.rule_actions')) ?></th></tr></thead>
    <tbody>
    <?php $members = $listMembers[(int) $l['id']] ?? []; ?>
    <?php if (empty($members)): ?>
      <?= empty_state(2, t('email.no_members')) ?>
    <?php else: ?>
      <?php foreach ($members as $m): ?>
      <tr>
        <td><code><?= e($m['email']) ?></code></td>
        <td class="actions">
          <form method="post" action="<?= e(url('panel/email/domains/'.$l['domain_id'].'/mailing-list/'.$l['id'].'/member/'.$m['id'].'/delete')) ?>" class="inline-form">
            <?= csrf_field() ?><input type="hidden" name="return_to" value="/panel/email/lists">
            <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('email.remove_confirm', ['email' => $m['email']])) ?>"><?= e(t('email.remove')) ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
  </table></div>
  <form method="post" action="<?= e(url('panel/email/domains/'.$l['domain_id'].'/mailing-list/'.$l['id'].'/member')) ?>" class="filter-bar" style="border-bottom:0;padding:12px 0 0">
    <?= csrf_field() ?><input type="hidden" name="return_to" value="/panel/email/lists">
    <label class="field" style="margin:0"><span class="field-label"><?= e(t('common.email')) ?></span><input class="input" type="email" name="email" required maxlength="255" placeholder="member@example.com"></label>
    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('email.subscribe')) ?></button>
  </form>
</div>
<?php endforeach; ?>
<?php endif; ?>
