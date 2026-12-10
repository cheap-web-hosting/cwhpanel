<?php $mailbox = $mailbox ?? []; $spam = $spam ?? []; ?>
<div class="panel">
  <div class="panel-header"><h2 class="panel-title"><?= e(t('email.spam_title', ['email' => $mailbox['email'] ?? ''])) ?></h2></div>
  <form method="post" action="<?= e(url('panel/email/spam/' . ($mailbox['id'] ?? 0))) ?>" class="form-stack" style="padding:16px">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field-label">
        <input type="checkbox" name="enabled" value="1" <?= !empty($spam['enabled']) ? 'checked' : '' ?> style="vertical-align:middle">
        Enable spam filtering for this mailbox
      </label>
    </div>
    <div class="field">
      <label class="field-label" for="required_score"><?= e(t('email.score')) ?></label>
      <input class="input" id="required_score" name="required_score" value="<?= e((string) ($spam['required_score'] ?? '5.0')) ?>" step="0.1" min="0.1" max="99" type="number" style="max-width:120px">
      <p class="field-help"><?= e(t('email.score_hint')) ?></p>
    </div>
    <div class="field">
      <label class="field-label" for="action"><?= e(t('email.rule_action')) ?></label>
      <select class="input" id="action" name="action" style="max-width:200px">
        <option value="tag" <?= ($spam['action'] ?? 'tag') === 'tag' ? 'selected' : '' ?>><?= e(t('email.tag')) ?></option>
        <option value="discard" <?= ($spam['action'] ?? '') === 'discard' ? 'selected' : '' ?>><?= e(t('email.discard')) ?></option>
      </select>
    </div>
    <div class="field">
      <label class="field-label" for="whitelist"><?= e(t('email.whitelist')) ?></label>
      <textarea class="input" id="whitelist" name="whitelist" rows="4" placeholder="friend@example.com"><?= e($spam['whitelist'] ?? '') ?></textarea>
    </div>
    <div class="field">
      <label class="field-label" for="blacklist"><?= e(t('email.blacklist')) ?></label>
      <textarea class="input" id="blacklist" name="blacklist" rows="4" placeholder="spammer@example.com"><?= e($spam['blacklist'] ?? '') ?></textarea>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
    </div>
  </form>
</div>