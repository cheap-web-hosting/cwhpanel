<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('backup.create')) ?></h2></div>
<form method="post" action="<?= e(url('panel/backups')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
<div class="field"><label class="field-label" for="type"><?= e(t('backup.type')) ?></label>
<select class="input" id="type" name="type">
  <option value="full" selected><?= e(t('backup.full')) ?></option>
  <option value="files"><?= e(t('backup.files_only')) ?></option>
  <option value="databases"><?= e(t('backup.dbs_only')) ?></option>
</select>
<p class="field-help"><?= e(t('backup.create_hint')) ?></p></div>
<div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('backup.create')) ?></button><a href="<?= e(url('panel/backups')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a></div>
</form></div>