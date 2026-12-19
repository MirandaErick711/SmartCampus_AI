<?php

use App\Support\UbicacionesUns;
use Illuminate\Database\Migrations\Migration;

/**
 * Carga los pabellones, pisos, aulas y laboratorios reales de la UNS (Campus I y II).
 * Reemplaza los ambientes de ejemplo y mueve sus incidencias al ambiente real equivalente.
 */
return new class extends Migration
{
    public function up(): void
    {
        UbicacionesUns::cargar();
    }

    public function down(): void
    {
        // Datos de catálogo: no se eliminan al revertir para no perder incidencias asociadas.
    }
};
