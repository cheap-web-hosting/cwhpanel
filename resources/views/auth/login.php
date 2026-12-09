<div class="auth-inner">
  <div class="auth-brand">
    <img class="auth-logo" src="<?= e(asset('img/logo.png')) ?>" alt="CWH Control Panel" width="480" height="178" decoding="async">
  </div>

  <h1 class="auth-title"><?= e(t('auth.sign_in')) ?></h1>
  <p class="auth-subtitle"><?= e($heading) ?> <?= e(t('auth.control_panel')) ?></p>

  <?= $view->partial('partials/flash') ?>

  <form method="post" action="<?= e($postUrl) ?>" class="form-stack" novalidate>
    <?= csrf_field() ?>

    <div class="field">
      <label class="field-label" for="email"><?= e(t('auth.email')) ?></label>
      <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="username" autofocus>
    </div>

    <div class="field">
      <label class="field-label" for="password"><?= e(t('auth.password')) ?></label>
      <input class="input" type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.sign_in')) ?></button>
  </form>

  <?php if ($type === 'admin'): ?>
    <p class="auth-switch">
      <a href="<?= e(url('panel/login')) ?>"><?= e(t('auth.sign_in_customer')) ?></a>
    </p>
  <?php endif; ?>
</div>
