<?php
declare(strict_types=1);
namespace Modules\Accounts\Migrations;

use App\Foundation\Database\Migration;
use App\Foundation\Platform\Platform;

/**
 * Repair pooled PHP-FPM pool configs written before `listen.acl_groups = nginx`
 * was restored to the paid pool writer: with `listen.acl_users` set php-fpm
 * ignores listen.group, so sockets created from those files were owned
 * root:root with no group ACL and nginx answered 502 Permission denied.
 *
 * Scans every PHP version's pool directory for `<pooled-account>.conf` files
 * missing the line and rewrites them via PhpVersionsService::ensureMaster
 * (agent-validated path, which also restarts the daemon so the new ACL lands
 * on the socket). Covers pools for versions no current site points at too.
 */
class RepairPooledPoolAcl extends Migration
{
    public function up(): void
    {
        $accounts = [];
        foreach ($this->db->select(
            "SELECT a.* FROM `accounts` a JOIN `packages` p ON p.`id` = a.`package_id`
             WHERE p.`php_pooled` = 1 AND a.`status` != 'terminated'"
        ) as $a) {
            $accounts[strtolower((string) $a['username'])] = $a;
        }
        if ($accounts === []) {
            return;
        }
        $svc = app(\Modules\Core\Services\PhpVersionsService::class);
        foreach (['74', '80', '81', '82', '83', '84', '85', '86'] as $id) {
            $dir = Platform::phpFpmPoolDir($id);
            if (!is_dir($dir)) {
                continue;
            }
            foreach (glob($dir . '/*.conf') ?: [] as $file) {
                $base = basename($file, '.conf');
                $acct = $accounts[strtolower($base)] ?? null;
                if ($acct === null) {
                    continue;
                }
                $contents = (string) @file_get_contents($file);
                if (str_contains($contents, 'listen.acl_groups')) {
                    continue;
                }
                try {
                    if (method_exists($svc, 'ensureMaster')) {
                        $svc->ensureMaster($acct, $id);
                    } else {
                        $svc->ensurePool($acct, $id);
                    }
                } catch (\Throwable $e) {
                    app('logger')->warning('Pooled pool ACL repair failed for ' . $base . ' php' . $id . ': ' . $e->getMessage());
                }
            }
        }
    }
}
