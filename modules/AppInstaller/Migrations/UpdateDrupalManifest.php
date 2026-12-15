<?php
declare(strict_types=1);
namespace Modules\AppInstaller\Migrations;
use App\Foundation\Database\Migration;

/**
 * Drupal's download archive is the Composer project layout (front controller
 * under web/, vendor/ beside it), so the catalog row needs webroot=web.
 * Existing rows are immutable under insert-if-missing seeding, so converge
 * the manifest to the canonical Seed\CatalogApps entry (zero drift).
 */
class UpdateDrupalManifest extends Migration {

    public function up(): void
    {
        try {
            $entry = null;
            foreach (\Modules\AppInstaller\Seed\CatalogApps::all() as $a) {
                if (($a['slug'] ?? '') === 'drupal') {
                    $entry = $a;
                    break;
                }
            }
            if ($entry === null || !isset($entry['manifest'])) {
                return;
            }
            $row = $this->db->selectOne('SELECT `id` FROM `ai_applications` WHERE `slug` = ?', ['drupal']);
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
