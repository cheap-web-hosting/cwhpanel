<?php $apps=$apps??0; $enabled=$enabled??0; $installs=$installs??0; $active=$active??0; $failed=$failed??0; ?>
<div class="cards-grid">
  <div class="card"><div class="card-label"><?= e(tx('Applications')) ?></div><div class="card-value"><?= e($apps) ?></div></div>
  <div class="card"><div class="card-label"><?= e(tx('Enabled')) ?></div><div class="card-value"><?= e($enabled) ?></div></div>
  <div class="card"><div class="card-label"><?= e(tx('Installations')) ?></div><div class="card-value"><?= e($installs) ?></div></div>
  <div class="card"><div class="card-label"><?= e(tx('Active')) ?></div><div class="card-value"><?= e($active) ?></div></div>
  <div class="card"><div class="card-label"><?= e(tx('Failed')) ?></div><div class="card-value"><?= e($failed) ?></div></div>
</div>
<div class="panel" style="padding:16px;margin-top:16px">
  <p><?= e(tx('Manage the application catalog, categories, and monitor installations from the sidebar links.')) ?></p>
  <a href="<?= e(url('admin/appinstaller/applications')) ?>" class="btn btn-primary"><?= e(tx('Manage applications')) ?></a>
  <a href="<?= e(url('admin/appinstaller/categories')) ?>" class="btn"><?= e(tx('Categories')) ?></a>
  <a href="<?= e(url('admin/appinstaller/installations')) ?>" class="btn"><?= e(tx('Installations')) ?></a>
</div>