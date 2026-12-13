<?php $website = $website ?? []; $privacy = $privacy ?? []; $wid = (int) ($website['id'] ?? 0); $logs = $logs ?? null; $isolated = $isolated ?? false; $ipEnabled = $ipEnabled ?? false; $ipPool = $ipPool ?? []; $sharedIp = $sharedIp ?? ''; $accountIpv6 = $accountIpv6 ?? ''; ?>

<div class="cards-grid">
  <div class="card"><div class="card-label"><?= e(t('website.label')) ?></div><div class="card-value"><?= e($website['label']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.domain')) ?></div><div class="card-value"><?= e($website['domain_name'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.account')) ?></div><div class="card-value"><?= e($website['username'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.php')) ?></div><div class="card-value"><?= e($website['php_version'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.document_root')) ?></div><div class="card-value"><code><?= e($website['document_root'] ?? '—') ?></code></div></div>
  <div class="card"><div class="card-label"><?= e(t('common.status')) ?></div><div class="card-value"><?= e($website['status']) ?></div></div>
</div>

<div class="panel" style="padding:16px">
  <div class="form-actions">
    <a href="<?= e(url('admin/websites/' . $website['id'] . '/edit')) ?>" class="btn"><?= e(t('common.edit')) ?></a>
    <a href="<?= e(url('admin/websites/' . $website['id'] . '/nginx')) ?>" class="btn"><?= e(t('website.view_nginx')) ?></a>
    <form method="post" action="<?= e(url('admin/websites/' . $website['id'] . '/delete')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-danger" data-confirm="<?= e(t('website.confirm_delete', ['label' => $website['label']])) ?>"><?= e(t('common.delete')) ?></button>
    </form>
    <form method="post" action="<?= e(url('admin/websites/' . $website['id'] . '/maintenance')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <input type="hidden" name="enabled" value="<?= empty($website['maintenance_mode']) ? '1' : '0' ?>">
      <button type="submit" class="btn" data-confirm="<?= e(empty($website['maintenance_mode']) ? t('website.maintenance_confirm_on') : t('website.maintenance_confirm_off')) ?>">
        <?= e(empty($website['maintenance_mode']) ? t('website.maintenance_on') : t('website.maintenance_off')) ?>
      </button>
    </form>
    <?php if (!empty($website['maintenance_mode'])): ?>
      <span class="status status-disabled"><?= e(t('website.in_maintenance')) ?></span>
    <?php endif; ?>
    <?php if (!empty($website['suspended_bandwidth'])): ?>
      <span class="status status-error"><?= e(t('adm.suspended_bw_503')) ?></span>
      <form method="post" action="<?= e(url('admin/websites/' . $website['id'] . '/bandwidth-unsuspend')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn" data-confirm="<?= e(t('adm.unsuspend_confirm')) ?>"><?= e(t('adm.unsuspend')) ?></button>
      </form>
    <?php endif; ?>
    <?php if ($isolated): ?>
      <form method="post" action="<?= e(url('admin/websites/' . $website['id'] . '/worker/restart')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn" data-confirm="<?= e(t('website.restart_confirm')) ?>"><?= e(t('website.restart_worker')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php $hasCert = $has_cert ?? false; $phpDirs = $phpDirs ?? []; $phpVersions = $phpVersions ?? []; $phpOptions = $phpOptions ?? []; $siteVer = (string) ($website['php_version'] ?? '8.4'); ?>
<h2 class="section-title"><?= e(t('website.https')) ?></h2>
<div class="panel" style="padding:16px">
  <?php if ($hasCert): ?>
    <p><span class="status status-ok"><?= e(t('website.cert_installed')) ?></span></p>
  <?php else: ?>
    <p class="muted"><?= e(t('adm.no_cert')) ?></p>
  <?php endif; ?>
  <form method="post" action="<?= e(url('admin/websites/' . $website['id'] . '/https')) ?>" class="stack">
    <?= csrf_field() ?>
    <?php if (!$hasCert): ?><input type="hidden" name="force_https" value="0"><?php endif; ?>
    <label class="check">
      <input type="checkbox" name="force_https" value="1" <?= !empty($website['force_https']) ? 'checked' : '' ?> <?= $hasCert ? '' : 'disabled' ?>>
      Force HTTPS — redirect all cleartext traffic to https (ACME challenge path stays exempt)
    </label>
    <label><?= e(t('website.hsts')) ?>
      <input type="number" name="hsts_max_age" min="0" max="63072000" step="1" value="<?= (int) ($website['hsts_max_age'] ?? 0) ?>">
    </label>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('website.save_https')) ?></button></div>
  </form>
