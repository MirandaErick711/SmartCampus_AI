<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro de cada llamada a un método de clasificación (reglas o IA).
     * Sirve para la evaluación: entrada, salida, modelo, tiempo y si hubo error.
     * NO guarda claves de API ni datos del usuario (solo el texto del reporte ya depurado).
     */
    public function up(): void
    {
        Schema::create('ia_interacciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('incidencia_id')->nullable()->constrained('incidencias')->nullOnDelete();
            $t->string('origen', 12)->default('app')->index();   // app | evaluacion
            $t->string('caso', 30)->nullable();                   // id del caso del dataset (solo evaluación)
            $t->string('metodo', 20)->index();                    // reglas | gemini_texto | gemini_multimodal
            $t->string('modelo', 60)->nullable();
            $t->text('entrada');                                  // título + descripción, sin correos/teléfonos/DNI
            $t->boolean('con_imagen')->default(false);
            $t->longText('salida')->nullable();                   // respuesta del método (JSON)
            $t->string('categoria', 60)->nullable();
            $t->string('subcategoria', 60)->nullable();
            $t->string('prioridad', 10)->nullable();
            $t->unsignedTinyInteger('confianza')->nullable();
            $t->unsignedInteger('tokens_in')->nullable();
            $t->unsignedInteger('tokens_out')->nullable();
            $t->unsignedInteger('tiempo_ms');
            $t->boolean('exitosa')->default(true);
            $t->string('error', 255)->nullable();
            $t->timestamps();
            $t->index(['origen', 'metodo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ia_interacciones');
    }
};
