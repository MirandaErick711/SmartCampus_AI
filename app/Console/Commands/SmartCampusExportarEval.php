<?php

namespace App\Console\Commands;

use App\Models\IaInteraccion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Exporta los registros de evaluación (origen = 'evaluacion') de ia_interacciones a CSV
 * para calcular métricas reproducibles con evaluacion/calcular_metricas.py.
 */
class SmartCampusExportarEval extends Command
{
    protected $signature = 'smartcampus:exportar-eval
        {--salida=evaluacion/resultados_ia.csv : Ruta de salida del CSV}
        {--solo-exitosas : Exportar únicamente registros con exitosa = 1}';

    protected $description = 'Exporta ia_interacciones (origen = evaluacion) a evaluacion/resultados_ia.csv.';

    public function handle(): int
    {
        $salidaOpt = (string) $this->option('salida');
        $ruta = str_starts_with($salidaOpt, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $salidaOpt)
            ? $salidaOpt
            : base_path($salidaOpt);

        $query = IaInteraccion::query()
            ->where('origen', 'evaluacion')
            ->orderBy('id');

        if ((bool) $this->option('solo-exitosas')) {
            $query->where('exitosa', true);
        }

        $filas = $query->get([
            'id',
            'origen',
            'caso',
            'metodo',
            'modelo',
            'con_imagen',
            'categoria',
            'subcategoria',
            'prioridad',
            'confianza',
            'tokens_in',
            'tokens_out',
            'tiempo_ms',
            'exitosa',
            'error',
            'created_at',
        ]);

        File::ensureDirectoryExists(dirname($ruta));

        $fp = fopen($ruta, 'w');
        if ($fp === false) {
            $this->error("No se pudo abrir para escritura: {$ruta}");

            return self::FAILURE;
        }

        fputcsv($fp, [
            'id',
            'origen',
            'caso',
            'metodo',
            'modelo',
            'con_imagen',
            'categoria',
            'subcategoria',
            'prioridad',
            'confianza',
            'tokens_in',
            'tokens_out',
            'tiempo_ms',
            'exitosa',
            'error',
            'created_at',
        ], ',', '"', '\\');

        foreach ($filas as $fila) {
            fputcsv($fp, [
                $fila->id,
                $fila->origen,
                $fila->caso,
                $fila->metodo,
                $fila->modelo,
                $fila->con_imagen ? 1 : 0,
                $fila->categoria,
                $fila->subcategoria,
                $fila->prioridad,
                $fila->confianza,
                $fila->tokens_in,
                $fila->tokens_out,
                $fila->tiempo_ms,
                $fila->exitosa ? 1 : 0,
                $fila->error,
                optional($fila->created_at)->format('Y-m-d H:i:s'),
            ], ',', '"', '\\');
        }

        fclose($fp);

        if ($filas->isEmpty()) {
            $this->warn("No hay registros con origen = 'evaluacion' en ia_interacciones. Se creó el CSV vacío con cabeceras.");
        } else {
            $exitosas = $filas->where('exitosa', true)->count();
            $fallidas = $filas->count() - $exitosas;
            $this->info("Exportadas {$filas->count()} fila(s) ({$exitosas} exitosas, {$fallidas} fallidas) en: {$ruta}");
        }

        return self::SUCCESS;
    }
}
