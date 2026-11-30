<?php

namespace App\Support;

/** Quita datos personales del texto antes de enviarlo a un servicio externo o guardarlo en el registro de IA. */
final class Privacidad
{
    public static function limpiar(string $texto): string
    {
        $texto = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/u', '[correo]', $texto) ?? $texto;
        $texto = preg_replace('/(?<!\d)\d{10}(?!\d)/', '[codigo]', $texto) ?? $texto;                    // código institucional
        $texto = preg_replace('/(?<!\d)(?:\+?51[ -]?)?9\d{2}[ -]?\d{3}[ -]?\d{3}(?!\d)/', '[telefono]', $texto) ?? $texto;
        $texto = preg_replace('/(?<!\d)\d{8}(?!\d)/', '[dni]', $texto) ?? $texto;

        return $texto;
    }
}
