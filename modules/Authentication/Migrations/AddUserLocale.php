<?php
declare(strict_types=1);

namespace Modules\Authentication\Migrations;

use App\Foundation\Database\Migration;

class AddUserLocale extends Migration
{
    public function up(): void
    {
        try {
            $this->db->statement("ALTER TABLE `users` ADD COLUMN `locale` VARCHAR(5) NOT NULL DEFAULT 'en' AFTER `name`");
        } catch (\Throwable $e) {
            // already present
        }
    }
}
