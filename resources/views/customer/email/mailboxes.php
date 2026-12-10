<?php $hostDomains = $hostDomains ?? []; $mailboxes = $mailboxes ?? []; $quotaMax = $quotaMax ?? 1024; ?>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('panel/email/accounts')) ?>" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end"><?= csrf_field() ?>
    <label class="field" style="flex:2 1 150px;margin:0"><span class="field-label"><?= e(t('common.username')) ?></span><input class="input" type="text" name="local" placeholder="name" required></label>
    <label class="field" style="flex:2 1 170px;margin:0"><span class="field-label"><?= e(t('common.domain')) ?></span><select class="input" name="domain" required>
      <option value=""><?= e(t('common.select_domain')) ?></option>
      <?php foreach ($hostDomains as $hd): ?><option value="<?= e($hd['name']) ?>"><?= e($hd['name']) ?></option><?php endforeach; ?>
    </select></label>
    <label class="field" style="flex:2 1 150px;margin:0"><span class="field-label"><?= e(t('common.password')) ?></span><input class="input" type="password" autocomplete="new-password" name="password" placeholder="<?= e(t('common.min_chars')) ?>" title="<?= e(t('common.min_chars')) ?>" required minlength="8"></label>
    <label class="field" style="flex:0 0 auto;margin:0"><span class="field-label"><?= e(t('common.quota')) ?></span><span style="display:inline-flex;align-items:center;gap:6px"><input class="input" type="number" name="quota_mb" value="100" min="1"<?= $quotaMax > 0 ? ' max="' . (int) $quotaMax . '"' : '' ?> inputmode="numeric" aria-label="<?= e(t('common.quota_mb')) ?>" style="width:84px;min-width:0"><span class="text-muted" style="font-size:13px">MB<?= $quotaMax > 0 ? ' (max ' . (int) $quotaMax . ')' : '' ?></span></span></label>
    <button type="submit" class="btn btn-primary"><?= e(t('common.create_account')) ?></button>
  </form>
  <?php if (empty($hostDomains)): ?><p class="text-muted" style="margin:12px 0 0"><?= e(t('common.add_domain_first')) ?></p><?php endif; ?>
</div>

<h2 class="section-title"><?= e(t('common.email_accounts')) ?></h2>
<div class="panel">
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('common.email')) ?></th><th><?= e(t('common.quota')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
    <tbody>
      <?php if (empty($mailboxes)): ?><?= empty_state(4, t('common.no_email_accounts')) ?>
      <?php else: foreach ($mailboxes as $mb): ?>
        <tr><td><strong><?= e($mb['email']) ?></strong></td><td><?= e($mb['quota_mb']) ?> <?= e(t('common.mb')) ?></td>
        <td><?= $mb['status']==='active'?'<span class="status status-active">' . e(t('common.active')) . '</span>':'<span class="status status-disabled">'.e($mb['status']).'</span>' ?></td>
        <td class="actions">
          <?php if (feature_enabled('webmail')): ?><a href="<?= e(url('panel/webmail/open/'.$mb['id'])) ?>" class="btn btn-sm"><?= e(t('common.webmail')) ?></a><?php endif; ?>
          <a href="<?= e(url('panel/email/domains/'.$mb['domain_id'])) ?>" class="btn btn-sm"><?= e(t('common.manage')) ?></a>
        </td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>
