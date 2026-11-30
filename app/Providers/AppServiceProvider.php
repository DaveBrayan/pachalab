<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $cms = [];

        // 1. Prioridad: Cargar en tiempo real desde la Base de Datos MySQL (compartida con PachaDash)
        try {
            if (Schema::hasTable('pachalab_contents')) {
                $dbItems = DB::table('pachalab_contents')->pluck('value', 'key')->toArray();
                foreach ($dbItems as $k => $v) {
                    if (is_string($v) && (str_starts_with($v, '{') || str_starts_with($v, '['))) {
                        $decoded = json_decode($v, true);
                        $cms[$k] = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $v;
                    } else {
                        $cms[$k] = $v;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Si la base de datos no está disponible o no tiene la tabla, continúa con el respaldo JSON
        }

        // 2. Respaldo / Fallback: Cargar archivo JSON local (storage/cms/pachalab_content.json)
        $cmsFile = storage_path('cms/pachalab_content.json');
        if (file_exists($cmsFile)) {
            $jsonContent = json_decode(file_get_contents($cmsFile), true) ?: [];
            // Si la BD trajo datos, usamos el json como fallback para lo que falte; si no, el json es la fuente principal
            $cms = !empty($cms) ? array_merge($jsonContent, $cms) : $jsonContent;
        }

        View::share('cms', $cms);
    }
}
