<?php

namespace App\Console\Commands;

use App\Services\ClasificadorGemini;
use App\Services\ClasificadorRegistrado;
use App\Services\MotorIA;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;

/**
 * Ejecuta una evaluación reproducible contra el dataset en evaluacion/dataset_prueba.csv
 * y persiste cada llamada real en la tabla ia_interacciones (origen = 'evaluacion').
 *
 * Ejemplos:
 *   php artisan smartcampus:evaluar-ia --modalidad=reglas
 *   php artisan smartcampus:evaluar-ia --modalidad=texto --limite=3 --pausa=2
 *   php artisan smartcampus:evaluar-ia --modalidad=multimodal --pausa=4
 *   php artisan smartcampus:evaluar-ia --modalidad=imagen --pausa=4
 */
class SmartCampusEvaluarIa extends Command
{
    private const MODALIDADES = ['reglas', 'texto', 'imagen', 'multimodal'];

    protected $signature = 'smartcampus:evaluar-ia
        {--archivo=evaluacion/dataset_prueba.csv : Ruta relativa o absoluta del CSV de evaluación}
        {--modalidad=texto : Modalidad a ejecutar (reglas, texto, imagen, multimodal)}
        {--limite=0 : Cantidad máxima de casos a evaluar (0 = todos)}
        {--pausa=2 : Segundos de espera entre llamadas a Gemini para evitar rate limit/503}';

    protected $description = 'Evalúa casos reales contra ClasificadorGemini o MotorIA y los registra en ia_interacciones.';

    public function handle(): int
    {
        $modalidad = strtolower(trim((string) $this->option('modalidad')));
        if (! in_array($modalidad, self::MODALIDADES, true)) {
            $this->error('Modalidad inválida. Usa: ' . implode(', ', self::MODALIDADES));

            return self::FAILURE;
        }

        $ruta = $this->resolverRutaArchivo((string) $this->option('archivo'));
        if ($ruta === null || ! is_file($ruta)) {
            $this->error('No se encontró el archivo de dataset: ' . (string) $this->option('archivo'));

            return self::FAILURE;
        }

        $usaGemini = $modalidad !== 'reglas';
        if ($usaGemini && blank(config('smartcampus.ia.key'))) {
            $this->error('Falta configurar IA_API_KEY en el archivo .env para ejecutar modalidades con Gemini.');

            return self::FAILURE;
        }

        $casos = $this->leerCsv($ruta);
        if ($casos === []) {
            $this->error('El archivo CSV no contiene casos válidos.');

            return self::FAILURE;
        }

        $limite = max(0, (int) $this->option('limite'));
        if ($limite > 0) {
            $casos = array_slice($casos, 0, $limite);
        }

        $pausa = max(0, (int) $this->option('pausa'));
        $modelo = $usaGemini ? (string) config('smartcampus.ia.modelo') : 'reglas (local)';

        $this->info("Modalidad: {$modalidad} | Modelo: {$modelo} | Casos seleccionados: " . count($casos) . " | Pausa: {$pausa}s");
        $this->comment('Nota: en modalidad solo imagen, ia_interacciones.confianza guarda el valor post-procesado');
        $this->comment('con el tope max_confianza_imagen = ' . (int) config('smartcampus.ia.max_confianza_imagen', 70) . ' (la confianza cruda queda en salida JSON).');

        // ClasificadorRegistrado persiste en ia_interacciones:
        // origen, caso, metodo, modelo, categoria, subcategoria, prioridad,
        // confianza (post-procesada; en modo 'imagen' limitada por smartcampus.ia.max_confianza_imagen = 70),
        // tokens_in, tokens_out, tiempo_ms, exitosa y error.
        $base = $usaGemini
            ? new ClasificadorRegistrado(app(ClasificadorGemini::class))
            : new ClasificadorRegistrado(app(MotorIA::class));

        $exitosos = 0;
        $fallidos = 0;
        $omitidos = 0;
        $tiemposMs = [];
        $total = count($casos);

        foreach ($casos as $indice => $fila) {
            $casoId = trim((string) ($fila['caso'] ?? $fila['id'] ?? ''));
            $descripcion = trim((string) ($fila['descripcion'] ?? ''));
            $rutaImagen = trim((string) ($fila['ruta_imagen'] ?? $fila['imagen'] ?? ''));

            if ($casoId === '') {
                $omitidos++;
                continue;
            }

            $foto = null;
            if (in_array($modalidad, ['imagen', 'multimodal'], true)) {
                $archivoImagen = $this->resolverRutaImagen($rutaImagen);
                if ($archivoImagen === null) {
                    $omitidos++;
                    $this->warn("[{$casoId}] Omitido: no se encontró imagen válida ('{$rutaImagen}').");
                    continue;
                }
                $mime = (string) (mime_content_type($archivoImagen) ?: 'application/octet-stream');
                $foto = new UploadedFile($archivoImagen, basename($archivoImagen), $mime, null, true);
            }

            $clasificador = $base->origen('evaluacion', $casoId);
            $soloImagen = $modalidad === 'imagen';
            $tieneImagen = $foto !== null;

            $inicio = hrtime(true);
            try {
                // Para 'texto' y 'reglas' se envía solo la descripción.
                // Para 'imagen' se envía texto vacío para forzar metodo = 'gemini_imagen'.
                // Para 'multimodal' se envía descripción + foto para forzar metodo = 'gemini_multimodal'.
                $resultado = $clasificador->analizar(
                    '',
                    $soloImagen ? '' : $descripcion,
                    $tieneImagen,
                    '',
                    '',
                    '',
                    $foto
                );
                $tiempoMs = (int) round((hrtime(true) - $inicio) / 1_000_000);
                $tiemposMs[] = $tiempoMs;

                $meta = $resultado['meta'] ?? [];
                $ok = (bool) ($meta['exitosa'] ?? true);

                if ($ok) {
                    $exitosos++;
                    $this->line(sprintf(
                        '[%s] OK · cat=%s | sub=%s | pri=%s | conf=%s | %dms',
                        $casoId,
                        $resultado['categoria'],
                        $resultado['subcategoria'] !== '' ? $resultado['subcategoria'] : '—',
                        $resultado['prioridad']->value,
                        $resultado['confianza'],
                        $tiempoMs
                    ));
                } else {
                    $fallidos++;
                    $error = (string) ($meta['error'] ?? 'Error desconocido');
                    $this->warn("[{$casoId}] FALLO · {$error} ({$tiempoMs}ms)");

                    if ($usaGemini && $indice < $total - 1 && $this->esErrorTemporal($error)) {
                        $esperaExtra = max(2, $pausa * 2);
                        $this->comment("  -> Error temporal/cuota detectado; esperando {$esperaExtra}s antes de continuar...");
                        sleep($esperaExtra);
                        continue;
                    }
                }
            } catch (\Throwable $e) {
                $tiempoMs = (int) round((hrtime(true) - $inicio) / 1_000_000);
                $fallidos++;
                $this->error("[{$casoId}] EXCEPCIÓN · " . class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 180));
            }

            if ($usaGemini && $pausa > 0 && $indice < $total - 1) {
                sleep($pausa);
            }
        }

