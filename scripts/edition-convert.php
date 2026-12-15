#!/usr/bin/env php
<?php
declare(strict_types=1);
/**
 * Post-swap convergence for a PRO -> FREE edition conversion.
 *
 * Run by scripts/downgrade-from-pro.sh AFTER the free tree is live and its
 * turn-up has installed the agent + run the free migrations. Never run it on
 * a pro install (the shell converter performs the pro-side teardown first).
 *
 *   php scripts/edition-convert.php --to-free
 *
 * Idempotent: safe to re-run. Preserves all customer data; paid-only tables
 * and rows are left untouched.
 */

require __DIR__ . '/_bootstrap.php';

$app = new App\Foundation\Application(BASE_PATH);
$app->bootstrap();

if (($argv[1] ?? '') !== '--to-free') {
    fwrite(STDERR, "usage: php scripts/edition-convert.php --to-free\n");
    exit(2);
}
if (!function_exists('posix_geteuid') || posix_geteuid() !== 0) {
    fwrite(STDERR, "edition conversion must run as root\n");
    exit(2);
}

$db = app('db');
$report = [];
$fail = 0;

// 0. The free edition runs shared pools only (httpd_t:s0). Any account that
//    still carries an MCS category (it was on per-account masters in the pro
//    edition; the paid migration is recorded as applied so the free one is
//    skipped) has unreadable content under pooled FPM -> strip it and relabel
//    the home to s0. Idempotent.
foreach ($db->select("SELECT * FROM `accounts` WHERE `status` <> 'terminated' AND `mcs_category` > 0") as $a) {
    try {
        $db->update('accounts', ['mcs_category' => 0], '`id` = ?', [(int) $a['id']]);
        app('provisioning')->execute('selinux.s0.fix', ['account' => (string) $a['username'], 'category' => 's0']);
        $report[] = "mcs {$a['username']}: category {$a['mcs_category']} -> 0 (relabeled s0)";
    } catch (\Throwable $e) {
        $report[] = "mcs {$a['username']}: FAIL " . $e->getMessage();
        $fail++;
    }
}

// 1. Engines: OpenLiteSpeed (paid) -> nginx. The shell converter stopped the
//    transient backend units; the rows must not point at an absent engine or
//    the free panel would refuse to render them.
$ols = $db->select("SELECT * FROM `accounts` WHERE `web_engine` = 'openlitespeed'");
foreach ($ols as $a) {
    $user = (string) $a['username'];
    exec('systemctl stop ' . escapeshellarg('cwh-web-' . $user) . ' 2>/dev/null');
    $db->update('accounts', ['web_engine' => 'nginx'], '`id` = ?', [(int) $a['id']]);
    $report[] = "engine {$user}: openlitespeed -> nginx";
}
$global = strtolower((string) ($db->scalar("SELECT `value` FROM `settings` WHERE `key` = 'webserver.engine'") ?? ''));
if ($global === 'openlitespeed') {
    $db->statement("INSERT INTO `settings` (`key`,`value`,`updated_at`) VALUES ('webserver.engine','nginx',NOW()) ON DUPLICATE KEY UPDATE `value`='nginx', `updated_at`=NOW()");
    $report[] = 'global engine: openlitespeed -> nginx';
}

// 2. PHP: per-account masters -> shared pools. The socket names are identical,
//    so vhosts do not change; every account/version in use gets its pool back.
$php = app(\Modules\Core\Services\PhpVersionsService::class);
foreach ($db->select("SELECT * FROM `accounts` WHERE `status` = 'active'") as $a) {
    $versions = [];
    foreach ($db->select("SELECT `php_version`, `php_settings` FROM `websites` WHERE `account_id` = ?", [(int) $a['id']]) as $w) {
        $v = (string) ($w['php_version'] ?? '');
        if ($v !== '') {
            $versions[$v] = json_decode((string) ($w['php_settings'] ?? '{}'), true) ?: [];
        }
    }
    try {
        foreach ($db->select("SELECT d.`php_version` AS v FROM `website_php_dirs` d JOIN `websites` w ON w.`id` = d.`website_id` WHERE w.`account_id` = ? AND d.`php_version` IS NOT NULL AND d.`php_version` <> ''", [(int) $a['id']]) as $d) {
            $v = (string) $d['v'];
            $versions[$v] = $versions[$v] ?? [];
        }
    } catch (\Throwable $e) {
        // per-dir pins table absent on very old schemas: nothing to add
    }
    foreach ($versions as $v => $settings) {
        try {
            $php->ensurePool($a, (string) $v, $settings);
            $report[] = "pool {$a['username']} php{$v}: ok";
        } catch (\Throwable $e) {
            $report[] = "pool {$a['username']} php{$v}: FAIL " . $e->getMessage();
            $fail++;
        }
    }
}

// 3. Regenerate vhosts (engine rows changed; worker copies must match).
foreach ($db->select("SELECT `id` FROM `websites` WHERE `document_root` IS NOT NULL AND `document_root` <> ''") as $w) {
    try {
        app(\Modules\Websites\Services\PrivacyService::class)->regenerate((int) $w['id']);
        $report[] = "vhost {$w['id']}: regenerated";
    } catch (\Throwable $e) {
        $report[] = "vhost {$w['id']}: FAIL " . $e->getMessage();
        $fail++;
    }
}

// 4. Mail: rebuild the maps and the milter chain. The shell converter moved
//    spamass-milter's unit file aside, so the agent's chain detection drops
//    the spam milter while keeping clamav + opendkim.
try {
    app(\Modules\Email\Services\MailService::class)->sync();
    $report[] = 'mail: synced (milter chain rebuilt without spamass)';
} catch (\Throwable $e) {
    $report[] = 'mail: FAIL ' . $e->getMessage();
    $fail++;
}

foreach ($report as $line) {
    echo $line . "\n";
}
echo $fail === 0 ? "== edition-convert: ok\n" : "== edition-convert: {$fail} failure(s)\n";
exit($fail === 0 ? 0 : 1);
