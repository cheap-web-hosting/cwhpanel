<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

use App\Foundation\Application;
use App\Foundation\Database\Migrator;

$app = new Application(BASE_PATH);
$app->bootstrap();

$migrator = new Migrator(app('db'));
$migrations = $app->moduleManager()->migrations();

$ran = $migrator->run($migrations);

// Confine root cron PHP jobs through deploy/cwhpanel-cron-php (transitions to
// the cwhpanel-cron AppArmor profile on Debian/Ubuntu; plain PHP elsewhere).
// Idempotent convergence for existing installs; new installs write it directly.
$cronWrapper = '/opt/cwhpanel/deploy/cwhpanel-cron-php';
if (is_file($cronWrapper) && is_executable($cronWrapper) && is_dir('/etc/cron.d')) {
    $converged = 0;
    foreach (glob('/etc/cron.d/cwhpanel-*') ?: [] as $cronFile) {
        $cronSrc = @file_get_contents($cronFile);
        if (!is_string($cronSrc) || str_contains($cronSrc, 'cwhpanel-cron-php')) {
            continue;
        }
        $cronNew = preg_replace('#/usr/bin/php(?=\s)#', $cronWrapper, $cronSrc);
        if (is_string($cronNew) && $cronNew !== $cronSrc && @file_put_contents($cronFile, $cronNew, LOCK_EX) !== false) {
            @chmod($cronFile, 0644);
            $converged++;
        }
    }
    if ($converged > 0) {
        echo "Converged {$converged} cron job(s) through cwhpanel-cron-php.\n";
    }
}


if ($ran === []) {
    echo "Nothing to migrate — all migrations are already applied.\n";
} else {
    foreach ($ran as $migration) {
        echo "Migrated: {$migration}\n";
    }
}
