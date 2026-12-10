<?php $website = $website ?? []; $phpVersions = $phpVersions ?? []; $options = $options ?? []; $settings = $settings ?? []; $moduleCatalog = $moduleCatalog ?? []; $modulesLoaded = $modulesLoaded ?? []; $phpDirs = $phpDirs ?? []; $pooled = $pooled ?? false; $siteVer = (string) ($website['php_version'] ?? '8.4'); ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('website.php_title', ['label' => $website['label'] ?? ''])) ?></h2></div>
  <form method="post" action="<?= e(url('panel/websites/'.$website['id'].'/php')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>

    <div class="field">
      <label class="field-label" for="php_version"><?= e(t('website.php_version')) ?></label>
      <select class="input" id="php_version" name="php_version" style="width:100%">
        <?php foreach ($phpVersions as $id => $label): $ver = substr($id,0,1).'.'.substr($id,1,1); ?>
          <option value="<?= e($ver) ?>" <?= (($website['php_version'] ?? '8.4') === $ver ? 'selected' : '') ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="field-help"><?= e(t('website.versions_hint')) ?></p>
    </div>

    <h3 class="section-title"><?= e(t('website.php_options')) ?></h3>
    <?php foreach ($options as $key => [$label, $type, $default]): ?>
      <div class="field">
        <label class="field-label" for="<?= e($key) ?>"><?= e($label) ?></label>
        <?php if ($type === 'onoff'): ?>
          <select class="input" id="<?= e($key) ?>" name="<?= e($key) ?>" style="max-width:120px">
            <option value="1" <?= ($settings[$key] ?? $default) === '1' ? 'selected' : '' ?>><?= e(t('website.on')) ?></option>
            <option value="0" <?= ($settings[$key] ?? $default) === '0' ? 'selected' : '' ?>><?= e(t('website.off_lc')) ?></option>
          </select>
        <?php else: ?>
          <input class="input" type="text" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($settings[$key] ?? $default) ?>" style="max-width:160px">
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('website.save_php')) ?></button>
      <a href="<?= e(url('panel/websites/'.$website['id'])) ?>" class="btn btn-ghost"><?= e(t('common.cancel')) ?></a>
    </div>
  </form>
</div>

