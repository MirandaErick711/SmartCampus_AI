<?php

namespace App\Console\Commands;

use App\Services\ClasificadorGemini;
use App\Services\ClasificadorRegistrado;
use App\Services\MotorIA;
use App\Support\Metricas;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

/**
 * Compara los métodos de clasificación sobre el dataset de casos de referencia.
 *   php artisan ia:evaluar                                   (reglas + gemini_texto)
 *   php artisan ia:evaluar --metodos=reglas,gemini_texto,gemini_multimodal,gemini_imagen --pausa=6
 * Cada llamada queda en ia_interacciones (origen=evaluacion). Los resultados son preliminares.
 */
class EvaluarIa extends Command
{
    protected $signature = 'ia:evaluar
        {--archivo=database/evaluacion/casos_sinteticos.csv : CSV de casos}
        {--metodos=reglas,gemini_texto : reglas, gemini_texto, gemini_multimodal, gemini_imagen}
        {--limite=0 : usar solo los primeros N casos (0 = todos)}
        {--pausa=4 : segundos entre llamadas a Gemini (cuota gratuita)}';

    protected $description = 'Compara reglas vs Gemini (texto, texto+imagen, solo imagen): accuracy, precisión, recall y F1 macro.';

    public function handle(): int
    {
        $ruta = base_path((string) $this->option('archivo'));
        if (! is_file($ruta)) {
            $this->error("No existe el archivo: {$ruta}");

            return self::FAILURE;
        }

        $metodos = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('metodos')))));
        $usaGemini = (bool) array_filter($metodos, fn ($m) => str_starts_with($m, 'gemini'));
        if ($usaGemini && blank(config('smartcampus.ia.key'))) {
            $this->error('Falta IA_API_KEY en el .env para evaluar con Gemini.');

            return self::FAILURE;
        }

        $casos = $this->leer($ruta);
        if ((int) $this->option('limite') > 0) {
            $casos = array_slice($casos, 0, (int) $this->option('limite'));
        }

        $this->info('Modelo: ' . config('smartcampus.ia.modelo') . ' · casos: ' . count($casos));

        $reglas = new ClasificadorRegistrado(app(MotorIA::class));
        $gemini = new ClasificadorRegistrado(app(ClasificadorGemini::class));
        $pausa = max(0, (int) $this->option('pausa'));

        $resumen = [];
        $detalle = [];

        foreach ($metodos as $metodo) {
            if (! in_array($metodo, ['reglas', 'gemini_texto', 'gemini_multimodal', 'gemini_imagen'], true)) {
                $this->warn("Método desconocido: {$metodo}");
                continue;
            }

            $refCat = $prCat = $refPri = $prPri = [];
            $tiempos = [];
            $fallidos = 0;

            foreach ($casos as $c) {
                $foto = null;
                if (in_array($metodo, ['gemini_multimodal', 'gemini_imagen'], true)) {
                    if ($c['imagen'] === '') {
                        continue; // solo casos con imagen pertinente (mismos casos para (c) y (d))
                    }
                    $archivo = storage_path('app/evaluacion/imagenes/' . basename($c['imagen']));
                    if (! is_file($archivo)) {
                        $this->warn("{$c['id']}: no se encontró la imagen {$c['imagen']}");
                        continue;
                    }
                    $foto = new UploadedFile($archivo, basename($archivo), (string) mime_content_type($archivo), null, true);
                }

                $clasificador = ($metodo === 'reglas' ? $reglas : $gemini)->origen('evaluacion', $c['id']);

                $inicio = hrtime(true);
                // gemini_imagen: la IA recibe SOLO la foto (sin título ni descripción)
                $soloImagen = $metodo === 'gemini_imagen';
                $r = $clasificador->analizar($soloImagen ? '' : $c['titulo'], $soloImagen ? '' : $c['descripcion'], $foto !== null, '', '', '', $foto);
                $seg = (hrtime(true) - $inicio) / 1_000_000_000;

                if (! ($r['meta']['exitosa'] ?? true)) {
                    $fallidos++; // respuesta de respaldo: no se atribuye al método evaluado
                    $this->warn("{$c['id']}: falló ({$r['meta']['error']})");
                } else {
                    $refCat[] = $c['categoria'];
                    $prCat[] = $r['categoria'];
                    $refPri[] = $c['prioridad'];
                    $prPri[] = $r['prioridad']->value;
                    $tiempos[] = $seg;
                    $detalle[] = [$metodo, $c['id'], $c['categoria'], $r['categoria'], $c['prioridad'], $r['prioridad']->value, round($seg, 3)];
                }

                if ($metodo !== 'reglas' && $pausa > 0) {
                    sleep($pausa);
                }
            }

            if (! $refCat) {
                $this->warn("{$metodo}: sin resultados para calcular métricas.");
                continue;
            }

            $mc = Metricas::calcular($refCat, $prCat);
            $mp = Metricas::calcular($refPri, $prPri);
            $resumen[] = [
                $metodo, $mc['n'], $fallidos,
                $this->pct($mc['accuracy']), $this->pct($mc['precision_macro']), $this->pct($mc['recall_macro']), $this->pct($mc['f1_macro']),
                $this->pct($mp['accuracy']), $this->pct($mp['precision_macro']), $this->pct($mp['recall_macro']), $this->pct($mp['f1_macro']),
                number_format(array_sum($tiempos) / count($tiempos), 3),
            ];
        }

        $this->newLine();
        $this->table(
            ['Método', 'Casos', 'Fallidos', 'Cat Acc', 'Cat P', 'Cat R', 'Cat F1', 'Pri Acc', 'Pri P', 'Pri R', 'Pri F1', 'Seg/caso'],
            $resumen
        );
        $this->comment('Resultados PRELIMINARES sobre casos sintéticos; no generalizar a incidencias reales.');

        $salida = storage_path('app/evaluacion/resultados_' . now()->format('Ymd_His') . '.csv');
        File::ensureDirectoryExists(dirname($salida));
        $f = fopen($salida, 'w');
        fputcsv($f, ['metodo', 'caso', 'categoria_ref', 'categoria_pred', 'prioridad_ref', 'prioridad_pred', 'segundos'], ',', '"', '\\');
        foreach ($detalle as $fila) {
            fputcsv($f, $fila, ',', '"', '\\');
        }
        fclose($f);
        $this->info('Detalle por caso: ' . $salida);

        return self::SUCCESS;
    }

    /** @return array<int,array{id:string,titulo:string,descripcion:string,categoria:string,prioridad:string,imagen:string}> */
    private function leer(string $ruta): array
    {
        $f = fopen($ruta, 'r');
        $cabecera = fgetcsv($f, 0, ',', '"', '\\');
        $casos = [];
        while (($fila = fgetcsv($f, 0, ',', '"', '\\')) !== false) {
            if (count($fila) === count($cabecera)) {
                $casos[] = array_combine($cabecera, $fila);
            }
        }
        fclose($f);

        return $casos;
    }

    private function pct(float $v): string
    {
        return number_format($v * 100, 1) . '%';
    }
}
