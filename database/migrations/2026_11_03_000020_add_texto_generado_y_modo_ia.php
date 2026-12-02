<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidencias', function (Blueprint $t){
            $t->boolean('texto_generado_ia')->default(false)->after('descripcion');  // título/descripción redactados por la IA
        });

        Schema::table('analisis_ia', function (Blueprint $t) {
            $t->string('modo', 12)->default('texto')->after('explicacion');           // texto | texto_imagen | imagen
        });
    }

    public function down(): void
    {
        Schema::table('analisis_ia', fn (Blueprint $t) => $t->dropColumn('modo'));
        Schema::table('incidencias', fn (Blueprint $t) => $t->dropColumn('texto_generado_ia'));
    }
    
};