<?php

namespace App\Console\Commands;

use App\Mail\CotizacionPorVencer;
use App\Modules\Cotizaciones\Models\Cotizacion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RecordarVencimientoCotizaciones extends Command
{
    protected $signature = 'cotizaciones:recordar-vencimiento
                            {--dias=2 : Con cuántos días de anticipación se avisa}
                            {--simular : Solo muestra a quién se avisaría, sin enviar nada}';

    protected $description = 'Avisa por correo a los clientes cuya cotización está por vencer (una sola vez por vencimiento)';

    public function handle(): int
    {
        $dias = max(1, (int) $this->option('dias'));
        $simular = (bool) $this->option('simular');

        // Aprobadas, sin recibo ni factura activos, que vencen pronto, ya enviadas al cliente
        // y sobre las que todavía no se avisó para este vencimiento.
        $cotizaciones = Cotizacion::porVencer($dias)
            ->whereNotNull('fecha_envio')
            ->where(function ($q) {
                $q->whereNull('recordatorio_vencimiento')
                  ->orWhereColumn('recordatorio_vencimiento', '!=', 'fecha_vencimiento');
            })
            ->with('cliente.correos')
            ->orderBy('fecha_vencimiento')
            ->get();

        if ($cotizaciones->isEmpty()) {
            $this->info('No hay cotizaciones por vencer que avisar.');

            return self::SUCCESS;
        }

        $enviados = 0;
        $sinCorreo = 0;
        $fallidos = 0;

        foreach ($cotizaciones as $cotizacion) {
            $correos = $cotizacion->cliente->correos
                ->pluck('correo')
                ->filter(fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL))
                ->unique()
                ->values()
                ->all();

            if (empty($correos)) {
                $sinCorreo++;
                $this->warn("{$cotizacion->numero_completo}: el cliente no tiene un correo válido.");

                continue;
            }

            if ($simular) {
                $this->line("{$cotizacion->numero_completo} (vence {$cotizacion->fecha_vencimiento->format('d/m/Y H:i')}) → " . implode(', ', $correos));

                continue;
            }

            try {
                Mail::to($correos)->send(new CotizacionPorVencer($cotizacion));
            } catch (Throwable $e) {
                $fallidos++;
                Log::warning("Recordatorio de vencimiento: no se pudo enviar {$cotizacion->numero_completo}: " . $e->getMessage());
                $this->error("{$cotizacion->numero_completo}: no se pudo enviar ({$e->getMessage()}).");

                continue;
            }

            // Directo a la tabla: no es una modificación de la cotización (no debe auditarse ni cambiar su estado).
            DB::table('cotizaciones')
                ->where('id_cotizacion', $cotizacion->id_cotizacion)
                ->update(['recordatorio_vencimiento' => $cotizacion->fecha_vencimiento]);

            $enviados++;
            $this->info("{$cotizacion->numero_completo}: aviso enviado a " . implode(', ', $correos));
        }

        if ($simular) {
            $this->comment('Simulación: no se envió ningún correo.');
        } else {
            $this->line("Enviados: {$enviados} | Sin correo: {$sinCorreo} | Fallidos: {$fallidos}");
        }

        return $fallidos > 0 ? self::FAILURE : self::SUCCESS;
    }
}
