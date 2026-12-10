<?php

namespace App\Modules\Usuarios\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Usuarios\Models\Usuario;
use App\Support\RegistroSeguridad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    /** Envía al usuario a la pantalla de Google (siempre pregunta qué cuenta usar). */
    public function redirect()
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $proveedor */
        $proveedor = Socialite::driver('google');

        return $proveedor->with(['prompt' => 'select_account'])->redirect();
    }

    /** Google devuelve aquí. Solo entra quien ya está registrado con ese correo y está activo. */
    public function callback(Request $request)
    {
        // El usuario canceló o rechazó en la pantalla de Google.
        if ($request->has('error')) {
            return $this->rechazar('Se canceló el inicio de sesión con Google.', 'google_cancelado');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Google login: ' . $e->getMessage());

            return $this->rechazar('No se pudo iniciar sesión con Google. Inténtalo de nuevo.', 'google_error');
        }

        $correo = mb_strtolower(trim((string) $google->getEmail()));

        if ($correo === '') {
            return $this->rechazar('Google no entregó un correo electrónico.', 'google_error', ['motivo' => 'sin correo']);
        }

        // Google debe haber verificado ese correo.
        $datos = (array) ($google->user ?? []);
        $verificado = $datos['email_verified'] ?? $datos['verified_email'] ?? true;

        if (! filter_var($verificado, FILTER_VALIDATE_BOOLEAN)) {
            return $this->rechazar('Tu correo de Google no está verificado.', 'google_correo_no_verificado', ['email' => $correo]);
        }

        $usuario = Usuario::whereRaw('LOWER(email) = ?', [$correo])->first();

        if (! $usuario) {
            Log::notice("Google login rechazado: correo no registrado ({$correo}).");

            return $this->rechazar('Tu correo no está registrado en el sistema. Pide al administrador que te registre con tu correo de Gmail.', 'google_correo_no_registrado', ['email' => $correo]);
        }

        // Baja lógica: un usuario desactivado no puede entrar.
        if (! $this->estaActivo($usuario)) {
            return $this->rechazar('Tu usuario está desactivado. Contacta al administrador.', 'google_usuario_de_baja', ['email' => $correo, 'id_usuario' => $usuario->id_usuario]);
        }

        Auth::login($usuario);
        $request->session()->regenerate();

        RegistroSeguridad::info('google_login_exitoso', [
            'id_usuario' => $usuario->id_usuario,
            'email'      => $correo,
            'ip'         => $request->ip(),
        ]);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function estaActivo(Usuario $usuario): bool
    {
        return in_array($usuario->usuario_estado, [1, '1', true, 'ACTIVO', 'activo'], true);
    }

    private function rechazar(string $mensaje, string $evento = 'google_error', array $datos = [])
    {
        RegistroSeguridad::aviso($evento, $datos + ['ip' => request()->ip()]);

        return redirect()->route('login')->withErrors(['email' => $mensaje]);
    }
}