</div>

<h2 class="section-title"><?= e(t('website.per_dir_php')) ?> <span class="text-muted"><?= e(t('website.site_runs', ['version' => $siteVer])) ?></span></h2>
<div class="panel" style="padding:16px;margin-bottom:12px">
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('website.dir_label')) ?></th><th><?= e(t('website.version')) ?></th><th><?= e(t('website.options')) ?></th><th style="width:110px"></th></tr></thead>
    <tbody>
      <?php if (empty($phpDirs)): ?><?= empty_state(4, t('website.every_dir_inherits')) ?>
      <?php else: foreach ($phpDirs as $d): $dset = json_decode((string) ($d['settings'] ?? ''), true) ?: []; ?>
        <tr>
          <td><code>/<?= e($d['dir']) ?>/</code></td>
          <td><?= e(($d['php_version'] ?? '') !== '' ? ($phpVersions[$d['php_version']] ?? $d['php_version']) : t('website.inherit_v', ['version' => $siteVer])) ?></td>
          <td class="ellipsis"><?php if (empty($dset)): ?><span class="text-muted"><?= e(t('website.inherit_lc')) ?></span><?php else: ?><?= e(implode(', ', array_map(fn($k, $v) => $k . '=' . $v, array_keys($dset), $dset))) ?><?php endif; ?></td>
          <td class="actions"><form method="post" action="<?= e(url('admin/websites/' . $website['id'] . '/php/dirs/delete')) ?>" class="inline-form" data-confirm="<?= e(t('website.remove_override_confirm', ['dir' => $d['dir']])) ?>"><?= csrf_field() ?><input type="hidden" name="dir_id" value="<?= (int) $d['id'] ?>"><button type="submit" class="btn btn-sm"><?= e(t('website.remove')) ?></button></form></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <form method="post" action="<?= e(url('admin/websites/' . $website['id'] . '/php/dirs')) ?>" class="stack" style="margin-top:12px">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="phpdir"><?= e(t('website.dir_label')) ?> <span class="text-muted"><?= e(t('adm.dir_hint_plain')) ?></span></label>
      <input class="input" type="text" id="phpdir" name="dir" required maxlength="255" placeholder="blog" style="max-width:280px">
    </div>
    <div class="field">
      <label class="field-label" for="dir_php_version"><?= e(t('website.php_version')) ?></label>
      <select class="input" id="dir_php_version" name="dir_php_version" style="max-width:280px">
        <option value="inherit">Inherit (<?= e($siteVer) ?>)</option>
        <?php foreach ($phpVersions as $id => $label): ?>
          <option value="<?= e($id) ?>"><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (empty($phpVersions)): ?><p class="field-help"><?= e(t('adm.versions_unavailable')) ?></p><?php endif; ?>
    </div>
    <p class="text-muted"><?= e(t('website.dir_locked_hint')) ?></p>
    <?php foreach ($phpOptions as $key => [$label, $type, $default]): ?>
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

