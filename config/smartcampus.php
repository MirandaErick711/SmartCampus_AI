<?php

/*
|--------------------------------------------------------------------------
| SmartCampus AI · Configuración propia
|--------------------------------------------------------------------------
| Todo se puede cambiar desde el archivo .env (no hace falta tocar este archivo).
*/

return [

    // Administrador inicial (lo crea: php artisan db:seed). El correo DEBE ser real.
    'admin_email'  => env('SC_ADMIN_EMAIL'),
    'admin_nombre' => env('SC_ADMIN_NOMBRE', 'Administrador SmartCampus'),
    'admin_clave'  => env('SC_ADMIN_CLAVE', 'Admin2026*'),   // temporal: se obliga a cambiarla al entrar

    // Minutos de validez del enlace de confirmación de correo
    'verificacion_min' => (int) env('SC_VERIFICACION_MIN', 1440),

    // Minutos de validez de la invitación (nuevo usuario / nuevo administrador)
    'invitacion_min' => (int) env('SC_INVITACION_MIN', 4320),

    // Largo mínimo de contraseña (además exige letras y números)
    'clave_min' => 8,

    // Intentos fallidos de ingreso permitidos y minutos de bloqueo
    'login_max_intentos' => 5,
    'login_bloqueo_min'  => 15,

    // Dominios de correo permitidos, separados por coma. Vacío = cualquier correo.
    // Ejemplo: SC_DOMINIOS_CORREO=gmail.com,miuniversidad.edu.pe
    'dominios_correo' => array_values(array_filter(array_map(
        fn ($d) => strtolower(trim($d)),
        explode(',', (string) env('SC_DOMINIOS_CORREO', ''))
    ))),

    // Política de seguridad de contenido (CSP). Pon SC_CSP=false solo si necesitas depurar.
    'csp' => (bool) env('SC_CSP', true),

    // Clasificación asistida por IA. "reglas" = motor de palabras clave (no necesita internet ni clave).
    // "gemini" = Google Gemini (necesita IA_API_KEY). Si Gemini falla, el sistema usa las reglas como respaldo.
    'ia' => [
        'proveedor' => env('IA_PROVEEDOR', 'reglas'),
        'key'       => env('IA_API_KEY'),                              // solo en .env, nunca en el repositorio
        'modelo'    => env('IA_MODELO', 'gemini-flash-latest'),         // fija una versión concreta para la evaluación
        'timeout'   => (int) env('IA_TIMEOUT', 25),                    // segundos por intento
        // Si Google está saturado (503/429) se reintenta y luego se prueban estos modelos, en orden.
        'modelos_respaldo' => env('IA_MODELOS_RESPALDO', 'gemini-4-hydrogen,gemini-flash-lite-latest,gemini-flash-latest'),
        'tiempo_total' => (int) env('IA_TIEMPO_TOTAL', 40),              // segundos como máximo sumando reintentos
        // Nivel de razonamiento de Gemini 3 (MINIMAL, LOW, MEDIUM, HIGH). LOW: rápido y suficiente para clasificar.
        'razonamiento' => strtoupper((string) env('IA_RAZONAMIENTO', 'LOW')),
        // Lado mayor (px) al que se reduce la foto antes de enviarla: sube rápido y no excede el límite de la API.
        'imagen_px' => (int) env('IA_IMAGEN_PX', 1280),
        'max_confianza_imagen' => (int) env('IA_MAX_CONFIANZA_IMAGEN', 70), // tope cuando solo hay foto (menos confiable)
        'url'       => env('IA_URL', 'https://generativelanguage.googleapis.com/v1beta'),
    ],
];
