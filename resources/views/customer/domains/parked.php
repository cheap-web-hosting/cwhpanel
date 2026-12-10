<?php $old = $old ?? []; ?>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('domain.add_parked')) ?></h2></div>
  <form method="post" action="<?= e(url('panel/domains')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="parked">

    <div class="field">
      <label class="field-label" for="name"><?= e(t('domain.name')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" placeholder="example.com" required>
      <p class="field-help"><?= e(t('domain.parked_hint')) ?></p>
    </div>

    <div class="field">
      <label class="field-label" for="redirect_url"><?= e(t('domain.redirect_to')) ?> <span class="text-muted"><?= e(t('domain.optional')) ?></span></label>
      <input class="input" type="text" id="redirect_url" name="redirect_url" value="<?= e($old['redirect_url'] ?? '') ?>" placeholder="https://example.com">
      <p class="field-help"><?= e(t('domain.redirect_hint')) ?></p>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('domain.add_parked')) ?></button>
      <a href="<?= e(url('panel/domains')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
</div>