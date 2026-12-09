<?php
$currentLocale = locale();
$supportedLocales = \App\Foundation\I18n\Locale::SUPPORTED;
$returnTo = app('request')->path();
?>
<form method="post" action="<?= e(url('locale')) ?>" class="locale-switch">
  <?= csrf_field() ?>
  <input type="hidden" name="return_to" value="<?= e('/' . ltrim($returnTo, '/')) ?>">
  <label class="sr-only" for="locale-select"><?= e(t('common.language')) ?></label>
  <select class="input input-sm" id="locale-select" name="locale" aria-label="<?= e(t('common.language')) ?>">
    <?php foreach ($supportedLocales as $code => $label): ?>
      <option value="<?= e($code) ?>"<?= $code === $currentLocale ? ' selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-ghost btn-sm" aria-label="<?= e(t('common.apply')) ?>"><?= e(t('common.apply')) ?></button>
</form>
