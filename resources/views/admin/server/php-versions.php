<?php $installed = $installed ?? []; $available = $available ?? []; $usage = $usage ?? []; $usedBy = []; ?>
<?php foreach ($usage as $u): ?>
<?php $usedBy[\Modules\Core\Services\PhpVersionsService::id((string)($u['v'] ?? ''))][] = ['n' => (int)($u['n'] ?? 0), 'sites' => (string)($u['sites'] ?? '')]; ?>
<?php endforeach; ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.php_versions')) ?></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('website.version')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('adm.used_by')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($available as $id => $label): $id = (string) $id; $isInstalled = isset($installed[$id]); $use = $usedBy[$id] ?? []; $useCount = array_sum(array_column($use, 'n')); ?>
        <tr>
          <td><strong>PHP <?= e($label) ?></strong><?= $id === '84' ? ' <span class="text-muted">' . e(t('adm.system_paren')) . '</span>' : '' ?></td>
          <td><?= $isInstalled ? '<span class="status status-active">' . e(t('adm.installed')) . '</span>' : '<span class="status status-disabled">' . e(t('adm.not_installed')) . '</span>' ?></td>
          <td><?= $useCount > 0 ? e($useCount === 1 ? t('adm.site_count', ['count' => $useCount]) : t('adm.sites_count', ['count' => $useCount])) : '<span class="text-muted">—</span>' ?></td>
          <td class="actions">
            <?php if ($isInstalled): ?>
              <a href="<?= e(url('admin/server/php-config/' . $id)) ?>" class="btn btn-sm"><?= e(t('adm.php_config')) ?></a>
            <?php endif; ?>
            <?php if (!$isInstalled && $id !== '84'): ?>
              <form method="post" action="<?= e(url('admin/server/php-versions/install')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="version" value="<?= e($id) ?>">
                <button type="submit" class="btn btn-sm btn-primary" data-confirm="<?= e(t('adm.install_confirm', ['version' => $label])) ?>"><?= e(t('adm.install')) ?></button>
              </form>
            <?php elseif ($isInstalled && $id !== '84' && $useCount === 0): ?>
              <form method="post" action="<?= e(url('admin/server/php-versions/uninstall')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="version" value="<?= e($id) ?>">
                <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('adm.uninstall_confirm', ['version' => $label])) ?>"><?= e(t('adm.uninstall')) ?></button>
              </form>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <p style="padding:0 16px 16px;color:#666"><?= e(t('adm.php_versions_hint')) ?></p>
</div>