<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Ubicaciones reales de la Universidad Nacional del Santa (Campus I y Campus II).
 * La carga es idempotente: se puede ejecutar varias veces sin duplicar nada.
 * Los pabellones o ambientes que el administrador agregue desde "Ubicaciones" no se tocan.
 */
class UbicacionesUns
{
    /** Nombres antiguos de los datos de ejemplo => nombres reales. */
    private const CAMPUS_ANTIGUOS = ['Campus 1' => 'Campus I', 'Campus 2' => 'Campus II'];

    /**
     * Pabellones de ejemplo => [pabellón real, [ambiente de ejemplo => ambiente real]].
     * Las incidencias de prueba que usaban esos ambientes pasan al ambiente real equivalente.
     */
    private const EJEMPLOS = [
        'Pabellón de Sistemas' => ['Ingeniería de Sistemas e Informática', [
            'Aula 302' => 'Aula S03', 'Aula 201' => 'Aula S02', 'Laboratorio D' => 'Laboratorio de Hardware',
        ]],
        'Pabellón de Civil' => ['Ingeniería Civil', [
            'Aula C-201' => 'Aula CI01', 'Laboratorio de Estructuras' => 'Laboratorio de Estructura',
        ]],
        'Pabellón de Enfermería' => ['Facultad de Ciencias – Enfermería y Biología en Acuicultura', [
            'Laboratorio de Simulación' => 'Laboratorio de Simulación Clínica', 'Aula E-202' => 'Aula FC02',
        ]],
        'Pabellón de Agronomía' => ['Ingeniería Agrónoma', [
            'Laboratorio de Suelos' => 'Laboratorio de Suelos y Aguas', 'Aula AG-201' => 'Aula AR01',
        ]],
        'Pabellón de Derecho' => ['Derecho y Ciencias Políticas', [
            'Sala de Audiencias' => 'Sala de Simulación de Audiencias', 'Aula D-202' => 'Aula D02',
        ]],
    ];

