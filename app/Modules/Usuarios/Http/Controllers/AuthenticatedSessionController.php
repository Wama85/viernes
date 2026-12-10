<?php

namespace App\Modules\Usuarios\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\RegistroSeguridad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $usuario = Auth::user();

        if ($usuario->usuario_estado == 0) {
            RegistroSeguridad::aviso('login_usuario_de_baja', [
                'id_usuario' => $usuario->id_usuario,
                'email'      => $usuario->email,
                'ip'         => $request->ip(),
            ]);

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Tu cuenta ha sido dada de baja. Contacta al administrador.',
            ]);
        }

        $request->session()->regenerate();

        RegistroSeguridad::info('login_exitoso', [
            'id_usuario' => $usuario->id_usuario,
            'email'      => $usuario->email,
            'ip'         => $request->ip(),
            'metodo'     => 'correo',
        ]);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario) {
            RegistroSeguridad::info('logout', [
                'id_usuario' => $usuario->id_usuario,
                'email'      => $usuario->email,
                'ip'         => $request->ip(),
            ]);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
