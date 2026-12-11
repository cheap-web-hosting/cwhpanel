<?php $zone = $zone ?? []; $records = $records ?? []; $rawOutput = $rawOutput ?? ''; $templates = $templates ?? []; $dsRecords = $dsRecords ?? []; ?>
<?php
function enc(string $s): string {
    // Reversible for the controller (rawurldecode + explode ':'):
    // the old dash-replacement destroyed the separator AND the dots.
    return rawurlencode($s);
}
?>

<div class="cards-grid">
  <div class="card"><div class="card-label"><?= e(t('dns.zone')) ?></div><div class="card-value"><?= e($zone['name']) ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('adm.account')) ?></div><div class="card-value"><?= e($zone['username'] ?? '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('dns.nameservers')) ?></div><div class="card-value"><?= e(trim(($zone['nameserver'] ?? '') . ' ' . ($zone['nameserver2'] ?? '')) ?: '—') ?></div></div>
  <div class="card"><div class="card-label"><?= e(t('dns.dnssec')) ?></div><div class="card-value"><?= $zone['dnssec'] ? e(t('common.enabled')) : e(t('common.disabled')) ?></div></div>
</div>

<div class="panel" style="padding:16px">
  <div class="form-actions">
    <?php if (!$zone['dnssec']): ?>
      <form method="post" action="<?= e(url('admin/dns/zones/' . $zone['name'] . '/secure')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn" data-confirm="<?= e(t('adm.confirm_enable_dnssec', ['name' => $zone['name']])) ?>"><?= e(t('adm.enable_dnssec')) ?></button>
      </form>
    <?php else: ?>
      <form method="post" action="<?= e(url('admin/dns/zones/' . $zone['name'] . '/unsecure')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-danger" data-confirm="<?= e(t('adm.disable_dnssec_confirm', ['name' => $zone['name']])) ?>"><?= e(t('adm.disable_dnssec')) ?></button>
      </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('admin/dns/zones/' . $zone['name'] . '/delete')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-danger" data-confirm="<?= e(t('adm.confirm_delete_zone', ['name' => $zone['name']])) ?>"><?= e(t('adm.delete_zone')) ?></button>
    </form>
  </div>
</div>

<?php if (!empty($zone['dnssec'])): ?>
<h2 class="section-title"><?= e(t('dns.ds_records')) ?></h2>
<div class="panel" style="padding:16px">
  <?php if (empty($dsRecords)): ?>
    <p class="text-muted"><?= e(t('adm.no_ds_admin')) ?></p>
  <?php else: ?>
    <p class="text-muted"><?= e(t('dns.ds_hint')) ?></p>
    <?php foreach ($dsRecords as $ds): ?>
      <p><code><?= e($ds) ?></code></p>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php endif; ?>

<h2 class="section-title"><?= e(t('dns.apply_template')) ?></h2>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/dns/zones/' . $zone['name'] . '/apply-template')) ?>" class="filter-bar" style="border-bottom:0;padding:0">
    <?= csrf_field() ?>
    <select class="input" name="template_id" style="min-width:200px">
      <option value=""><?= e(t('dns.select_template')) ?></option>
      <?php foreach ($templates as $t): ?>
        <option value="<?= e($t['id']) ?>"><?= e($t['name']) ?><?= $t['is_system'] ? e(t('dns.system')) : '' ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('common.apply')) ?></button>
  </form>
</div>

<h2 class="section-title"><?= e(t('dns.add_record')) ?></h2>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/dns/zones/' . $zone['name'] . '/records')) ?>" class="filter-bar" style="border-bottom:0;padding:0">
    <?= csrf_field() ?>
    <input class="input" type="text" name="name" placeholder="<?= e(t('dns.record_name_ph')) ?>" style="min-width:200px">
    <select class="input" name="type" style="min-width:80px">
      <option value="A">A</option>
      <option value="AAAA">AAAA</option>
      <option value="CNAME">CNAME</option>
      <option value="MX">MX</option>
      <option value="TXT">TXT</option>
      <option value="NS">NS</option>
      <option value="SRV">SRV</option>
      <option value="CAA">CAA</option>
    </select>
    <input class="input" type="text" name="content" placeholder="<?= e(t('dns.value_ph')) ?>" style="min-width:200px">
    <input class="input" type="number" name="ttl" value="3600" min="1" max="604800" style="min-width:80px">
    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('common.add')) ?></button>
  </form>
</div>

<h2 class="section-title"><?= e(t('dns.records')) ?></h2>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('dns.content')) ?></th><th><?= e(t('dns.ttl')) ?></th><th></th></tr></thead>
    <tbody>
      <?php if (empty($records)): ?>
        <?= empty_state(5, t('adm.no_records_default')) ?>
      <?php else: ?>
        <?php foreach ($records as $r): ?>
          <?php if ($r['type'] === 'SOA') continue; ?>
          <tr>
            <td><?= e($r['name']) ?></td>
            <td><code><?= e($r['type']) ?></code></td>
            <td><?= e($r['content']) ?></td>
            <td><?= e($r['ttl']) ?></td>
            <?php if ($r['type'] !== 'NS'): ?>
              <td class="actions">
                <form method="post" action="<?= e(url('admin/dns/zones/' . $zone['name'] . '/records/' . enc($r['type'] . ':' . $r['name']) . '/delete')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('adm.confirm_delete_record', ['type' => $r['type'], 'name' => $r['name']])) ?>"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            <?php else: ?>
              <td></td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