<?php if ($ipEnabled): $curV4 = trim((string) ($website['ipv4_address'] ?? '')); ?>
<h2 class="section-title"><?= e(t('adm.ip_addresses')) ?></h2>
<div class="panel" style="padding:16px;margin-bottom:12px">
  <p><span class="text-muted"><?= e(t('adm.ipv6_dedicated')) ?></span> <?= $accountIpv6 !== '' ? '<code>' . e($accountIpv6) . '</code>' : '<span class="text-muted">' . e(t('adm.none_assigned')) . '</span>' ?></p>
  <form method="post" action="<?= e(url('admin/websites/' . $website['id'] . '/ipv4')) ?>" class="stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="ipv4_address"><?= e(t('adm.dedicated_ipv4')) ?> <span class="text-muted"><?= e(t('adm.blank_shared', ['ip' => $sharedIp])) ?></span></label>
      <select class="input" id="ipv4_address" name="ipv4_address" style="max-width:280px">
        <option value=""><?= e(t('adm.shared_fallback', ['ip' => $sharedIp])) ?></option>
        <?php if ($curV4 !== '' && !in_array($curV4, array_column($ipPool, 'address'), true)): ?>
          <option value="<?= e($curV4) ?>" selected><?= e($curV4) ?><?= e(t('adm.currently_assigned')) ?></option>
        <?php endif; ?>
        <?php foreach ($ipPool as $p): ?>
          <?php $taken = ($p['status'] ?? '') !== 'free' && (int) ($p['website_id'] ?? 0) !== (int) $website['id']; ?>
          <option value="<?= e($p['address']) ?>" <?= $curV4 === $p['address'] ? 'selected' : '' ?> <?= $taken ? 'disabled' : '' ?>>
            <?= e($p['address']) ?><?= $taken ? ' ' . e(t('adm.in_use')) : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
      <p class="field-help"><?= e(t('adm.ipv4_hint')) ?></p>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(t('adm.save_ips')) ?></button></div>
  </form>
</div>
<?php endif; ?>

<h2 class="section-title"><?= e(t('website.bot_shield')) ?></h2>
<div class="panel" style="padding:16px;margin-bottom:12px">
  <?php $rl = $rateLimit ?? ['enabled' => false, 'rps' => 20, 'burst' => 40, 'inherited' => true]; $rs = $rateStats ?? null; ?>
  <?php if (!empty($website['rate_limit_enabled'])): ?>
    <p><span class="status status-active"><?= e(t('website.shield_on', ['rps' => (int) $rl['rps'], 'burst' => (int) $rl['burst']])) ?></span></p>
  <?php else: ?>
    <p><span class="status status-disabled"><?= e(t('website.shield_off')) ?></span></p>
  <?php endif; ?>
  <p class="text-muted"><?= e(t('website.shield_throttles')) ?><?= $isolated ? ' ' . e(t('website.shield_front')) : '' ?>. <?= e(t('website.shield_429')) ?> <code>429</code>.
    <?= e(!empty($rl['inherited']) ? t('website.inherited_hint') : t('website.override_hint')) ?></p>
  <?php if ($rs !== null && (int) $rs['total_requests'] > 0): ?>
    <p><?= e(t('website.throttled_recent', ['throttled' => (int) $rs['throttled_429'], 'requests' => (int) $rs['total_requests']])) ?><?php if ((int) $rs['limited_events'] > 0): ?> <?= e(t('website.limit_events', ['count' => (int) $rs['limited_events']])) ?><?php endif; ?></p>
  <?php endif; ?>
  <form method="post" action="<?= e(url('admin/websites/' . $wid . '/rate-limit')) ?>" class="filter-bar" style="border-bottom:0;padding:0;align-items:flex-end">
    <?= csrf_field() ?>
    <label class="check" style="margin:0"><input type="checkbox" name="enabled" value="1" <?= !empty($website['rate_limit_enabled']) ? 'checked' : '' ?>> <span><?= e(t('common.enabled')) ?></span></label>
    <label class="field" style="margin:0"><span class="field-label"><?= e(t('website.rps')) ?></span><input class="input" type="number" name="rate_limit_rps" min="0" max="1000" placeholder="<?= (int) $rl['rps'] ?>" value="<?= e((string) ($website['rate_limit_rps'] ?? '')) ?>"></label>
    <label class="field" style="margin:0"><span class="field-label"><?= e(t('website.burst')) ?></span><input class="input" type="number" name="rate_limit_burst" min="0" max="5000" placeholder="<?= (int) $rl['burst'] ?>" value="<?= e((string) ($website['rate_limit_burst'] ?? '')) ?>"></label>
    <label class="field" style="margin:0"><span class="field-label"><?= e(t('website.max_conns')) ?></span><input class="input" type="number" name="max_connections" min="0" max="100000" placeholder="<?= (int) ($rl['connections'] ?? 0) ?>" value="<?= e((string) ($website['max_connections'] ?? '')) ?>"></label>
    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('website.apply_shield')) ?></button>
  </form>
