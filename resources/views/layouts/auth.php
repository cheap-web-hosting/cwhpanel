<!DOCTYPE html>
<html lang="<?= e(locale()) ?>" dir="<?= e(locale_dir()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? t('app.control_panel')) ?></title>
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/favicon-32.png')) ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= e(asset('img/favicon-192.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <?php if (locale_dir() === 'rtl'): ?><link rel="stylesheet" href="<?= e(asset('css/rtl.css')) ?>"><?php endif; ?>
</head>
<body class="auth-shell">
  <main class="auth-wrap">
    <div style="width:100%;max-width:420px;display:flex;justify-content:flex-end;margin-bottom:8px"><?= $view->partial('partials/locale-switcher') ?></div>
    <div class="auth-card">
      <?= $content ?>
    </div>
  </main>
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
