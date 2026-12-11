<?php
declare(strict_types=1);
namespace Modules\Accounts\Migrations;
use App\Foundation\Database\Migration;

class AddWebBackend extends Migration
{
    public function up(): void
    {
        // Selectable site web-server engine (Mode A: nginx edge + engine
        // backend on loopback). NULL = inherit the global default.
        foreach ([
            "ALTER TABLE `accounts` ADD COLUMN `web_engine` VARCHAR(20) NULL AFTER `nginx_worker_enabled`",
            "ALTER TABLE `accounts` ADD COLUMN `web_port` INT UNSIGNED NULL AFTER `web_engine`",
            "ALTER TABLE `accounts` ADD COLUMN `web_backend_state` TEXT NULL AFTER `web_port`",
        ] as $sql) {
            try { $this->db->statement($sql); } catch (\Throwable $e) {}
        }
    }
}
