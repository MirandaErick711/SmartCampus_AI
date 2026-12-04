<?php

namespace App\Services;

use App\Models\IaInteraccion;
use App\Support\Privacidad;
use Illuminate\Http\UploadedFile;

/**
 * Envuelve a cualquier clasificador y guarda cada llamada en ia_interacciones:
 * entrada depurada, salida, modelo, tiempo de procesamiento y errores. Nunca guarda la clave de API.
 */
class ClasificadorRegistrado implements ClasificadorIA
{
    private string $origen = 'app';
    private ?string $caso = null;

    public function __construct(private readonly ClasificadorIA $interno)
    {
    }

    /** Marca las siguientes llamadas (p. ej. 'evaluacion' + id del caso del dataset). */
    public function origen(string $origen, ?string $caso = null): static
    {
        $copia = clone $this;
        $copia->origen = $origen;
        $copia->caso = $caso;

        return $copia;
    }

    public function analizar(string $titulo, string $descripcion, bool $tieneImagen, string $pabellon = '', string $aula = '', string $area = '', ?UploadedFile $foto = null): array
    {
        $inicio = hrtime(true);
        $r = $this->interno->analizar($titulo, $descripcion, $tieneImagen, $pabellon, $aula, $area, $foto);
        $ms = (int) round((hrtime(true) - $inicio) / 1_000_000);

        $meta = $r['meta'] ?? [];
        $entrada = Privacidad::limpiar(trim($titulo . "\n" . $descripcion));
        $exitosa = (bool) ($meta['exitosa'] ?? true);

        try {
            $fila = IaInteraccion::create([
                'origen'       => $this->origen,
                'caso'         => $this->caso,
                'metodo'       => $meta['metodo'] ?? 'reglas',
                'modelo'       => $meta['modelo'] ?? null,
                'entrada'      => $entrada !== '' ? $entrada : '(solo imagen)',
                'con_imagen'   => $tieneImagen,
                'salida'       => $meta['salida_cruda'] ?? json_encode([
                    'categoria' => $r['categoria'], 'subcategoria' => $r['subcategoria'],
                    'prioridad' => $r['prioridad']->value, 'confianza' => $r['confianza'],
                ], JSON_UNESCAPED_UNICODE),
                // Si el servicio falló, el resultado es del respaldo: no se atribuye al método.
                'categoria'    => $exitosa ? $r['categoria'] : null,
                'subcategoria' => $exitosa ? $r['subcategoria'] : null,
                'prioridad'    => $exitosa ? $r['prioridad']->value : null,
                'confianza'    => $exitosa ? $r['confianza'] : null,
                'tokens_in'    => $meta['tokens_in'] ?? null,
                'tokens_out'   => $meta['tokens_out'] ?? null,
                'tiempo_ms'    => $ms,
                'exitosa'      => $exitosa,
                'error'        => $meta['error'] ?? null,
            ]);
            $r['interaccion_id'] = $fila->id;
        } catch (\Throwable $e) {
            report($e); // un fallo del registro no debe impedir reportar la incidencia
        }

        return $r;
    }
}