</div>

<h2 class="section-title"><?= e(t('website.logs')) ?></h2>
<?php if ($logs === null): ?>
  <div class="panel" style="padding:16px"><p class="text-muted"><?= e(t('website.logs_unavailable')) ?></p></div>
<?php else: ?>
  <div class="panel" style="padding:16px;margin-bottom:12px">
    <h3 class="panel-title"><?= e(t('website.access_log')) ?> <span class="text-muted"><code><?= e($logs['accessFile'] ?? '') ?></code></span>
      <a class="btn btn-sm" href="<?= e(url('admin/websites/' . $wid . '/logs/download?which=access')) ?>"><?= e(t('website.download')) ?></a></h3>
    <pre style="margin:0;padding:12px;background:#111;color:#9f9;border-radius:6px;white-space:pre-wrap;word-break:break-word;font-size:12px;max-height:300px;overflow:auto"><?= e($logs['access'] !== '' ? $logs['access'] : t('website.empty')) ?></pre>
  </div>
  <div class="panel" style="padding:16px">
    <h3 class="panel-title"><?= e(t('website.error_log')) ?> <span class="text-muted"><code><?= e($logs['errorFile'] ?? '') ?></code></span>
      <a class="btn btn-sm" href="<?= e(url('admin/websites/' . $wid . '/logs/download?which=error')) ?>"><?= e(t('website.download')) ?></a></h3>
    <pre style="margin:0;padding:12px;background:#111;color:#9f9;border-radius:6px;white-space:pre-wrap;word-break:break-word;font-size:12px;max-height:300px;overflow:auto"><?= e($logs['error'] !== '' ? $logs['error'] : t('website.empty')) ?></pre>
  </div>
<?php endif; ?>

<?php $webEngine = $webEngine ?? 'nginx'; ?>
<?php if ($webEngine === 'nginx'): ?>
<h2 class="section-title"><?= e(t('website.custom_nginx')) ?></h2>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/websites/' . $wid . '/nginx-custom')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="custom_nginx"><?= e(t('website.directives')) ?></label>
      <textarea class="input" id="custom_nginx" name="custom_nginx" rows="6" maxlength="8192" placeholder="location /static/ {&#10;    expires 30d;&#10;}" style="font-family:monospace"><?= e((string) ($website['custom_nginx'] ?? '')) ?></textarea>
      <p class="field-help"><?= e(t('website.directives_hint')) ?></p>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('website.apply_directives')) ?></button>
    </div>
  </form>
</div>


<?php else: ?>
<div class="panel" style="padding:16px">
  <p class="text-muted" style="margin:0"><?= e(tx('Custom nginx directives apply only to Nginx sites. This account uses another engine; use the Apache or OpenLiteSpeed directive panels below.')) ?></p>
</div>
<?php endif; ?>

