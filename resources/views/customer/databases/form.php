<?php $old = $old ?? []; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('db.add')) ?></h2></div>
<form method="post" action="<?= e(url('panel/databases')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
<div class="field"><label class="field-label" for="name"><?= e(t('db.suffix')) ?> <span class="text-muted">*</span></label><input class="input" type="text" id="name" name="name" value="<?= e($old['name']??'') ?>" placeholder="<?= e(t('db.suffix_ph')) ?>" required><p class="field-help"><?= e(t('db.full_name')) ?> <code>yourusername_suffix</code></p></div>
<div class="field"><label class="field-label" for="username"><?= e(t('db.user_suffix')) ?></label><input class="input" type="text" id="username" name="username" value="user" required></div>
<div class="field"><label class="field-label" for="password"><?= e(t('db.password')) ?> <span class="text-muted">*</span></label><input class="input" type="password" autocomplete="new-password" id="password" name="password" required minlength="10"><p class="field-help"><?= e(t('db.password_hint')) ?></p></div>
<div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('common.create')) ?></button><a href="<?= e(url('panel/databases')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a></div>
</form></div>