        $promMs = $tiemposMs !== [] ? number_format(array_sum($tiemposMs) / count($tiemposMs), 1) : '—';
        $minMs = $tiemposMs !== [] ? (string) min($tiemposMs) : '—';
        $maxMs = $tiemposMs !== [] ? (string) max($tiemposMs) : '—';

        $this->newLine();
        $this->table(
            ['Modalidad', 'Exitosos', 'Fallidos', 'Omitidos', 'Prom. ms', 'Mín. ms', 'Máx. ms'],
            [[$modalidad, $exitosos, $fallidos, $omitidos, $promMs, $minMs, $maxMs]]
        );
        $this->comment('Datos guardados en ia_interacciones con origen = "evaluacion". Dataset sintético.');

        return self::SUCCESS;
    }

    /** @return array<int,array<string,string>> */
    private function leerCsv(string $ruta): array
    {
        $handle = fopen($ruta, 'r');
        if ($handle === false) {
            return [];
        }

        $cabecera = fgetcsv($handle, 0, ',', '"', '\\');
        if (! is_array($cabecera)) {
            fclose($handle);

            return [];
        }

        // Quitar posible BOM UTF-8 en la primera columna.
        $cabecera[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cabecera[0]);
        $cabecera = array_map(fn ($col) => trim((string) $col), $cabecera);

        $filas = [];
        while (($valores = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            if (count($valores) === count($cabecera)) {
                $filas[] = array_combine($cabecera, array_map(fn ($v) => (string) $v, $valores));
            }
        }
        fclose($handle);

        return $filas;
    }

    private function resolverRutaArchivo(string $archivo): ?string
    {
        if ($archivo === '') {
            return null;
        }
        if (is_file($archivo)) {
            return $archivo;
        }
        $relativa = base_path($archivo);

        return is_file($relativa) ? $relativa : null;
    }

    private function resolverRutaImagen(string $rutaImagen): ?string
    {
        if ($rutaImagen === '') {
            return null;
        }

        $candidatos = [
            $rutaImagen,
            base_path($rutaImagen),
            base_path('evaluacion/' . ltrim($rutaImagen, '/\\')),
            storage_path('app/evaluacion/imagenes/' . basename($rutaImagen)),
        ];

        foreach ($candidatos as $candidato) {
            if (is_file($candidato)) {
                return $candidato;
            }
        }

        return null;
    }

    private function esErrorTemporal(string $error): bool
    {
        $upper = strtoupper($error);

        return str_contains($upper, '503')
            || str_contains($upper, '429')
            || str_contains($upper, 'RESOURCE_EXHAUSTED')
            || str_contains($upper, 'UNAVAILABLE')
            || str_contains($upper, 'TIMEOUT')
            || str_contains($upper, 'TIMED OUT');
    }
}
