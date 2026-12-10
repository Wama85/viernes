<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Registro de eventos de seguridad (inicios de sesión, bloqueos, cierres de sesión...).
 * Se guarda aparte del log general, en storage/logs/seguridad-AAAA-MM-DD.log, con rotación diaria.
 * Nunca se registran contraseñas.
 */
class RegistroSeguridad
{
    /** Días que se conservan los archivos. */
    private const DIAS = 90;

    public static function info(string $evento, array $datos = []): void
    {
        self::escribir('info', $evento, $datos);
    }

    public static function aviso(string $evento, array $datos = []): void
    {
        self::escribir('warning', $evento, $datos);
    }

    private static function escribir(string $nivel, string $evento, array $datos): void
    {
        try {
            Log::build([
                'driver' => 'daily',
                'path'   => storage_path('logs/seguridad.log'),
                'level'  => 'debug',
                'days'   => self::DIAS,
            ])->{$nivel}($evento, $datos);
        } catch (Throwable $e) {
            // Un fallo al escribir el registro nunca debe impedir que la persona entre o salga.
        }
    }
}
