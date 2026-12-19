<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Categoria;
use App\Support\UbicacionesUns;
use Illuminate\Database\Seeder;

/**
 * Catálogos iniciales (ubicaciones reales de la universidad). Se puede ejecutar varias veces sin duplicar:
 *   php artisan db:seed --class=CatalogoSeeder
 * Más pabellones y aulas se agregan después desde la pantalla "Ubicaciones" (administrador).
 */
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Académica', 'Laboratorio', 'Administrativa', 'Biblioteca', 'Servicios Generales', 'Áreas comunes'] as $a) {
            Area::firstOrCreate(['nombre' => $a]);
        }

        $categorias = [
            'Infraestructura' => ['Iluminación', 'Instalaciones eléctricas', 'Estructura y acabados'],
            'Tecnología'      => ['Conectividad', 'Equipos de cómputo'],
            'Equipamiento'    => ['Proyectores', 'Equipos de laboratorio'],
            'Servicios'       => ['Agua', 'Mantenimiento general'],
            'Seguridad'       => ['Puertas y accesos', 'Vigilancia'],
            'Limpieza'        => ['Residuos', 'Limpieza de ambientes'],
            'Mobiliario'      => ['Sillas y mesas', 'Pizarras y estantes'],
        ];
        foreach ($categorias as $nombre => $subs) {
            $cat = Categoria::firstOrCreate(['nombre' => $nombre]);
            foreach ($subs as $sub) {
                $cat->subcategorias()->firstOrCreate(['nombre' => $sub]);
            }
        }

        // Ubicaciones reales de la UNS (Campus I y II).
        UbicacionesUns::cargar();
    }
}
