<?php
$engines = $engines ?? [];
$default = $default ?? 'nginx';
$rows = $rows ?? [];
$htaccess = $htaccess ?? true;
$queued = $queued ?? 0;
?>
<div class="panel" style="margin-bottom:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(tx('Site web server')) ?></h2></div>
  <div class="panel-body" style="padding:16px">
    <p class="text-muted" style="margin-top:0"><?= e(tx('Nginx stays the public edge: it terminates TLS, serves ACME challenges, applies WAF/rate limits/IP denies and proxies to the selected engine. Apache and OpenLiteSpeed run per account on loopback and execute PHP through the same PHP-FPM masters.')) ?></p>
    <form method="post" action="<?= e(url('admin/server/webserver')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <div class="field">
        <label class="field-label" for="engine"><?= e(tx('Default engine (new accounts and inherited accounts)')) ?></label>
        <select class="input" id="engine" name="engine" style="max-width:280px">
          <?php foreach ($engines as $id => $meta): ?>
            <option value="<?= e($id) ?>" <?= $id === $default ? 'selected' : '' ?> <?= empty($meta['available']) ? 'disabled' : '' ?>>
              <?= e($meta['label']) ?><?= !empty($meta['paid']) ? ' (paid)' : '' ?><?= empty($meta['available']) ? ' - not installed' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <label class="check">
        <input type="checkbox" name="apache_htaccess" value="1" <?= $htaccess ? 'checked' : '' ?>>
        <span><?= e(tx('Allow .htaccess on Apache sites (rewrite/ErrorDocument only; Options, AuthType, handlers, proxying and php_value stay blocked)')) ?></span>
      </label>
      <div class="field" style="margin:12px 0">
        <label class="check" style="margin:0">
          <input type="checkbox" name="migrate" value="1" checked>
          <span><?= e(tx('Migrate inherited accounts now (runs in the background, with per-account rollback on failure)')) ?></span>
        </label>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e(tx('Save web server')) ?></button>
      </div>
    </form>
    <?php if (empty($engines['openlitespeed']['available']) && class_exists('Modules\\OpenLiteSpeed\\Module')): ?>
      <p class="text-muted" style="margin:12px 0 0">
        <?= e(tx('OpenLiteSpeed (paid edition) is not installed. Install the LiteSpeed repository and the openlitespeed RPM, then keep the distro lsws service disabled: the panel runs one backend per account from the binary.')) ?>
      </p>
    <?php endif; ?>
  </div>
</div>

<div class="panel" style="margin-bottom:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(tx('Capabilities')) ?></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(tx('Feature')) ?></th><th>Nginx</th><th>Apache</th><th>OpenLiteSpeed</th></tr></thead>
    <tbody>
      <?php
      $matrix = [
          'TLS, ACME, HSTS, force HTTPS' => ['edge', 'edge', 'edge'],
          'WAF (ModSecurity), bot shield, IP denies' => ['edge', 'edge', 'edge'],
          'Directory privacy, maintenance, hotlink' => ['edge', 'edge', 'edge'],
          'Per-directory PHP', ['edge', 'backend', 'backend'],
          'Node.js / Python app proxies' => ['edge', 'edge', 'edge'],
          'PHP execution' => ['FPM', 'FPM (FCGI)', 'FPM (FCGI)'],
          '.htaccess' => ['-', 'sandboxed', '-'],
          'Per-account isolation' => ['worker', 'process', 'process'],
      ];
      foreach ($matrix as $feature => $values): ?>
        <tr>
          <td><?= e(tx($feature)) ?></td>
          <?php foreach ((array) $values as $value): ?>
            <td><?= e(tx((string) $value)) ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(tx('Accounts')) ?></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(tx('Account')) ?></th><th><?= e(tx('Engine')) ?></th><th><?= e(tx('Status')) ?></th><th><?= e(tx('Override')) ?></th></tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
        <?= empty_state(4, t('adm.no_accounts_m')) ?>
      <?php else: foreach ($rows as $row): $account = $row['account']; ?>
        <tr>
          <td><strong><?= e($account['username']) ?></strong></td>
          <td><?= e($engines[$row['engine']]['label'] ?? $row['engine']) ?></td>
          <td><code><?= e($row['status']) ?></code></td>
          <td>
            <form method="post" action="<?= e(url('admin/accounts/' . $account['id'] . '/web-engine')) ?>" class="inline-form">
              <?= csrf_field() ?>
              <select class="input" name="engine" style="width:auto;display:inline-block">
                <option value="" <?= $row['override'] === '' ? 'selected' : '' ?>><?= e(tx('Inherit default')) ?></option>
                <?php foreach ($engines as $id => $meta): if (!$meta['available']) continue; ?>
                  <option value="<?= e($id) ?>" <?= $row['override'] === $id ? 'selected' : '' ?>><?= e($meta['label']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-sm"><?= e(tx('Switch')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>
