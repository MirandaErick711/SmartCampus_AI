<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una llamada a un método de clasificación (reglas o IA), con su entrada, salida y tiempo. */
class IaInteraccion extends Model
{
    protected $table = 'ia_interacciones';

    // Solo lo escribe el servidor (ClasificadorRegistrado); no hay formularios que lo toquen.
    protected $fillable = [
        'incidencia_id', 'origen', 'caso', 'metodo', 'modelo', 'entrada', 'con_imagen', 'salida',
        'categoria', 'subcategoria', 'prioridad', 'confianza', 'tokens_in', 'tokens_out',
        'tiempo_ms', 'exitosa', 'error',
    ];

    protected function casts(): array
    {
        return ['con_imagen' => 'boolean', 'exitosa' => 'boolean'];
    }

    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(Incidencia::class, 'incidencia_id');
    }
}
