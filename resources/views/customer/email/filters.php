<?php $mailbox = $mailbox ?? []; $auto = $auto ?? null; $filters = $filters ?? []; $mid = (int) ($mailbox['id'] ?? 0); ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('email.autoresponder', ['email' => $mailbox['email'] ?? ''])) ?></h2></div>
  <form method="post" action="<?= e(url('panel/email/mailbox/' . $mid . '/filters')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label">
        <input type="checkbox" name="enabled" value="1" <?= !empty($auto['enabled']) ? 'checked' : '' ?> style="vertical-align:middle">
        Enable autoresponder
      </label>
    </div>
    <div class="field">
      <label class="field-label" for="subject"><?= e(t('email.subject')) ?></label>
      <input class="input" id="subject" name="subject" value="<?= e((string) ($auto['subject'] ?? '')) ?>" maxlength="255">
    </div>
    <div class="field">
      <label class="field-label" for="body"><?= e(t('email.message')) ?></label>
      <textarea class="input" id="body" name="body" rows="5" maxlength="8000"><?= e((string) ($auto['body'] ?? '')) ?></textarea>
      <p class="field-help"><?= e(t('email.autoreply_hint')) ?></p>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('email.save_autoresponder')) ?></button>
    </div>
  </form>
</div>

<h2 class="section-title"><?= e(t('email.rules')) ?></h2>
<div class="panel">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>#</th><th><?= e(t('email.rule_when')) ?></th><th><?= e(t('email.rule_action')) ?></th><th class="actions"><?= e(t('email.rule_actions')) ?></th></tr></thead>
    <tbody>
      <?php if (empty($filters)): ?>
        <?= empty_state(4, t('email.no_rules')) ?>
      <?php else: ?>
        <?php foreach ($filters as $i => $f): ?>
          <tr>
            <td><?= e((string) ($i + 1)) ?></td>
            <td><code><?= e($f['field']) ?> <?= e($f['operator']) ?> "<?= e($f['value']) ?>"</code></td>
            <td><code><?= e($f['action']) ?><?= $f['target'] !== null && $f['target'] !== '' ? ' → ' . e($f['target']) : '' ?></code></td>
            <td class="actions">
              <form method="post" action="<?= e(url('panel/email/mailbox/' . $mid . '/filters/rules/' . $f['id'] . '/delete')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= e(t('email.delete_rule_confirm')) ?>"><?= e(t('common.delete')) ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table></div>
  <form method="post" action="<?= e(url('panel/email/mailbox/' . $mid . '/filters/rules')) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <h3 class="panel-title"><?= e(t('email.add_rule')) ?></h3>
    <div class="field">
      <label class="field-label" for="field"><?= e(t('email.field')) ?></label>
      <select class="input" id="field" name="field" style="max-width:200px">
        <option value="from"><?= e(t('email.from')) ?></option>
        <option value="to"><?= e(t('email.to')) ?></option>
        <option value="subject"><?= e(t('email.subject')) ?></option>
        <option value="body"><?= e(t('email.body')) ?></option>
      </select>
    </div>
    <div class="field">
      <label class="field-label" for="operator"><?= e(t('email.matches_when')) ?></label>
      <select class="input" id="operator" name="operator" style="max-width:200px">
        <option value="contains"><?= e(t('email.contains')) ?></option>
        <option value="is"><?= e(t('email.is_exactly')) ?></option>
        <option value="begins"><?= e(t('email.begins')) ?></option>
        <option value="ends"><?= e(t('email.ends')) ?></option>
      </select>
    </div>
    <div class="field">
      <label class="field-label" for="value"><?= e(t('email.value')) ?></label>
      <input class="input" id="value" name="value" maxlength="255" required>
    </div>
    <div class="field">
      <label class="field-label" for="action"><?= e(t('email.then')) ?></label>
      <select class="input" id="action" name="action" style="max-width:200px">
        <option value="discard"><?= e(t('email.discard')) ?></option>
        <option value="fileinto"><?= e(t('email.fileinto')) ?></option>
        <option value="redirect"><?= e(t('email.redirect')) ?></option>
        <option value="keep"><?= e(t('email.keep')) ?></option>
      </select>
    </div>
    <div class="field">
      <label class="field-label" for="target"><?= e(t('email.target_label')) ?></label>
      <input class="input" id="target" name="target" maxlength="255" placeholder="Archive or someone@example.com">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('email.add_rule')) ?></button>
    </div>
  </form>
</div>
