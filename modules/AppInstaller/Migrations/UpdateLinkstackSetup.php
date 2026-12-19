<?php
declare(strict_types=1);
namespace Modules\AppInstaller\Migrations;
use App\Foundation\Database\Migration;

/** LinkStack 4.8.8 needs PageSeeder + ButtonSeeder before AdminSeeder (empty
 * pages table crashes the home view on null home_message). Converge the
 * stored manifest to the canonical Seed\CatalogApps entry. */
class UpdateLinkstackSetup extends Migration
{
    public function up(): void
    {
        try {
            $entry = null;
            foreach (\Modules\AppInstaller\Seed\CatalogApps::all() as $a) {
                if (($a['slug'] ?? '') === 'linkstack') {
                    $entry = $a;
                    break;
                }
            }
            if ($entry === null || !isset($entry['manifest'])) {
                return;
            }
            $row = $this->db->selectOne('SELECT `id` FROM `ai_applications` WHERE `slug` = ?', ['linkstack']);
            if (!$row) {
                return;
            }
            $this->db->update('ai_applications', [
                'manifest' => json_encode($entry['manifest']),
                'updated_at' => date('Y-m-d H:i:s'),
            ], '`id` = ?', [(int) $row['id']]);
        } catch (\Throwable $e) {
        }
    }
}
