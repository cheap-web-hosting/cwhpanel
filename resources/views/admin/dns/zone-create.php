<?php $accounts = $accounts ?? []; ?>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.add_zone_lc')) ?></h2></div>
  <form method="post" action="<?= e(url('admin/dns/zones')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="name"><?= e(t('adm.zone_name')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="name" name="name" placeholder="example.com" required>
    </div>
    <div class="field">
      <label class="field-label" for="account_id"><?= e(t('adm.account')) ?> <span class="text-muted">*</span></label>
      <select class="input" id="account_id" name="account_id" required>
        <option value=""><?= e(t('adm.select_account')) ?></option>
        <?php foreach ($accounts as $a): ?>
          <option value="<?= e($a['id']) ?>"><?= e($a['username']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label class="field-label" for="nameserver"><?= e(t('adm.ns1')) ?> <span class="text-muted"><?= e(t('domain.optional')) ?></span></label>
      <input class="input" type="text" id="nameserver" name="nameserver" placeholder="ns1.yourprovider.com" autocomplete="off" spellcheck="false">
    </div>
    <div class="field">
      <label class="field-label" for="nameserver2"><?= e(t('adm.ns2')) ?> <span class="text-muted"><?= e(t('domain.optional')) ?></span></label>
      <input class="input" type="text" id="nameserver2" name="nameserver2" placeholder="ns2.yourprovider.com" autocomplete="off" spellcheck="false">
      <p class="field-help"><?= e(t('adm.zone_delegation_hint')) ?></p>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('adm.create_zone')) ?></button>
      <a href="<?= e(url('admin/dns/zones')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
</div>