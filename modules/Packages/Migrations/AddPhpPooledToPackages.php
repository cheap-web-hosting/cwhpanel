<?php
declare(strict_types=1);
namespace Modules\Packages\Migrations;
use App\Foundation\Database\Migration;

/**
 * M1 density: per-package opt-in for POOLED PHP-FPM (one shared daemon per
 * version, per-account pools) instead of per-account masters.
 */
class AddPhpPooledToPackages extends Migration {
    public function up(): void {
        try { $this->db->statement('ALTER TABLE `packages` ADD COLUMN `php_pooled` TINYINT(1) NOT NULL DEFAULT 0'); } catch (\Throwable $e) {}
    }
}
