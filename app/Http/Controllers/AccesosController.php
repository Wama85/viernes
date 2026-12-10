<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** Visor de los registros de seguridad (storage/logs/seguridad-AAAA-MM-DD.log). Solo administradores. */
class AccesosController extends Controller
{
    private const POR_PAGINA = 50;

    /** Si el archivo del día supera esto, solo se lee el final (lo más reciente). */
    private const MAX_BYTES = 3 * 1024 * 1024;

    /** Nombre legible y color de cada evento. Los que no estén aquí se muestran tal cual, en gris. */
    private const EVENTOS = [
        'login_exitoso'                => ['Inicio de sesión', 'verde'],
        'logout'                       => ['Cierre de sesión', 'gris'],
        'login_fallido'                => ['Intento fallido', 'amarillo'],
        'login_bloqueado'              => ['Bloqueo por intentos', 'rojo'],
        'login_rechazado_por_bloqueo'  => ['Intento durante un bloqueo', 'rojo'],
        'login_bloqueado_por_ip'       => ['Bloqueo de la IP', 'rojo'],
        'login_usuario_de_baja'        => ['Usuario dado de baja', 'rojo'],
        'google_login_exitoso'         => ['Inicio de sesión con Google', 'verde'],
        'google_cancelado'             => ['Google: cancelado', 'gris'],
        'google_error'                 => ['Google: error', 'amarillo'],
        'google_correo_no_registrado'  => ['Google: correo no registrado', 'rojo'],
        'google_correo_no_verificado'  => ['Google: correo sin verificar', 'amarillo'],
        'google_usuario_de_baja'       => ['Google: usuario de baja', 'rojo'],
        'recuperacion_solicitada'      => ['Recuperación: solicitada', 'gris'],
        'recuperacion_codigo_enviado'  => ['Recuperación: código enviado', 'gris'],
        'recuperacion_sin_cuenta'      => ['Recuperación: correo sin cuenta activa', 'amarillo'],
        'recuperacion_codigo_incorrecto' => ['Recuperación: código incorrecto', 'amarillo'],
        'recuperacion_codigo_vencido'  => ['Recuperación: código vencido', 'amarillo'],
        'recuperacion_intentos_agotados' => ['Recuperación: intentos agotados', 'rojo'],
        'recuperacion_codigo_verificado' => ['Recuperación: código verificado', 'verde'],
        'recuperacion_password_cambiada' => ['Contraseña cambiada', 'verde'],
        'recuperacion_cambio_rechazado' => ['Recuperación: cambio rechazado', 'rojo'],
    ];

    public function index(Request $request)
    {
        $dias = $this->diasDisponibles();

        $dia = (string) $request->query('fecha');
        if (! in_array($dia, $dias, true)) {
            $dia = $dias[0] ?? null;
        }

        $todos = $dia ? $this->leer($dia) : collect();

        $conteo = [
            'exitosos' => $todos->whereIn('evento', ['login_exitoso', 'google_login_exitoso'])->count(),
            'fallidos' => $todos->where('evento', 'login_fallido')->count(),
            'bloqueos' => $todos->whereIn('evento', ['login_bloqueado', 'login_bloqueado_por_ip', 'login_rechazado_por_bloqueo'])->count(),
            'total'    => $todos->count(),
        ];

        $tipos = $todos->pluck('evento')->unique()->sort()->values();

        $evento = (string) $request->query('evento');
        $buscar = mb_strtolower(trim((string) $request->query('q')));

        $filtrados = $todos
            ->when($evento !== '', fn ($c) => $c->where('evento', $evento))
            ->when($buscar !== '', fn ($c) => $c->filter(
                fn ($f) => str_contains(mb_strtolower($f['email'] . ' ' . $f['ip'] . ' ' . $f['detalle']), $buscar)
            ))
            ->values();

        $pagina = max(1, (int) $request->query('page', 1));

        $filas = new LengthAwarePaginator(
            $filtrados->forPage($pagina, self::POR_PAGINA)->values(),
            $filtrados->count(),
            self::POR_PAGINA,
            $pagina,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('accesos.index', [
            'dias'    => $dias,
            'dia'     => $dia,
            'filas'   => $filas,
            'tipos'   => $tipos,
            'eventos' => self::EVENTOS,
            'conteo'  => $conteo,
        ]);
    }

    /** Fechas con archivo de seguridad, la más reciente primero. */
    private function diasDisponibles(): array
    {
        $dias = [];

        foreach (glob(storage_path('logs/seguridad-*.log')) ?: [] as $ruta) {
            if (preg_match('/^seguridad-(\d{4}-\d{2}-\d{2})\.log$/', basename($ruta), $m)) {
                $dias[] = $m[1];
            }
        }

        rsort($dias);

        return $dias;
    }

    /** Lee un día (ya validado contra la lista de archivos existentes) y devuelve los eventos, el más reciente primero. */
    private function leer(string $dia): Collection
    {
        $ruta = storage_path("logs/seguridad-{$dia}.log");

        if (! is_file($ruta)) {
            return collect();
        }

        $tamano = filesize($ruta);
        $f = fopen($ruta, 'rb');

        if ($f === false) {
            return collect();
        }

        $recortado = $tamano > self::MAX_BYTES;

        if ($recortado) {
            fseek($f, -self::MAX_BYTES, SEEK_END);
            fgets($f); // descarta la línea cortada
        }

        $filas = [];

        while (($linea = fgets($f)) !== false) {
            if ($fila = $this->analizar($linea)) {
                $filas[] = $fila;
            }
        }

        fclose($f);

        return collect(array_reverse($filas));
    }

    /** [2026-12-09 22:47:01] ondemand.WARNING: login_fallido {"email":"..."} [] */
    private function analizar(string $linea): ?array
    {
        if (! preg_match('/^\[([^\]]+)\]\s+\S+?\.(\w+):\s+(\S+)\s*(.*)$/', trim($linea), $m)) {
            return null;
        }

        [, $hora, $nivel, $evento, $resto] = $m;

        $contexto = [];
        $ini = strpos($resto, '{');
        $fin = strrpos($resto, '}');

        if ($ini !== false && $fin !== false && $fin > $ini) {
            $contexto = json_decode(substr($resto, $ini, $fin - $ini + 1), true) ?: [];
        }

        $detalle = collect($contexto)
            ->except(['email', 'ip', 'user_agent'])
            ->map(fn ($v, $k) => $k . ': ' . (is_scalar($v) ? $v : json_encode($v)))
            ->implode(' · ');

        return [
            'hora'       => $hora,
            'nivel'      => strtolower($nivel),
            'evento'     => $evento,
            'email'      => (string) ($contexto['email'] ?? ''),
            'ip'         => (string) ($contexto['ip'] ?? ''),
            'user_agent' => (string) ($contexto['user_agent'] ?? ''),
            'detalle'    => $detalle,
        ];
    }
}
