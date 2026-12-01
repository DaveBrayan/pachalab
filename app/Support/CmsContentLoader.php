<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CmsContentLoader
{
    /**
     * Carga el contenido del CMS y ajustes SMTP dando prioridad a MySQL (PachaDash)
     * y usando storage/cms/pachalab_content.json únicamente como respaldo.
     */
    public static function load(): array
    {
        $dbCms = [];

        foreach ([null, 'pachadash_cms'] as $connectionName) {
            try {
                $schema = $connectionName ? Schema::connection($connectionName) : Schema::connection(null);
                if (!$schema->hasTable('pachalab_contents')) {
                    continue;
                }

                $db = $connectionName ? DB::connection($connectionName) : DB::connection();
                $rows = $db->table('pachalab_contents')->pluck('value', 'key')->toArray();

                foreach ($rows as $k => $v) {
                    if (is_string($v) && (str_starts_with($v, '{') || str_starts_with($v, '['))) {
                        $decoded = json_decode($v, true);
                        $dbCms[$k] = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $v;
                    } else {
                        $dbCms[$k] = $v;
                    }
                }

                if (!empty($dbCms)) {
                    break;
                }
            } catch (\Throwable $e) {
                // Intentar siguiente conexión o respaldo JSON si MySQL no está disponible
            }
        }

        $jsonCms = [];
        $cmsFile = storage_path('cms/pachalab_content.json');
        if (file_exists($cmsFile)) {
            $jsonCms = json_decode(file_get_contents($cmsFile), true) ?: [];
        }

        return !empty($dbCms) ? array_merge($jsonCms, $dbCms) : $jsonCms;
    }
}