    /** campus => pabellón => piso => [aulas[], laboratorios[], otros ambientes[]] */
    public static function datos(): array
    {
        $aulas = fn (string $p, int $desde, int $hasta) => array_map(fn ($n) => sprintf('Aula %s%02d', $p, $n), range($desde, $hasta));

        $pool = fn (string $b) => [
            1 => [$aulas($b, 1, 4), [], []],
            2 => [$aulas($b, 5, 8), [], []],
            3 => [$aulas($b, 9, 12), [], []],
            4 => [$aulas($b, 13, 16), [], []],
            5 => [$aulas($b, 17, 20), [], []],
        ];

        return [
            'Campus I' => [
                'Ingeniería de Sistemas e Informática' => [
                    1 => [$aulas('S', 1, 3), ['Laboratorio de Hardware'], []],
                    2 => [[], ['Laboratorio de Redes y Telecomunicaciones', 'Laboratorio de Electrónica', 'Laboratorio de Inteligencia Artificial y Robótica'], []],
                    3 => [[], ['Laboratorio de Desarrollo de Aplicaciones Informáticas I', 'Laboratorio de Desarrollo de Aplicaciones Informáticas II', 'Laboratorio de Desarrollo de Aplicaciones Informáticas III'], []],
                ],
                'Pool de Aulas – Bloque A' => $pool('A'),
                'Pool de Aulas – Bloque B' => $pool('B'),
                'CECOMP – Centro de Cómputo' => [
                    1 => [[], ['Laboratorio de Cómputo 01', 'Laboratorio de Cómputo 02', 'Laboratorio de Cómputo 03'], []],
                    2 => [[], ['Laboratorio de Cómputo 04', 'Laboratorio de Cómputo 05', 'Laboratorio de Cómputo 06'], []],
                    3 => [[], ['Laboratorio de Cómputo 07', 'Laboratorio de Cómputo 08', 'Laboratorio de Cómputo 09'], []],
                ],
                'CEIDUNS – Centro de Idiomas' => [
                    1 => [$aulas('ID', 1, 3), [], []],
                    2 => [$aulas('ID', 4, 6), [], []],
                    3 => [$aulas('ID', 7, 9), [], []],
                ],
                'Ingeniería Agroindustrial' => [
                    1 => [$aulas('AG', 1, 4), [], []],
                    2 => [[], ['Laboratorio de Operaciones Unitarias', 'Laboratorio de Análisis y Composición de Productos Agroindustriales', 'Laboratorio de Química General e Inorgánica', 'Laboratorio de Química Orgánica y Analítica'], []],
                    3 => [[], ['Laboratorio de Físico-Química', 'Laboratorio de Microbiología y Toxicología', 'Laboratorio de Investigación y Desarrollo de Productos Agroindustriales'], []],
                ],
                'Planta Piloto Agroindustrial / IITA' => [
                    1 => [[], ['Laboratorio de Control de Calidad', 'Laboratorio de Nutrición y Toxicología', 'Laboratorio de Bioprocesos Agroindustriales', 'Laboratorio de Desarrollo de Nuevos Productos'], []],
                ],
                'Ingeniería en Energía' => [
                    1 => [$aulas('EN', 1, 4), [], []],
                    2 => [[], ['Laboratorio de Termofluidos', 'Laboratorio de Turbomáquinas', 'Laboratorio de Electricidad y Máquinas Eléctricas', 'Laboratorio de Física I y II', 'Laboratorio de Física III y IV'], []],
                    3 => [[], ['Laboratorio de Procesos Térmicos y Refrigeración', 'Laboratorio de Energías Renovables', 'Laboratorio de Control de Procesos', 'Laboratorio de Simulación y Medio Ambiente / Sistemas Híbridos'], []],
                ],
                'Ingeniería Civil' => [
                    1 => [$aulas('CI', 1, 4), [], []],
                    2 => [[], ['Laboratorio de Hidráulica', 'Laboratorio de Mecánica de Suelos', 'Laboratorio de Ensayo de Materiales', 'Laboratorio de Estructura', 'Laboratorio de Topografía', 'Laboratorio de Geología y Arquitectura'], []],
                ],
                'Facultad de Ciencias – Enfermería y Biología en Acuicultura' => [
                    1 => [$aulas('FC', 1, 4), [], []],
                    2 => [[], ['Laboratorio de Acuicultura', 'Laboratorio de Prácticas Básicas de Enfermería', 'Laboratorio de Enfermería en Salud del Adulto'], []],
                    3 => [[], ['Laboratorio de Genética, Fisiología y Reproducción', 'Laboratorio de Simulación Clínica'], []],
                ],
                'Facultad de Educación y Humanidades' => [
                    1 => [$aulas('ED', 1, 4), [], []],
                    2 => [[], [], ['Sala de Prácticas Pedagógicas', 'Taller de Radio y Producción Audiovisual']],
                    3 => [[], [], ['Taller de Redacción y Multimedia', 'Sala de Seminarios']],
                ],
            ],
            'Campus II' => [
                'Derecho y Ciencias Políticas' => [
                    1 => [$aulas('D', 1, 4), [], ['Aula Magna']],
                    2 => [[], [], ['Sala de Simulación de Audiencias']],
                    3 => [[], [], ['Consultorio Jurídico / Sala de Debate']],
                ],
                'Ingeniería Mecánica' => [
                    1 => [$aulas('MC', 1, 4), [], []],
                    2 => [[], ['Taller y Laboratorio de Ingeniería Mecánica', 'Laboratorio de Materiales y Manufactura'], []],
                    3 => [[], ['Laboratorio de Termofluidos y Máquinas Térmicas', 'Laboratorio de Diseño Asistido por Computadora (CAD/CAM)'], []],
                ],
                'Ingeniería Agrónoma' => [
                    1 => [$aulas('AR', 1, 4), [], []],
                    2 => [[], ['Laboratorio de Suelos y Aguas', 'Laboratorio de Sanidad Vegetal y Entomología'], []],
                    3 => [[], ['Laboratorio de Fitotecnia y Cultivos'], []],
                ],
                'Medicina Humana' => [
                    1 => [$aulas('MH', 1, 4), [], []],
                    2 => [[], ['Laboratorio de Anatomía', 'Área de Disección y Preservación', 'Laboratorio de Fisiología'], []],
                    3 => [[], ['Laboratorio de Histología y Embriología', 'Laboratorio de Simulación Médica y Semiología'], []],
                ],
                'Biotecnología' => [
                    1 => [$aulas('BT', 1, 4), [], []],
                    2 => [[], ['Laboratorio de Biología Molecular', 'Laboratorio de Genética, Fisiología y Reproducción'], []],
                    3 => [[], ['Laboratorio de Bioprocesos y Cultivo Celular'], []],
                ],
            ],
        ];
    }