<h2 class="section-title"><?= e(tx('Apache custom directives')) ?></h2>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/websites/' . $wid . '/engine-custom')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <input type="hidden" name="engine" value="apache">
    <div class="field">
      <label class="field-label" for="custom_apache"><?= e(tx('Directives')) ?></label>
      <textarea class="input" id="custom_apache" name="custom" rows="5" maxlength="8192" style="font-family:monospace" placeholder="Header set X-Custom &quot;yes&quot;&#10;ExpiresActive On&#10;Redirect 301 /old /new"><?= e((string) ($website['custom_apache'] ?? '')) ?></textarea>
      <p class="field-help"><?= e(tx('Allowed: Header, ExpiresActive/ByType/Default, ErrorDocument, Redirect/RedirectMatch, DirectoryIndex, AddDefaultCharset, FileETag. Local targets only.')) ?></p>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(tx('Apply Apache directives')) ?></button></div>
  </form>
</div>

<h2 class="section-title"><?= e(tx('OpenLiteSpeed custom rewrite rules')) ?></h2>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/websites/' . $wid . '/engine-custom')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <input type="hidden" name="engine" value="openlitespeed">
    <div class="field">
      <label class="field-label" for="custom_openlitespeed"><?= e(tx('Rewrite rules')) ?></label>
      <textarea class="input" id="custom_openlitespeed" name="custom" rows="5" maxlength="8192" style="font-family:monospace" placeholder="rewriteRule ^/old$ /new [R=301,L]"><?= e((string) ($website['custom_openlitespeed'] ?? '')) ?></textarea>
      <p class="field-help"><?= e(tx('Only rewriteCond/rewriteRule lines with local targets; proxying is not allowed.')) ?></p>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(tx('Apply OpenLiteSpeed rules')) ?></button></div>
  </form>
</div>

<h2 class="section-title"><?= e(t('website.privacy')) ?></h2>
<?php $leech = $leech ?? []; ?>
<?php if (!empty($leech)): ?>
<div class="panel" style="padding:16px;margin-bottom:12px;border-left:3px solid var(--danger,#c0392b)">
<h3 class="panel-title"><?= e(t('website.suspected_sharing')) ?></h3>
<div class="table-wrap"><table class="table">
<thead><tr><th><?= e(t('common.username')) ?></th><th><?= e(t('website.directory')) ?></th><th><?= e(t('website.ips24')) ?></th><th><?= e(t('website.hits')) ?></th><th class="actions"><?= e(t('website.actions')) ?></th></tr></thead>
<tbody>
<?php foreach ($leech as $s): ?>
<tr>
<td><code><?= e($s['username']) ?></code></td>
<td><code>/<?= e($s['path']) ?>/</code></td>
<td><?= count($s['ips']) ?> (<?= e(t('website.limit')) ?> <?= (int)$s['max'] ?>): <code><?= e(implode(', ', array_slice($s['ips'], 0, 5))) ?></code><?= count($s['ips']) > 5 ? '…' : '' ?></td>
<td><?= (int)$s['hits'] ?></td>
<td class="actions">
<?php if ($s['user_id'] !== null): ?>
<form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs/' . $s['dir_id'] . '/users/' . $s['user_id'] . '/suspend')) ?>" class="inline-form">
<?= csrf_field() ?>
<button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('website.suspend_confirm', ['user' => $s['username']])) ?>"><?= e(t('website.suspend')) ?></button>
</form>
<?php else: ?>
<span class="text-muted"><?= e(t('website.unknown_user')) ?></span>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table></div>
</div>
<?php endif; ?>
<?php if (empty($privacy)): ?>
  <div class="panel" style="padding:16px"><p class="text-muted"><?= e(t('website.no_protected')) ?></p></div>
