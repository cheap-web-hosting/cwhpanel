<?php $ms = $mailSettings ?? ['prefix' => 'mail.', 'dkim' => 'default']; ?>
<div class="panel" style="padding:16px; margin-bottom:16px">
  <h3 class="panel-title" style="margin-top:0"><?= e(t('adm.mail_hostname_dkim')) ?></h3>
  <p class="field-help" style="margin-top:0">
    Server-wide: <code><?= e($ms['prefix']) ?><em><?= e(t('adm.domain_lc')) ?></em></code> is published for mail and
    <code><?= e($ms['dkim']) ?>._domainkey</code> carries the DKIM key. Applies to zones provisioned from now on.
  </p>
  <form method="post" action="<?= e(url('admin/dns/mail-settings')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="mail_hostname_prefix"><?= e(t('adm.mail_prefix')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="mail_hostname_prefix" name="mail_hostname_prefix" value="<?= e($ms['prefix']) ?>" placeholder="mail." autocomplete="off" spellcheck="false">
      <p class="field-help"><?= e(t('adm.mail_prefix_hint')) ?></p>
    </div>
    <div class="field">
      <label class="field-label" for="dkim_selector"><?= e(t('adm.dkim_selector')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="dkim_selector" name="dkim_selector" value="<?= e($ms['dkim']) ?>" placeholder="default" autocomplete="off" spellcheck="false">
      <p class="field-help"><?= e(t('adm.dkim_hint')) ?></p>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('adm.save_mail_settings')) ?></button>
    </div>
  </form>
</div>

<?php $ns = $nameservers ?? ['ns1' => null, 'ns2' => null]; ?>
<div class="panel" style="padding:16px; margin-bottom:16px">
  <h3 class="panel-title" style="margin-top:0"><?= e(t('adm.server_nameservers')) ?></h3>
  <p class="field-help" style="margin-top:0">
    These apply to <strong>every</strong> zone this panel hosts. Customers never set nameservers.
    Current: <code><?= e(($ns['ns1'] ?? '') !== null && $ns['ns1'] !== '' ? $ns['ns1'] : 'not set') ?></code>
    <?= ($ns['ns2'] ?? '') !== null && $ns['ns2'] !== '' ? ' / <code>' . e($ns['ns2']) . '</code>' : '' ?>
  </p>
  <form method="post" action="<?= e(url('admin/dns/nameservers')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="nameserver"><?= e(t('adm.ns1')) ?> <span class="text-muted">*</span></label>
      <input class="input" type="text" id="nameserver" name="nameserver" value="<?= e($ns['ns1'] ?? '') ?>" placeholder="ns1.yourprovider.com" autocomplete="off" spellcheck="false">
    </div>
    <div class="field">
      <label class="field-label" for="nameserver2"><?= e(t('adm.ns2')) ?> <span class="text-muted"><?= e(t('domain.optional')) ?></span></label>
      <input class="input" type="text" id="nameserver2" name="nameserver2" value="<?= e($ns['ns2'] ?? '') ?>" placeholder="ns2.yourprovider.com" autocomplete="off" spellcheck="false">
      <p class="field-help"><?= e(t('adm.ns_hint')) ?></p>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('adm.save_ns')) ?></button>
    </div>
  </form>
</div>

<?php $zones = $zones ?? []; $search = $search ?? ''; ?>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= e(t('adm.dns_zones')) ?></h2>
    <a href="<?= e(url('admin/dns/zones/create')) ?>" class="btn btn-primary"><?= e(t('adm.add_zone')) ?></a>
  </div>
  <form method="get" action="<?= e(url('admin/dns/zones')) ?>" class="filter-bar">
    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('adm.search_zone')) ?>">
    <button type="submit" class="btn"><?= e(t('wm.search')) ?></button>
  </form>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('dns.zone')) ?></th><th><?= e(t('adm.account')) ?></th><th><?= e(t('dns.dnssec')) ?></th><th><?= e(t('common.status')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($zones)): ?>
          <?= empty_state(5, t('adm.no_dns_zones') . ' <a href="' . e(url('admin/dns/zones/create')) . '">' . e(t('adm.create_one')) . '</a>.') ?>
        <?php else: ?>
          <?php foreach ($zones as $z): ?>
            <tr>
              <td><strong><?= e($z['name']) ?></strong></td>
              <td><?= e($z['username'] ?? '—') ?></td>
              <td><?= $z['dnssec'] ? '<span class="status status-active">' . e(t('common.enabled')) . '</span>' : '<span class="status status-disabled">' . e(t('common.disabled')) . '</span>' ?></td>
              <td><?= e($z['status']) ?></td>
              <td class="actions">
                <a href="<?= e(url('admin/dns/zones/' . $z['name'])) ?>" class="btn btn-sm"><?= e(t('common.manage')) ?></a>
                <form method="post" action="<?= e(url('admin/dns/zones/' . $z['name'] . '/delete')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('adm.confirm_delete_zone', ['name' => $z['name']])) ?>"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>