    public static function cargar(): void
    {
        DB::transaction(function () {
            $ahora = now();

            foreach (self::CAMPUS_ANTIGUOS as $viejo => $nuevo) {
                if (! DB::table('campus')->where('nombre', $nuevo)->exists()) {
                    DB::table('campus')->where('nombre', $viejo)->update(['nombre' => $nuevo, 'updated_at' => $ahora]);
                }
            }

            // Los pabellones de ejemplo toman el nombre real (conservan su id y sus incidencias).
            foreach (self::EJEMPLOS as $viejo => [$nuevo]) {
                $pab = DB::table('pabellones')->where('nombre', $viejo)->first();
                if ($pab && ! DB::table('pabellones')->where('campus_id', $pab->campus_id)->where('nombre', $nuevo)->exists()) {
                    DB::table('pabellones')->where('id', $pab->id)->update(['nombre' => $nuevo, 'updated_at' => $ahora]);
                }
            }

            foreach (self::datos() as $nombreCampus => $pabellones) {
                $campusId = self::idDe('campus', ['nombre' => $nombreCampus], [], $ahora);
                foreach ($pabellones as $nombrePab => $pisos) {
                    $pabId = self::idDe('pabellones', ['campus_id' => $campusId, 'nombre' => $nombrePab], ['pisos' => max(array_keys($pisos))], $ahora);
                    DB::table('pabellones')->where('id', $pabId)->where('pisos', '<', max(array_keys($pisos)))->update(['pisos' => max(array_keys($pisos))]);
                    foreach ($pisos as $piso => [$aulas, $labs, $otros]) {
                        foreach ([['aula', $aulas], ['laboratorio', $labs], ['otro', $otros]] as [$tipo, $lista]) {
                            foreach ($lista as $nombre) {
                                $t = $nombre === 'Aula Magna' ? 'area_comun' : $tipo;
                                self::idDe('ubicaciones', ['pabellon_id' => $pabId, 'piso' => $piso, 'nombre' => $nombre], ['tipo' => $t], $ahora);
                            }
                        }
                    }
                }
            }

            // Ambientes de ejemplo: sus incidencias pasan al ambiente real y el de ejemplo se elimina.
            foreach (self::EJEMPLOS as [$nombrePab, $mapa]) {
                $pabIds = DB::table('pabellones')->where('nombre', $nombrePab)->pluck('id');
                foreach ($mapa as $viejo => $nuevo) {
                    foreach ($pabIds as $pabId) {
                        $destino = DB::table('ubicaciones')->where('pabellon_id', $pabId)->where('nombre', $nuevo)->value('id');
                        foreach (DB::table('ubicaciones')->where('pabellon_id', $pabId)->where('nombre', $viejo)->pluck('id') as $origen) {
                            if ($destino) {
                                DB::table('incidencias')->where('ubicacion_id', $origen)->update(['ubicacion_id' => $destino]);
                            }
                            if (! DB::table('incidencias')->where('ubicacion_id', $origen)->exists()) {
                                DB::table('ubicaciones')->where('id', $origen)->delete();
                            }
                        }
                    }
                }
            }
        });
    }

    private static function idDe(string $tabla, array $clave, array $extra, $ahora): int
    {
        $id = DB::table($tabla)->where($clave)->value('id');
        if ($id) {
            return (int) $id;
        }
        $fila = $clave + $extra;
        if ($tabla !== 'areas') {
            $fila += ['created_at' => $ahora, 'updated_at' => $ahora];
        }
        return (int) DB::table($tabla)->insertGetId($fila);
    }

    /** Total de ambientes que define la carga (para pruebas). */
    public static function totalAmbientes(): int
    {
        $n = 0;
        foreach (self::datos() as $pabs) {
            foreach ($pabs as $pisos) {
                foreach ($pisos as [$a, $l, $o]) {
                    $n += count($a) + count($l) + count($o);
                }
            }
        }
        return $n;
    }
}
