<?php
$enabled = $enabled ?? false; $prefix = $prefix ?? ''; $bound = $bound ?? [];
$pool = $pool ?? []; $accounts = $accounts ?? []; $sharedIp = $sharedIp ?? '';
$agentError = $agentError ?? '';
?>
<?php if ($agentError !== ''): ?>
  <div class="flash flash-error" style="margin-bottom:16px"><?= e($agentError) ?></div>
<?php endif; ?>
<div class="panel" style="margin-bottom:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(tx('IP Management')) ?> <?= $enabled ? '<span class="status status-active">' . e(t('common.enabled')) . '</span>' : '<span class="status status-disabled">' . e(t('common.disabled')) . '</span>' ?></h2></div>
  <form method="post" action="<?= e(url('admin/network/settings')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
    <label class="check"><input type="checkbox" name="enabled" value="1" <?= $enabled ? 'checked' : '' ?>> <span><?= e(tx('Enable dedicated IPs (per-account IPv6 + per-website IPv4)')) ?></span></label>
    <label class="check"><input type="checkbox" name="app_netns" value="1" <?= $appNetns ? 'checked' : '' ?>> <span>Isolate each account's applications in their own network namespace (blocks app-to-app access; requires an app restart; app starts fail closed if the namespace cannot be created)</span></label>
    <p class="field-help">Off = legacy single-shared-IPv4 behavior everywhere (no addresses allocated, no dedicated listens, no AAAA records). Disabling does not unbind already-assigned addresses — release them per account below.</p>
    <div class="field">
      <label class="field-label" for="ipv6-prefix"><?= e(tx('Routed IPv6 /64')) ?></label>
      <input class="input" type="text" id="ipv6-prefix" name="prefix" value="<?= e($prefix) ?>" style="max-width:320px" placeholder="2606:cc0:10:8db::/64">
      <p class="field-help"><?= e(tx('Accounts get ')) ?><code>::hex(0x1000 + account_id)</code> deterministically. Changing requires releasing all addresses first.</p>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(tx('Save')) ?></button></div>
  </form>
</div>

<div class="panel" style="margin-bottom:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(tx('Bound addresses ')) ?><span class="text-muted">(live, from the host)</span></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(tx('Family')) ?></th><th><?= e(tx('Interface')) ?></th><th><?= e(tx('Address')) ?></th></tr></thead>
    <tbody>
      <?php if (empty($bound)): ?><?= empty_state(3, 'No addresses reported (agent unreachable?).') ?>
      <?php else: foreach ($bound as $b): ?>
        <tr><td><?= e($b['family']) ?></td><td><?= e($b['ifname']) ?></td><td><code><?= e($b['address']) ?></code><?= $b['address'] === $sharedIp ? ' <span class="text-muted">(shared)</span>' : '' ?></td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>

<div class="panel" style="margin-bottom:16px">
  <div class="panel-header"><h2 class="panel-title"><?= e(tx('IPv4 pool ')) ?><span class="text-muted">(dedicated website assignments; empty until you add future IPs)</span></h2></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(tx('Address')) ?></th><th><?= e(tx('Status')) ?></th><th><?= e(tx('Website')) ?></th><th><?= e(tx('Note')) ?></th><th style="width:110px"></th></tr></thead>
    <tbody>
      <?php if (empty($pool)): ?><?= empty_state(5, 'Pool empty — all websites use the shared ' . e($sharedIp) . ' fallback.') ?>
      <?php else: foreach ($pool as $p): ?>
        <tr>
          <td><code><?= e($p['address']) ?>/<?= (int) ($p['prefixlen'] ?? 32) ?></code></td>
          <td><?= ($p['status'] ?? '') === 'free' ? '<span class="status status-active">' . e(t('adm.free')) . '</span>' : '<span class="status status-warn">' . e(t('adm.assigned')) . '</span>' ?></td>
          <td><?= e($p['website_id'] ?? '—') ?></td>
          <td class="ellipsis"><?= e($p['note'] ?? '') ?></td>
          <td class="actions">
            <?php if (($p['status'] ?? '') === 'free'): ?><form method="post" action="<?= e(url('admin/network/pool/' . $p['id'] . '/delete')) ?>" class="inline-form" data-confirm="<?= e(t('adm.pool_remove_confirm', ['address' => $p['address']])) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-sm"><?= e(t('adm.remove')) ?></button></form><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <form method="post" action="<?= e(url('admin/network/pool')) ?>" class="form-stack" style="padding:16px"><?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="pool-address"><?= e(tx('IPv4 address')) ?></label>
      <input class="input" type="text" id="pool-address" name="address" required maxlength="45" placeholder="203.0.113.10" style="max-width:220px">
      <p class="field-help"><?= e(tx('Bound immediately (fails loudly if the provider hasn\'t routed it).')) ?></p>
    </div>
    <div class="field">
      <label class="field-label" for="pool-prefixlen"><?= e(tx('Prefix length')) ?></label>
      <input class="input" type="number" id="pool-prefixlen" name="prefixlen" value="32" min="1" max="32" style="max-width:120px">
    </div>
    <div class="field">
      <label class="field-label" for="pool-note"><?= e(tx('Note')) ?></label>
      <input class="input" type="text" id="pool-note" name="note" maxlength="255" style="max-width:320px">
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary"><?= e(tx('Add to pool')) ?></button></div>
  </form>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(tx('Accounts')) ?></h2>
  <form method="post" action="<?= e(url('admin/network/backfill')) ?>" class="inline-form" data-confirm="Allocate missing IPv6 for every active account and apply IP state everywhere (vhosts, DNS, mail)?"><?= csrf_field() ?><button type="submit" class="btn btn-primary btn-sm" <?= $enabled ? '' : 'disabled' ?>><?= e(tx('Allocate missing + apply all')) ?></button></form></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(tx('Account')) ?></th><th><?= e(tx('Status')) ?></th><th><?= e(tx('Dedicated IPv6')) ?></th><th><?= e(tx('Sites')) ?></th><th><?= e(tx('Dedicated v4 sites')) ?></th><th style="width:170px"></th></tr></thead>
    <tbody>
      <?php if (empty($accounts)): ?><?= empty_state(6, 'No accounts.') ?>
      <?php else: foreach ($accounts as $a): ?>
        <tr>
          <td><strong><?= e($a['username']) ?></strong></td>
          <td><?= e($a['status']) ?></td>
          <td><?= !empty($a['ipv6_address']) ? '<code>' . e($a['ipv6_address']) . '</code>' : '<span class="text-muted">—</span>' ?></td>
          <td><?= (int) ($a['sites'] ?? 0) ?></td>
          <td><?= (int) ($a['v4sites'] ?? 0) ?></td>
          <td class="actions">
            <?php if (empty($a['ipv6_address'])): ?><form method="post" action="<?= e(url('admin/network/accounts/' . $a['id'] . '/allocate')) ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-sm" <?= $enabled ? '' : 'disabled' ?>><?= e(tx('Allocate + apply')) ?></button></form>
            <?php else: ?><form method="post" action="<?= e(url('admin/network/accounts/' . $a['id'] . '/release')) ?>" class="inline-form" data-confirm="<?= e(t('adm.release_confirm', ['address' => $a['ipv6_address']])) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-sm"><?= e(t('adm.release')) ?></button></form><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <p class="text-muted" style="padding:8px 16px"><?= e(tx('Allocate binds the address and applies it to every website vhost, DNS zone and mail transport of the account. Terminating an account releases its address automatically.')) ?></p>
</div>
