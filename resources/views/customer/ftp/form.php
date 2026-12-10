<?php $old = $old ?? []; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('ftp.add')) ?></h2></div>
<form method="post" action="<?= e(url('panel/ftp')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
<div class="field"><label class="field-label" for="username"><?= e(t('common.username')) ?> <span class="text-muted">*</span></label><input class="input" type="text" id="username" name="username" value="<?= e($old['username']??'') ?>" required></div>
<div class="field"><label class="field-label" for="password"><?= e(t('common.password')) ?> <span class="text-muted">*</span></label><input class="input" type="password" autocomplete="new-password" id="password" name="password" required minlength="8"><p class="field-help"><?= e(t('ftp.min8')) ?></p></div>
<div class="field"><label class="field-label" for="home_dir"><?= e(t('ftp.home')) ?> <span class="text-muted">*</span></label><input class="input" type="text" id="home_dir" name="home_dir" placeholder="<?= e(t('ftp.home_ph')) ?>" required></div>
<div class="field"><label class="field-label" for="quota_mb"><?= e(t('ftp.quota')) ?></label><input class="input" type="number" id="quota_mb" name="quota_mb" value="1024" min="1"></div>
<div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('common.create')) ?></button><a href="<?= e(url('panel/ftp')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a></div>
</form></div>