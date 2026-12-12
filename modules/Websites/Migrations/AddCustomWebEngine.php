<?php

declare(strict_types=1);

namespace Modules\Websites\Migrations;

use App\Foundation\Database\Migration;

/**
 * Per-engine custom directives (Apache allowlisted directives, OpenLiteSpeed
 * rewrite rules). Separate columns so switching engines never feeds one
 * engine's syntax to the other.
 */
class AddCustomWebEngine extends Migration
{
    public function up(): void
    {
        try {
            $this->db->statement('ALTER TABLE `websites` ADD COLUMN `custom_apache` TEXT NULL DEFAULT NULL AFTER `custom_nginx`');
        } catch (\Throwable $e) {
        }
        try {
            $this->db->statement('ALTER TABLE `websites` ADD COLUMN `custom_openlitespeed` TEXT NULL DEFAULT NULL AFTER `custom_apache`');
        } catch (\Throwable $e) {
        }
    }

    public function down(): void
    {
        try {
            $this->db->statement('ALTER TABLE `websites` DROP COLUMN `custom_apache`');
        } catch (\Throwable $e) {
        }
        try {
            $this->db->statement('ALTER TABLE `websites` DROP COLUMN `custom_openlitespeed`');
        } catch (\Throwable $e) {
        }
    }
}
