<?php

namespace App\Modules\Cotizaciones\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cotizaciones\Models\Cotizacion;
use App\Modules\Cotizaciones\Services\CotizacionPdfService;
use Illuminate\Http\Request;

class CotizacionPdfController extends Controller
{
    public function __construct(private CotizacionPdfService $pdf)
    {
    }

    /** PDF para el personal (requiere iniciar sesión). */
    public function __invoke(Request $request, Cotizacion $cotizacion)
    {
        $usuario = $request->user();

        abort_unless(
            (int) $usuario->id_rol === 1 || $cotizacion->id_usuario === $usuario->id_usuario,
            403
        );

        if (! in_array($cotizacion->estado, [Cotizacion::APROBADA, Cotizacion::FACTURADA])) {
            return back()->with('error', 'El PDF solo está disponible para cotizaciones aprobadas.');
        }

        return $this->pdf->generar($cotizacion)->stream($cotizacion->numero_completo . '.pdf');
    }

    /**
     * PDF para el cliente: se abre con el enlace firmado que va en el mensaje de WhatsApp o en el correo.
     *
     * Acepta los dos formatos de enlace:
     *  - número (enlaces viejos, ya enviados a los clientes);
     *  - código ULID (enlaces nuevos).
     * Cuando los enlaces viejos ya hayan vencido, se puede quitar la rama del número.
     */
    public function publico(string $enlace)
    {
        $cotizacion = Cotizacion::query()
            ->when(
                ctype_digit($enlace),
                fn ($q) => $q->where('id_cotizacion', $enlace),
                fn ($q) => $q->where('ulid', $enlace)
            )
            ->firstOrFail();

        abort_unless(
            in_array($cotizacion->estado, [Cotizacion::APROBADA, Cotizacion::FACTURADA]),
            404
        );

        return $this->pdf->generar($cotizacion)->stream($cotizacion->numero_completo . '.pdf');
    }
}
