<?php

namespace App\Http\Controllers;

use App\Modules\Cotizaciones\Models\Cotizacion;
use App\Modules\Facturas\Models\Factura;
use App\Modules\Productos\Models\Producto;
use App\Modules\Recibos\Models\Recibo;
use App\Modules\Sin\Models\SinCufd;
use App\Modules\Sin\Models\SinCuis;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

class DashboardController extends Controller
{
    /** Días de anticipación del aviso de vencimiento. */
    private const DIAS_AVISO = 2;

    /** Días hacia atrás que se muestran las vencidas sin recibo ni factura. */
    private const DIAS_VENCIDAS = 7;

    /** Si un producto no tiene stock mínimo, se avisa cuando le quedan este número de unidades o menos. */
    private const UMBRAL_STOCK = 5;

    /** Productos que se listan en el panel de stock. */
    private const FILAS_STOCK = 8;

    /** Horas antes del vencimiento del CUFD en que se avisa. */
    private const HORAS_AVISO_CUFD = 3;

    /** Días antes del vencimiento del CUIS en que se avisa. */
    private const DIAS_AVISO_CUIS = 15;

    public function __invoke(Request $request)
    {
        $usuario = $request->user();
        $esAdmin = (int) $usuario->id_rol === 1;
        $inicioMes = now()->startOfMonth();

        // El vendedor solo ve lo suyo; el administrador ve todo
        $cotizaciones = Cotizacion::query()
            ->when(! $esAdmin, fn ($q) => $q->where('id_usuario', $usuario->id_usuario));

        $recibos = Recibo::query()
            ->when(! $esAdmin, function ($q) use ($usuario) {
                $q->whereHas('cotizacion', fn ($c) => $c->where('id_usuario', $usuario->id_usuario));
            });

        $facturas = Factura::query()
            ->when(! $esAdmin, function ($q) use ($usuario) {
                $q->whereHas('cotizacion', fn ($c) => $c->where('id_usuario', $usuario->id_usuario));
            });

        $porVencer = (clone $cotizaciones)->porVencer(self::DIAS_AVISO);
        $vencidas = (clone $cotizaciones)->vencidasRecientes(self::DIAS_VENCIDAS);

        $tarjetas = [
            'del_mes' => (clone $cotizaciones)
                ->where('fecha_emision', '>=', $inicioMes)
                ->count(),

            // Aprobadas y vigentes que todavía no se enviaron al cliente
            'por_enviar' => (clone $cotizaciones)
                ->where('estado', Cotizacion::APROBADA)
                ->whereNull('fecha_envio')
                ->where('fecha_vencimiento', '>', now())
                ->count(),

            // Aprobadas, sin recibo ni factura, que vencen pronto
            'por_vencer' => (clone $porVencer)->count(),

            // Recibos aprobados en el mes
            'recibos_mes' => (float) (clone $recibos)
                ->where('estado', Recibo::APROBADO)
                ->where('fecha_emision', '>=', $inicioMes)
                ->sum('monto'),

            // Facturas aprobadas en el mes (las anuladas y las rechazadas por el SIN no cuentan)
            'facturas_mes' => (float) (clone $facturas)
                ->where('estado', Factura::APROBADA)
                ->where(fn ($q) => $q->whereNull('estado_sin')->orWhere('estado_sin', '!=', Factura::SIN_RECHAZADA))
                ->where('fecha_emision', '>=', $inicioMes)
                ->sum('monto_total'),
        ];

        // Un ítem va en un recibo o en una factura, nunca en ambos: la suma no duplica importes.
        $tarjetas['total_mes'] = round($tarjetas['recibos_mes'] + $tarjetas['facturas_mes'], 2);

        $recordatorios = [
            'dias_aviso'    => self::DIAS_AVISO,
            'dias_vencidas' => self::DIAS_VENCIDAS,
            'por_vencer'    => [
                'total' => (clone $porVencer)->count(),
                'lista' => (clone $porVencer)->with(['cliente', 'creador'])
                    ->orderBy('fecha_vencimiento')->limit(8)->get(),
            ],
            'vencidas'      => [
                'total' => (clone $vencidas)->count(),
                'lista' => (clone $vencidas)->with(['cliente', 'creador'])
                    ->orderByDesc('fecha_vencimiento')->limit(8)->get(),
            ],
        ];

        // Stock: agotados, en/bajo su mínimo, o con poco (si no tiene mínimo definido se usa UMBRAL_STOCK)
        $productosAlerta = Producto::query()
            ->where('producto_estado', 1)
            ->where('controla_stock', true)
            ->whereRaw('stock <= CASE WHEN stock_minimo > 0 THEN stock_minimo ELSE ? END', [self::UMBRAL_STOCK]);

        $stockAlertas = [
            'umbral' => self::UMBRAL_STOCK,
            'total'  => (clone $productosAlerta)->count(),
            'lista'  => (clone $productosAlerta)->orderBy('stock')->orderBy('descripcion_producto')->limit(self::FILAS_STOCK)->get(),
            'filas'  => self::FILAS_STOCK,
        ];

        $pendientes = null;

        if ($esAdmin) {
            $pendientes = [
                'cotizaciones' => [
                    'total' => Cotizacion::where('estado', Cotizacion::PENDIENTE)->count(),
                    'lista' => Cotizacion::with('cliente')
                        ->where('estado', Cotizacion::PENDIENTE)
                        ->orderByDesc('id_cotizacion')->limit(5)->get(),
                ],
                'recibos' => [
                    'total' => Recibo::where('estado', Recibo::PENDIENTE)->count(),
                    'lista' => Recibo::with('cotizacion.cliente')
                        ->where('estado', Recibo::PENDIENTE)
                        ->orderByDesc('id_recibo')->limit(5)->get(),
                ],
                'facturas' => [
                    'total' => Factura::where('estado', Factura::PENDIENTE)->count(),
                    'lista' => Factura::where('estado', Factura::PENDIENTE)
                        ->orderByDesc('id_factura')->limit(5)->get(),
                ],
            ];
        }

        $sin = $esAdmin ? $this->estadoSin() : null;

        return view('dashboard', compact('tarjetas', 'pendientes', 'esAdmin', 'stockAlertas', 'recordatorios', 'sin'));
    }

