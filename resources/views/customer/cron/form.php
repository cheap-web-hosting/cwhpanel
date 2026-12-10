<?php $old = $old ?? []; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('cron.add')) ?></h2></div>
<form method="post" action="<?= e(url('panel/cron')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
<div class="field"><label class="field-label" for="schedule"><?= e(t('cron.schedule')) ?> <span class="text-muted">*</span></label><input class="input" type="text" id="schedule" name="schedule" placeholder="<?= e(t('cron.schedule_ph')) ?>" required><p class="field-help"><?= e(t('cron.schedule_hint')) ?></p></div>
<div class="field"><label class="field-label" for="command"><?= e(t('common.command')) ?> <span class="text-muted">*</span></label><input class="input" type="text" id="command" name="command" placeholder="<?= e(t('cron.command_ph')) ?>" required></div>
<div class="field"><label class="check"><input type="checkbox" name="jailed" value="1" <?= !empty($old['jailed']) ? 'checked' : '' ?>> <span><?= e(t('cron.jailed')) ?></span></label><p class="field-help"><?= e(t('cron.jailed_hint')) ?></p></div>
<div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('common.create')) ?></button><a href="<?= e(url('panel/cron')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a></div>
</form></div>