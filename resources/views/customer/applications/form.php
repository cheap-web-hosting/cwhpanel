<?php
$old = $old ?? [];
$runtime = $runtime ?? 'node';
$base = $base ?? '/panel/nodejs';
$isPython = $runtime === 'python';
$label = $isPython ? 'Python' : 'Node.js';
$versions = \Modules\Applications\Services\AppService::RUNTIMES[$runtime] ?? [];
$defaultEntry = $isPython ? 'app.py' : 'app.js';
?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('apps.add_title', ['label' => $label])) ?></h2></div>
<form method="post" action="<?= e(url(ltrim($base, '/'))) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
<div class="field"><label class="field-label" for="name"><?= e(t('apps.name')) ?> <span class="text-muted">*</span></label><input class="input" type="text" id="name" name="name" value="<?= e($old['name']??'') ?>" placeholder="my-app" required></div>
<div class="field"><span class="field-label"><?= e(t('apps.runtime')) ?></span><div><span class="status status-active"><?= e($label) ?></span></div></div>
<div class="field"><label class="field-label" for="runtime_version"><?= e(t('apps.version', ['label' => $label])) ?></label><select class="input" id="runtime_version" name="runtime_version"><?php foreach ($versions as $v => $vlabel): ?><option value="<?= e($v) ?>"><?= e($vlabel) ?></option><?php endforeach; ?></select></div>
<div class="field"><label class="field-label" for="entry_point"><?= e(t('apps.entry')) ?> <span class="text-muted">*</span></label><input class="input" type="text" id="entry_point" name="entry_point" value="<?= e($old['entry_point'] ?? $defaultEntry) ?>" required><?php if ($isPython): ?><p class="field-help"><?= e(t('apps.venv_hint')) ?></p><?php endif; ?></div>
<div class="field"><label class="field-label" for="git_url"><?= e(t('apps.git_url')) ?></label><input class="input" type="text" id="git_url" name="git_url" value="<?= e($old['git_url']??'') ?>" placeholder="https://github.com/…"></div>
<div class="field"><label class="field-label" for="git_branch"><?= e(t('apps.branch')) ?></label><input class="input" type="text" id="git_branch" name="git_branch" value="main"></div>
<div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('apps.create')) ?></button><a href="<?= e(url(ltrim($base, '/'))) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a></div>
</form></div>
