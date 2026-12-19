<?php
declare(strict_types=1);
namespace Modules\Accounts\Migrations;
use App\Foundation\Database\Migration;
use App\Foundation\Platform\Platform;

/**
 * Pooled FPM pool configs lacked session.save_path/upload_tmp_dir, so PHP
 * fell back to the system session dir (/var/lib/php/sessions), outside the
 * pool's open_basedir (/home/<user>/:/tmp/) — Symfony/OrangeHRM exploded on
 * session start. Rewrite each pooled account pool to the master-template
 * layout (per-account tmp dir) via ensurePool/ensureMaster.
 */
class AddPooledSessionSavePath extends Migration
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
                if (str_contains($contents, 'session.save_path') && str_contains($contents, 'logs/php_errors.log')) {
                    continue;
                }
                try {
                    if (method_exists($svc, 'ensureMaster')) {
                        $svc->ensureMaster($acct, $id);
                    } else {
                        $svc->ensurePool($acct, $id);
                    }
                } catch (\Throwable $e) {
                    app('logger')->warning('Pool session path repair failed for ' . $base . ' php' . $id . ': ' . $e->getMessage());
                }
            }
        }
    }
}
