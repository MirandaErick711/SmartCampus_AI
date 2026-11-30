<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * Contrato de cualquier método que clasifique una incidencia (reglas, Gemini, otro modelo).
 * Así el resto del sistema no depende de cuál se use.
 */
interface ClasificadorIA
{
    /**
     * @return array{categoria:string,subcategoria:string,prioridad:\App\Enums\Prioridad,confianza:int,hits:array,objetos:array,explicacion:array,meta?:array,interaccion_id?:int}
     */
    public function analizar(
        string $titulo,
        string $descripcion,
        bool $tieneImagen,
        string $pabellon = '',
        string $aula = '',
        string $area = '',
        ?UploadedFile $foto = null,
    ): array;
}