<div class="panel" style="margin-top:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('website.per_dir_php')) ?> <span class="text-muted"><?= e(t('website.site_runs', ['version' => $siteVer])) ?></span></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('website.dir_label')) ?></th><th><?= e(t('website.version')) ?></th><th><?= e(t('website.options')) ?></th><th style="width:110px"></th></tr></thead>
    <tbody>
      <?php if (empty($phpDirs)): ?><?= empty_state(4, t('website.every_dir_inherits')) ?>
      <?php else: foreach ($phpDirs as $d): $dset = json_decode((string) ($d['settings'] ?? ''), true) ?: []; ?>
        <tr>
          <td><code>/<?= e($d['dir']) ?>/</code></td>
          <td><?= e(($d['php_version'] ?? '') !== '' ? ($phpVersions[$d['php_version']] ?? $d['php_version']) : t('website.inherit_v', ['version' => $siteVer])) ?></td>
          <td class="ellipsis"><?php if (empty($dset)): ?><span class="text-muted"><?= e(t('website.inherit_lc')) ?></span><?php else: ?><?= e(implode(', ', array_map(fn($k, $v) => $k . '=' . $v, array_keys($dset), $dset))) ?><?php endif; ?></td>
          <td class="actions"><form method="post" action="<?= e(url('panel/websites/' . $website['id'] . '/php/dirs/delete')) ?>" class="inline-form" data-confirm="<?= e(t('website.remove_override_confirm', ['dir' => $d['dir']])) ?>"><?= csrf_field() ?><input type="hidden" name="dir_id" value="<?= (int) $d['id'] ?>"><button type="submit" class="btn btn-sm"><?= e(t('website.remove')) ?></button></form></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <form method="post" action="<?= e(url('panel/websites/' . $website['id'] . '/php/dirs')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="phpdir"><?= e(t('website.dir_label')) ?> <span class="text-muted"><?= e(t('website.dir_hint')) ?></span></label>
      <input class="input" type="text" id="phpdir" name="dir" required maxlength="255" placeholder="blog" style="max-width:280px">
    </div>
    <div class="field">
      <label class="field-label" for="dir_php_version"><?= e(t('website.php_version')) ?></label>
      <select class="input" id="dir_php_version" name="dir_php_version" style="max-width:280px">
        <option value="inherit"><?= e(t('website.inherit_v', ['version' => $siteVer])) ?></option>
        <?php foreach ($phpVersions as $id => $label): $ver = substr($id,0,1).'.'.substr($id,1,1); ?>
          <option value="<?= e($id) ?>"><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <p class="text-muted"><?= e(t('website.dir_locked_hint')) ?></p>
    <?php foreach ($options as $key => [$label, $type, $default]): ?>
      <div class="field">
        <label class="field-label" for="dir_<?= e($key) ?>"><?= e($label) ?></label>
        <?php if ($type === 'onoff'): ?>
          <select class="input" id="dir_<?= e($key) ?>" name="dir_<?= e($key) ?>" style="max-width:120px">
            <option value=""><?= e(t('website.inherit')) ?></option>
            <option value="1"><?= e(t('website.on')) ?></option>
            <option value="0"><?= e(t('website.off_lc')) ?></option>
          </select>
        <?php else: ?>
          <input class="input" type="text" id="dir_<?= e($key) ?>" name="dir_<?= e($key) ?>" value="" placeholder="<?= e(t('website.inherit_lc')) ?>" style="max-width:160px">
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('website.save_dir_override')) ?></button></div>
  </form>
</div>

<div class="panel" style="margin-top:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('website.extensions')) ?> <span class="text-muted"><?= e(t('website.extensions_for', ['version' => $website['php_version'] ?? '8.4'])) ?></span></h2></div>
  <?php if (!empty($pooled)): ?>
    <div class="alert alert-info" style="margin:16px">
      <?= e(t('website.pooled_note')) ?>
    </div>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('website.extensions')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
    <tbody>
      <?php if (empty($moduleCatalog)): ?>
        <?= empty_state(3, t('website.no_extensions')) ?>
      <?php else: ?>
        <?php foreach ($moduleCatalog as $mod): $loaded = in_array($mod, $modulesLoaded, true) || array_filter($modulesLoaded, fn ($l) => str_contains($l, $mod)); ?>
          <tr>
            <td><code>php_<?= e($mod) ?></code></td>
            <td><?= $loaded ? '<span class="status status-active">' . e(t('common.enabled')) . '</span>' : '<span class="status status-disabled">' . e(t('common.disabled')) . '</span>' ?></td>
            <td class="actions">
              <?php if (!$loaded): ?>
                <form method="post" action="<?= e(url('panel/websites/'.$website['id'].'/php/modules')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="module" value="<?= e($mod) ?>">
                  <button type="submit" class="btn btn-sm btn-primary" data-confirm="<?= e(t('website.enable_confirm', ['module' => $mod, 'version' => $website['php_version'] ?? '8.4'])) ?>"><?= e(t('common.enable')) ?></button>
                </form>
              <?php else: ?>
                <form method="post" action="<?= e(url('panel/websites/'.$website['id'].'/php/modules/remove')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="module" value="<?= e($mod) ?>">
                  <button type="submit" class="btn btn-sm" data-confirm="<?= e(t('website.disable_confirm', ['module' => $mod, 'version' => $website['php_version'] ?? '8.4'])) ?>"><?= e(t('common.disable')) ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table></div>
  <p style="padding:0 16px 16px;color:#666"><?= e(t('website.extensions_note')) ?></p>
  <?php endif; ?>
</div>
