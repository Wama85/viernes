<?php

namespace App\Http\Requests\Auth;

use App\Support\RegistroSeguridad;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Fallos seguidos que se permiten antes del primer bloqueo (el bloqueo empieza en el tercero). */
    private const FALLOS_SIN_BLOQUEO = 2;

    /** Segundos de espera según el número de fallos seguidos; del último en adelante se repite el último valor. */
    private const ESPERAS = [3 => 30, 4 => 60, 5 => 120, 6 => 300, 7 => 900];

    /** Segundos sin intentos tras los cuales se olvidan los fallos (30 minutos). */
    private const OLVIDAR_FALLOS = 1800;

    /** Fallos máximos desde una misma IP (cualquier correo) en la ventana de abajo. */
    private const FALLOS_POR_IP = 20;
    private const VENTANA_IP = 600;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Intenta iniciar sesión.
     *
     * Bloqueo progresivo por correo + IP: los dos primeros fallos no bloquean; desde el tercero se espera
     * 30 s, luego 1 min, 2 min, 5 min y 15 min. Al entrar bien se borra el contador.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            $fallos = $this->registrarFallo();

            RegistroSeguridad::aviso('login_fallido', $this->contexto(['fallos_seguidos' => $fallos]));

            $espera = $this->esperaPara($fallos);

            if ($espera > 0) {
                Cache::put($this->claveBloqueo(), now()->timestamp + $espera, $espera);

                RegistroSeguridad::aviso('login_bloqueado', $this->contexto(['segundos' => $espera, 'fallos_seguidos' => $fallos]));

                throw ValidationException::withMessages(['email' => $this->mensajeEspera($espera)]);
            }

            $quedan = self::FALLOS_SIN_BLOQUEO + 1 - $fallos;

            throw ValidationException::withMessages([
                'email' => trans('auth.failed') . ($quedan === 1 ? ' Un intento más fallido y tendrás que esperar.' : ''),
            ]);
        }

        Cache::forget($this->claveFallos());
        Cache::forget($this->claveBloqueo());
    }

    /**
     * Corta el intento si hay un bloqueo vigente para este correo + IP, o si la IP acumuló demasiados fallos.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $hasta = (int) Cache::get($this->claveBloqueo(), 0);
        $restan = $hasta - now()->timestamp;

        if ($restan > 0) {
            RegistroSeguridad::aviso('login_rechazado_por_bloqueo', $this->contexto(['segundos_restantes' => $restan]));

            throw ValidationException::withMessages(['email' => $this->mensajeEspera($restan)]);
        }

        $claveIp = $this->claveIp();

        if (RateLimiter::tooManyAttempts($claveIp, self::FALLOS_POR_IP)) {
            event(new Lockout($this));

            $segundos = RateLimiter::availableIn($claveIp);

            RegistroSeguridad::aviso('login_bloqueado_por_ip', $this->contexto(['segundos' => $segundos]));

            throw ValidationException::withMessages(['email' => $this->mensajeEspera($segundos)]);
        }
    }

    /** Clave del bloqueo por correo + IP (la misma que usaba Breeze). */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->ip());
    }

    // ------------------------------------------------------------------ apoyo

    private function registrarFallo(): int
    {
        $clave = $this->claveFallos();
        $fallos = (int) Cache::get($clave, 0) + 1;

        Cache::put($clave, $fallos, self::OLVIDAR_FALLOS);
        RateLimiter::hit($this->claveIp(), self::VENTANA_IP);

        return $fallos;
    }

    /** Segundos de espera que corresponden a este número de fallos seguidos (0 si todavía no se bloquea). */
    private function esperaPara(int $fallos): int
    {
        if ($fallos <= self::FALLOS_SIN_BLOQUEO) {
            return 0;
        }

        return self::ESPERAS[$fallos] ?? max(self::ESPERAS);
    }

    private function mensajeEspera(int $segundos): string
    {
        if ($segundos >= 60) {
            $minutos = (int) ceil($segundos / 60);

            return "Demasiados intentos fallidos. Espera {$minutos} " . ($minutos === 1 ? 'minuto' : 'minutos') . ' antes de volver a intentar.';
        }

        return "Demasiados intentos fallidos. Espera {$segundos} segundos antes de volver a intentar.";
    }

    private function claveFallos(): string
    {
        return 'login:fallos:' . hash('sha256', $this->throttleKey());
    }

    private function claveBloqueo(): string
    {
        return 'login:bloqueo:' . hash('sha256', $this->throttleKey());
    }

    private function claveIp(): string
    {
        return 'login:ip:' . $this->ip();
    }

    private function contexto(array $extra = []): array
    {
        return array_merge([
            'email'      => Str::lower((string) $this->input('email')),
            'ip'         => $this->ip(),
            'user_agent' => Str::limit((string) $this->userAgent(), 120, ''),
        ], $extra);
    }
}