<?php else: ?>
  <?php foreach ($privacy as $d): ?>
    <div class="panel" style="padding:16px;margin-bottom:12px">
      <h3 class="panel-title"><code>/<?= e($d['path']) ?>/</code> — <?= e($d['title']) ?>
        (<?= e(!empty($d['enabled']) ? t('website.protected') : t('common.disabled')) ?>)</h3>
      <div class="form-actions" style="margin-bottom:8px">
        <form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs/' . $d['id'] . '/toggle')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <input type="hidden" name="enabled" value="<?= empty($d['enabled']) ? '1' : '0' ?>">
          <button type="submit" class="btn btn-sm"><?= e(empty($d['enabled']) ? t('common.enable') : t('common.disable')) ?></button>
        </form>
        <form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs/' . $d['id'] . '/delete')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('website.remove_protection_confirm', ['path' => $d['path']])) ?>"><?= e(t('website.remove')) ?></button>
        </form>
        <form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs/' . $d['id'] . '/leech')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <label class="field-label" for="leech-<?= (int)$d['id'] ?>" style="margin:0 4px 0 8px"><?= e(t('website.max_logins')) ?></label>
          <input class="input" type="number" id="leech-<?= (int)$d['id'] ?>" name="max_logins" min="1" max="1000" placeholder="<?= e(t('website.off')) ?>" value="<?= e((string)($d['max_logins'] ?? '')) ?>" style="width:90px">
          <button type="submit" class="btn btn-sm"><?= e(t('common.apply')) ?></button>
        </form>
      </div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th><?= e(t('common.username')) ?></th><th class="actions"><?= e(t('website.actions')) ?></th></tr></thead>
        <tbody>
          <?php if (empty($d['users'])): ?>
            <?= empty_state(2, t('website.no_dir_users')) ?>
          <?php else: ?>
            <?php foreach ($d['users'] as $u): ?>
              <tr>
                <td><code><?= e($u['username']) ?></code><?= !empty($u['suspended']) ? ' <span class="status status-disabled">' . e(t('website.suspended_lc')) . '</span>' : '' ?></td>
                <td class="actions">
                  <?php if (!empty($u['suspended'])): ?>
                    <form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs/' . $d['id'] . '/users/' . $u['id'] . '/unsuspend')) ?>" class="inline-form">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm"><?= e(t('website.reinstate')) ?></button>
                    </form>
                  <?php else: ?>
                    <form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs/' . $d['id'] . '/users/' . $u['id'] . '/suspend')) ?>" class="inline-form">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm" data-confirm="<?= e(t('website.suspend_confirm', ['user' => $u['username']])) ?>"><?= e(t('website.suspend')) ?></button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs/' . $d['id'] . '/users/' . $u['id'] . '/delete')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('website.remove_user_confirm', ['name' => $u['username']])) ?>"><?= e(t('website.remove')) ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table></div>
      <form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs/' . $d['id'] . '/users')) ?>" class="filter-bar" style="border-bottom:0;padding:12px 0 0">
        <?= csrf_field() ?>
        <label class="field" style="margin:0"><span class="field-label"><?= e(t('common.username')) ?></span><input class="input" type="text" name="username" required maxlength="64"></label>
        <label class="field" style="margin:0"><span class="field-label"><?= e(t('common.password')) ?></span><input class="input" type="password" autocomplete="new-password" name="password" required minlength="8" placeholder="<?= e(t('common.min_chars')) ?>" title="<?= e(t('common.min_chars')) ?>"></label>
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('website.add_user')) ?></button>
      </form>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/websites/' . $wid . '/privacy/dirs')) ?>" class="filter-bar" style="border-bottom:0;padding:0;align-items:flex-end">
    <?= csrf_field() ?>
    <label class="field" style="margin:0"><span class="field-label"><?= e(t('website.path_label')) ?></span><input class="input" type="text" name="path" placeholder="private" required maxlength="128"></label>
    <label class="field" style="margin:0"><span class="field-label"><?= e(t('website.title_label')) ?></span><input class="input" type="text" name="title" placeholder="Restricted area" required maxlength="128"></label>
    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('website.protect')) ?></button>
  </form>
</div>
