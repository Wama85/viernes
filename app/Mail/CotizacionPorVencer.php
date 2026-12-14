<?php

namespace App\Mail;

use App\Modules\Cotizaciones\Models\Cotizacion;
use App\Modules\Empresa\Models\Empresa;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** Aviso al cliente de que su cotización está por vencer. */
class CotizacionPorVencer extends Mailable
{
    public Empresa $empresa;

    /** Días que el enlace sigue funcionando después de que vence la cotización. */
    private const DIAS_ENLACE_TRAS_VENCER = 7;

    /** Enlace al PDF de la cotización (firmado). */
    public string $enlace;

    public function __construct(public Cotizacion $cotizacion)
    {
        $this->empresa = Empresa::datos();

        $this->cotizacion->loadMissing(['cliente', 'detalles']);

        $this->enlace = URL::temporarySignedRoute(
            'cotizaciones.documento',
            $this->cotizacion->fecha_vencimiento->copy()->addDays(self::DIAS_ENLACE_TRAS_VENCER),
            ['cotizacion' => $this->cotizacion]
        );
    }

    public function envelope(): Envelope
    {
        $respuesta = filter_var($this->empresa->correo, FILTER_VALIDATE_EMAIL)
            ? [new Address($this->empresa->correo, (string) $this->empresa->nombre_empresa)]
            : [];

        return new Envelope(
            subject: 'Su cotización ' . $this->cotizacion->numero_completo . ' está por vencer - ' . config('app.name'),
            replyTo: $respuesta,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.cotizacion-por-vencer');
    }
}
