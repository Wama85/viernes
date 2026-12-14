<!DOCTYPE html>
<html lang="es">
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:8px;overflow:hidden;">
        <tr>
            <td style="background:#0c3082;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:bold;">
                {{ config('app.name') }}
            </td>
        </tr>
        <tr>
            <td style="padding:24px;font-size:14px;line-height:1.6;">
                <p>Estimado(a) <strong>{{ $cotizacion->cliente->razon_social }}</strong>:</p>

                <p>Le recordamos que la cotización <strong>{{ $cotizacion->numero_completo }}</strong> está por vencer. Estos son los trabajos que incluye:</p>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;font-size:13px;border-collapse:collapse;">
                    <tr style="background:#f3f4f6;">
                        <td style="padding:6px 8px;color:#6b7280;">Detalle</td>
                        <td style="padding:6px 8px;color:#6b7280;text-align:center;">Cant.</td>
                        <td style="padding:6px 8px;color:#6b7280;text-align:right;">Subtotal</td>
                    </tr>
                    @foreach ($cotizacion->detalles as $d)
                        <tr>
                            <td style="padding:6px 8px;border-bottom:1px solid #e5e7eb;">
                                {{ $d->descripcion }}
                                @if (filled($d->descripcion_adicional))
                                    <div style="font-size:12px;color:#6b7280;">{{ $d->descripcion_adicional }}</div>
                                @endif
                            </td>
                            <td style="padding:6px 8px;border-bottom:1px solid #e5e7eb;text-align:center;">{{ rtrim(rtrim(number_format((float) $d->cantidad, 2, '.', ''), '0'), '.') }}</td>
                            <td style="padding:6px 8px;border-bottom:1px solid #e5e7eb;text-align:right;white-space:nowrap;">Bs {{ number_format($d->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="2" style="padding:8px;text-align:right;color:#6b7280;">Total</td>
                        <td style="padding:8px;text-align:right;white-space:nowrap;"><strong>Bs {{ number_format($cotizacion->total, 2) }}</strong></td>
                    </tr>
                </table>

                <p style="margin:0 0 16px;">Válida hasta: <strong>{{ $cotizacion->fecha_vencimiento->format('d/m/Y H:i') }}</strong></p>

                <p style="margin:20px 0;text-align:center;">
                    <a href="{{ $enlace }}" style="display:inline-block;background:#0c3082;color:#ffffff;text-decoration:none;padding:10px 20px;border-radius:6px;font-weight:bold;">Ver la cotización (PDF)</a>
                </p>

                <p>Si ya no requiere el servicio, puede ignorar este mensaje.</p>

                <p>Si desea continuar, por favor contáctese con nosotros
                    @if (filled($empresa->telefonos)) al <strong>{{ $empresa->telefonos }}</strong>@endif
                    @if (filled($empresa->telefonos) && filled($empresa->correo)) o @endif
                    @if (filled($empresa->correo)) escríbanos a <strong>{{ $empresa->correo }}</strong>@endif
                    @if (blank($empresa->telefonos) && blank($empresa->correo)) respondiendo a este correo @endif
                    antes de esa fecha.</p>

                <p style="margin-top:24px;">Saludos cordiales,<br><strong>{{ filled($empresa->nombre_empresa) ? $empresa->nombre_empresa : config('app.name') }}</strong></p>
            </td>
        </tr>
    </table>
</body>
</html>
