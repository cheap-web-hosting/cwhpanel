<?php
$version = (string) ($version ?? '84');
$label = (string) ($label ?? '8.4');
$iniPath = (string) ($iniPath ?? '/etc/php.ini');
$ini = (string) ($ini ?? '');
$disabled = array_map('strval', (array) ($disabled ?? []));
$agentError = $agentError ?? null;
?>
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
  <h1 style="margin:0 0 16px"><?= e(t('adm.title_php_config', ['version' => $label])) ?></h1>
  <a href="<?= e(url('admin/server/php-versions')) ?>" class="btn btn-sm">← <?= e(t('adm.back_php_versions')) ?></a>
</div>

<?php if ($agentError !== null): ?>
  <div class="flash flash-error" role="alert"><?= e($agentError) ?></div>
<?php else: ?>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.disabled_functions')) ?></h2></div>
  <div style="padding:16px">
    <p style="margin-top:0;color:#666">
      <?= e(t('adm.disabled_hint', ['path' => $iniPath])) ?>
    </p>
    <form method="post" action="<?= e(url('admin/server/php-config/' . $version . '/functions')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <textarea class="input" id="functions" name="functions" rows="10" spellcheck="false"
                placeholder="<?= e(t('adm.disabled_ph')) ?>"><?= e(implode("\n", $disabled)) ?></textarea>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary" data-confirm="<?= e(t('adm.save_disabled_confirm', ['version' => $label])) ?>"><?= e(t('adm.save_disabled')) ?></button>
      </div>
    </form>
    <p style="margin:0;color:#666"><?= e(t('adm.currently_disabled')) ?> <strong><?= $disabled === [] ? e(t('adm.none')) : e(t('adm.function_count', ['count' => count($disabled)])) ?></strong></p>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.php_ini')) ?></h2></div>
  <div style="padding:16px">
    <p style="margin-top:0;color:#666">
      <?= e(t('adm.ini_hint', ['path' => $iniPath, 'bytes' => t('adm.bytes', ['count' => number_format(strlen($ini))])])) ?><?= $version === '84' ? e(t('adm.ini_system_note')) : e(t('adm.ini_master_note')) ?>
    </p>
    <form method="post" action="<?= e(url('admin/server/php-config/' . $version . '/ini')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <textarea class="input" id="ini" name="ini" rows="30" spellcheck="false" style="font-family:monospace"><?= e($ini) ?></textarea>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary" data-confirm="<?= e(t('adm.save_ini_confirm', ['version' => $label])) ?>"><?= e(t('adm.save_ini')) ?></button>
      </div>
    </form>
  </div>
</div>

<?php endif; ?>