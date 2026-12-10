<?php $mailboxes = $mailboxes ?? []; ?>
<div class="panel"><div class="panel-header"><h2 class="panel-title"><?= e(t('wm.your_mailboxes')) ?></h2></div>
<?php if (empty($mailboxes)): ?>
  <p class="empty" style="padding:16px"><?= e(t('wm.no_mailboxes')) ?></p>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('email.mailbox')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($mailboxes as $mb): ?>
        <tr>
          <td><strong><?= e($mb['email']) ?></strong></td>
          <td class="actions"><a href="<?= e(url('panel/webmail/roundcube/' . $mb['id'])) ?>" class="btn btn-primary btn-sm" title="<?= e(t('wm.roundcube_title')) ?>"><?= e(t('wm.open_roundcube')) ?></a> <a href="<?= e(url('panel/webmail/open/' . $mb['id'])) ?>" class="btn btn-sm"><?= e(t('wm.basic')) ?></a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <p style="padding:0 16px 16px;color:#666"><?= e(t('wm.roundcube_note')) ?></p>
<?php endif; ?>
</div>