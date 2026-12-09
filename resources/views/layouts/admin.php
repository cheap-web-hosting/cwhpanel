<?php
$nav = app('gate')->filterAdminNav(app('navigation')->tree('admin'), app('auth')->user());
$currentPath = app('request')->path();
$breadcrumbs = app('navigation')->breadcrumbs('admin', $currentPath);
$user = app('auth')->user();
$headerBrand = config('app.name');
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>" dir="<?= e(locale_dir()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Control Panel') ?> — <?= e($headerBrand) ?></title>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('img/favicon-32.png')) ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= e(asset('img/favicon-192.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <?php if (locale_dir() === 'rtl'): ?><link rel="stylesheet" href="<?= e(asset('css/rtl.css')) ?>"><?php endif; ?>
</head>
<body class="admin-shell">
  <a class="skip-link" href="#main-content"><?= e(t('common.skip_content')) ?></a>

  <header class="topbar">
    <div class="topbar-brand">
      <img class="brand-logo" src="<?= e(asset('img/logo.png')) ?>" alt="CWH Control Panel" width="480" height="178" decoding="async">
    </div>
    <button class="topbar-menu" type="button" data-sidebar-toggle aria-label="<?= e(t('common.open_menu')) ?>" aria-controls="sidebar" aria-expanded="false"><?= icon('menu', 20) ?></button>
    <div class="topbar-title"><?= e($title ?? t('common.dashboard')) ?></div>
    <div class="topbar-actions">
      <a class="topbar-icon" href="<?= e(url('admin')) ?>" aria-label="<?= e(t('common.dashboard')) ?>"><?= icon('layout-dashboard', 20) ?></a>
      <a class="topbar-icon" href="<?= e(url('admin/server')) ?>" aria-label="<?= e(t('common.server')) ?>"><?= icon('server', 20) ?></a>
      <a class="topbar-icon" href="<?= e(url('admin/jobs')) ?>" aria-label="<?= e(t('common.jobs')) ?>"><?= icon('list-checks', 20) ?></a>
      <?= $view->partial('partials/locale-switcher') ?>
      <?= $view->partial('partials/notifications') ?>
      <div class="user-menu">
        <span class="user-avatar"><?= e(strtoupper(substr($user->name ?? 'A', 0, 1))) ?></span>
        <span class="user-name"><?= e($user->name ?? 'Administrator') ?></span>
        <form method="post" action="<?= e(url('logout')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-ghost btn-sm"><?= e(t('common.sign_out')) ?></button>
        </form>
      </div>
    </div>
  </header>

  <div class="shell">
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <span class="brand-mark"><?= icon('layout-dashboard', 20) ?></span>
        <span class="brand-name"><?= e(t('app.administration')) ?></span>
        <button class="sidebar-close" type="button" data-sidebar-close aria-label="<?= e(t('common.close_menu')) ?>"><?= icon('x', 18) ?></button>
      </div>
      <div class="sidebar-search">
        <span class="search-icon"><?= icon('search', 16) ?></span>
        <input type="search" id="nav-search" placeholder="Search navigation…" autocomplete="off" aria-label="Search navigation">
      </div>
      <nav class="sidebar-nav" aria-label="<?= e(t('common.admin_nav')) ?>">
        <?= $view->partial('partials/nav', ['nav' => $nav, 'currentPath' => $currentPath]) ?>
        <p id="nav-empty" role="status" hidden><?= e(t('common.no_nav')) ?></p>
      </nav>
      <div class="sidebar-footer">
        <span class="sidebar-env"><?= e(strtoupper(config('app.env', 'production'))) ?></span>
        <form method="post" action="<?= e(url('logout')) ?>" class="inline-form" style="margin-top:8px">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-ghost btn-block" style="color:inherit;border-color:var(--border)"><?= e(t('common.sign_out')) ?></button>
        </form>
      </div>
    </aside>

    <div class="main">
      <?php if ($breadcrumbs): ?>
        <?= $view->partial('partials/breadcrumbs', ['breadcrumbs' => $breadcrumbs]) ?>
      <?php endif; ?>

      <div class="content-wrap">
        <main class="content" id="main-content" tabindex="-1">
          <?= $view->partial('partials/flash') ?>
          <?= $view->partial('partials/module-issues') ?>
          <?php if (!empty($title) && $title !== 'Dashboard'): ?>
            <div class="page-head"><h1 class="page-title"><?= e($title ?? '') ?></h1></div>
          <?php endif; ?>
          <?= $content ?>
        </main>
      </div>
    </div>
  </div>

  <div class="sidebar-overlay" data-sidebar-toggle hidden></div>

  <script src="<?= e(asset('js/qrcodegen.js')) ?>" defer></script>
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>