<?php

namespace App\Mail;

use App\Modules\Cotizaciones\Models\Cotizacion;
use App\Modules\Empresa\Models\Empresa;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso al cliente de que su cotización está por vencer. */
class CotizacionPorVencer extends Mailable
{
    public Empresa $empresa;

    public function __construct(public Cotizacion $cotizacion)
    {
        $this->empresa = Empresa::datos();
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
