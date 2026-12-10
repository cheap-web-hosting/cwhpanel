<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('email.add_mail_domain')) ?></h2></div>
<form method="post" action="<?= e(url('panel/email/domains')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
<div class="field"><label class="field-label" for="domain"><?= e(t('common.domain')) ?> <span class="text-muted">*</span></label><input class="input" type="text" id="domain" name="domain" placeholder="example.com" required></div>
<div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('domain.add')) ?></button><a href="<?= e(url('panel/email')) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a></div>
</form></div>