    /** Vigencia del CUIS y del CUFD por punto de venta (para que el administrador vea que se renovaron). */
    private function estadoSin(): ?array
    {
        try {
            $ambiente = (int) config('sin.ambiente');
            $sucursal = (int) config('sin.sucursal');

            $puntos = collect([(int) config('sin.punto_venta')])
                ->merge(SinCuis::where('codigo_ambiente', $ambiente)->where('codigo_sucursal', $sucursal)->pluck('codigo_punto_venta'))
                ->merge(SinCufd::where('codigo_ambiente', $ambiente)->where('codigo_sucursal', $sucursal)->pluck('codigo_punto_venta'))
                ->map(fn ($p) => (int) $p)->unique()->sort()->values();

            $ultimo = fn (string $modelo, int $pv) => $modelo::where('codigo_ambiente', $ambiente)
                ->where('codigo_sucursal', $sucursal)
                ->where('codigo_punto_venta', $pv)
                ->where('vigente', true)
                ->orderByDesc('fecha_vigencia')
                ->first();

            $filas = $puntos->map(fn (int $pv) => [
                'punto_venta' => $pv,
                'cuis'        => $this->vigencia($ultimo(SinCuis::class, $pv)?->fecha_vigencia, now()->addDays(self::DIAS_AVISO_CUIS)),
                'cufd'        => $this->vigencia($ultimo(SinCufd::class, $pv)?->fecha_vigencia, now()->addHours(self::HORAS_AVISO_CUFD)),
            ])->all();

            return [
                'ambiente' => $ambiente === 1 ? 'Producción' : 'Pruebas',
                'filas'    => $filas,
            ];
        } catch (Throwable $e) {
            return null;
        }
    }

    /** @return array{estado: string, hasta: ?string, relativo: ?string} estado: ok | por_vencer | vencido | falta */
    private function vigencia(?Carbon $hasta, Carbon $limiteAviso): array
    {
        if (! $hasta) {
            return ['estado' => 'falta', 'hasta' => null, 'relativo' => null];
        }

        $estado = $hasta->lte(now()) ? 'vencido' : ($hasta->lte($limiteAviso) ? 'por_vencer' : 'ok');

        return [
            'estado'   => $estado,
            'hasta'    => $hasta->format('d/m/Y H:i'),
            'relativo' => $hasta->diffForHumans(),
        ];
    }
}