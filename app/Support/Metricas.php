<?php

namespace App\Support;

/** Métricas de clasificación multiclase: exactitud y precisión/exhaustividad/F1 con promedio macro. */
final class Metricas
{
    /**
     * @param  array<int,string>  $reales     clasificación de referencia (revisión humana)
     * @param  array<int,string>  $predichos  clasificación propuesta por el método
     * @return array{n:int,accuracy:float,precision_macro:float,recall_macro:float,f1_macro:float,por_clase:array}
     */
    public static function calcular(array $reales, array $predichos): array
    {
        $reales = array_values($reales);
        $predichos = array_values($predichos);
        $n = count($reales);
        if ($n === 0 || $n !== count($predichos)) {
            throw new \InvalidArgumentException('Se necesitan listas no vacías y del mismo tamaño.');
        }

        $clases = array_values(array_unique(array_merge($reales, $predichos)));
        sort($clases);
        $tp = $fp = $fn = array_fill_keys($clases, 0);

        $aciertos = 0;
        foreach ($reales as $i => $real) {
            if ($real === $predichos[$i]) {
                $aciertos++;
                $tp[$real]++;
            } else {
                $fn[$real]++;
                $fp[$predichos[$i]]++;
            }
        }

        $porClase = [];
        foreach ($clases as $c) {
            $p = ($tp[$c] + $fp[$c]) > 0 ? $tp[$c] / ($tp[$c] + $fp[$c]) : 0.0;
            $r = ($tp[$c] + $fn[$c]) > 0 ? $tp[$c] / ($tp[$c] + $fn[$c]) : 0.0;
            $porClase[$c] = [
                'precision' => $p,
                'recall'    => $r,
                'f1'        => ($p + $r) > 0 ? 2 * $p * $r / ($p + $r) : 0.0,
                'soporte'   => $tp[$c] + $fn[$c],
            ];
        }

        $media = fn (string $k) => array_sum(array_column($porClase, $k)) / count($porClase);

        return [
            'n'               => $n,
            'accuracy'        => $aciertos / $n,
            'precision_macro' => $media('precision'),
            'recall_macro'    => $media('recall'),
            'f1_macro'        => $media('f1'),
            'por_clase'       => $porClase,
        ];
    }
}
