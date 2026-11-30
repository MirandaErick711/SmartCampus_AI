<?php

namespace Tests\Unit;

use App\Support\Privacidad;
use PHPUnit\Framework\TestCase;

class PrivacidadTest extends TestCase
{
    public function test_oculta_correo_telefono_dni_y_codigo(): void
    {
        $t = Privacidad::limpiar('Escribir a juan.perez@gmail.com o al 987 654 321. DNI 12345678, código 0202414001.');

        $this->assertStringNotContainsString('juan.perez', $t);
        $this->assertStringNotContainsString('987', $t);
        $this->assertStringNotContainsString('12345678', $t);
        $this->assertStringNotContainsString('0202414001', $t);
        $this->assertStringContainsString('[correo]', $t);
        $this->assertStringContainsString('[telefono]', $t);
        $this->assertStringContainsString('[dni]', $t);
        $this->assertStringContainsString('[codigo]', $t);
    }

    public function test_no_toca_un_reporte_normal(): void
    {
        $texto = 'El proyector del aula 302 no enciende desde el lunes.';

        $this->assertSame($texto, Privacidad::limpiar($texto));
    }
}
