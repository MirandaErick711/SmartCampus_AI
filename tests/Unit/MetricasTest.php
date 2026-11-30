<?php

namespace Tests\Unit;

use App\Support\Metricas;
use PHPUnit\Framework\TestCase;

class MetricasTest extends TestCase
{
    public function test_prediccion_perfecta(): void
    {
        $m = Metricas::calcular(['A', 'B', 'A'], ['A', 'B', 'A']);

        $this->assertEqualsWithDelta(1.0, $m['accuracy'], 0.0001);
        $this->assertEqualsWithDelta(1.0, $m['f1_macro'], 0.0001);
    }

    public function test_calcula_macro_a_mano(): void
    {
        // A: tp1 fp0 fn1 -> P=1, R=0.5, F1=0.6667 | B: tp2 fp1 fn0 -> P=0.6667, R=1, F1=0.8
        $m = Metricas::calcular(['A', 'A', 'B', 'B'], ['A', 'B', 'B', 'B']);

        $this->assertSame(4, $m['n']);
        $this->assertEqualsWithDelta(0.75, $m['accuracy'], 0.0001);
        $this->assertEqualsWithDelta(0.8333, $m['precision_macro'], 0.0001);
        $this->assertEqualsWithDelta(0.75, $m['recall_macro'], 0.0001);
        $this->assertEqualsWithDelta(0.7333, $m['f1_macro'], 0.0001);
        $this->assertSame(2, $m['por_clase']['A']['soporte']);
    }

    public function test_una_clase_predicha_pero_inexistente_baja_el_macro(): void
    {
        $m = Metricas::calcular(['A', 'A'], ['A', 'C']);

        $this->assertEqualsWithDelta(0.5, $m['accuracy'], 0.0001);
        $this->assertEqualsWithDelta(0.3333, $m['f1_macro'], 0.0001); // A: 0.6667, C: 0
    }

    public function test_listas_vacias_o_de_distinto_tamano_fallan(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Metricas::calcular(['A'], []);
    }
}
