<?php $templates = $templates ?? []; ?>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('adm.dns_templates')) ?></h2></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('adm.description')) ?></th><th><?= e(t('adm.system_col')) ?></th><th></th></tr></thead>
      <tbody>
        <?php if (empty($templates)): ?>
          <?= empty_state(4, t('adm.no_templates')) ?>
        <?php else: ?>
          <?php foreach ($templates as $t): ?>
            <tr>
              <td><strong><?= e($t['name']) ?></strong></td>
              <td><?= e($t['description'] ?? '—') ?></td>
              <td><?= $t['is_system'] ? '<span class="badge">' . e(t('adm.system_col')) . '</span>' : '—' ?></td>
              <td class="actions">
                <?php if (!$t['is_system']): ?>
                  <form method="post" action="<?= e(url('admin/dns/templates/' . $t['id'] . '/delete')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('adm.delete_template_confirm')) ?>"><?= e(t('common.delete')) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<h2 class="section-title"><?= e(t('adm.add_template')) ?></h2>
<div class="panel" style="padding:16px">
  <form method="post" action="<?= e(url('admin/dns/templates')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label" for="name"><?= e(t('adm.template_name')) ?></label>
      <input class="input" type="text" id="name" name="name" required>
    </div>
    <div class="field">
      <label class="field-label" for="description"><?= e(t('adm.description')) ?></label>
      <input class="input" type="text" id="description" name="description">
    </div>
    <div class="field">
      <label class="field-label" for="records"><?= e(t('adm.records_format')) ?></label>
      <textarea class="input" id="records" name="records" rows="8" placeholder="A|@|1.2.3.4|3600&#10;MX|@|10 mail.example.com|3600&#10;TXT|@|v=spf1 mx -all|3600" required></textarea>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('adm.save_template')) ?></button>
    </div>
  </form>
</div>
