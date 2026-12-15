<?php
declare(strict_types=1);

namespace Modules\Accounts\Migrations;

use App\Foundation\Database\Migration;

/**
 * Pooled accounts cannot carry an SELinux MCS category: the shared FPM pools
 * run at httpd_t:s0 and s0 does not dominate s0:cN, so their content becomes
 * unreadable ("File not found." from PHP). Drop the category for pooled
 * packages and relabel the home to s0.
 */
class DropMcsForPooledAccounts extends Migration
{
    public function up(): void
    {
        $rows = $this->db->select(
            "SELECT a.`id`, a.`username` FROM `accounts` a WHERE a.`mcs_category` > 0"
        );
        foreach ($rows as $r) {
            $this->db->update('accounts', ['mcs_category' => 0], '`id` = ?', [(int) $r['id']]);
            try {
                app('provisioning')->execute('selinux.s0.fix', ['account' => (string) $r['username'], 'category' => 's0']);
            } catch (\Throwable $e) {
                app('logger')->warning('MCS drop for pooled account failed: ' . $e->getMessage());
            }
        }
    }
}
