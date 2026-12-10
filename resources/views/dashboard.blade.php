<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Panel</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Hola, {{ auth()->user()->nombre }}</p>
            </div>

            <div class="flex gap-2">
                @if (Route::has('cotizaciones.create'))
                    <a href="{{ route('cotizaciones.create') }}"
                       class="rounded-md bg-[#0c3082] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0a2668]">
                        + Nueva cotización
                    </a>
                @endif
                @if (Route::has('clientes.create'))
                    <a href="{{ route('clientes.create') }}"
                       class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                        + Nuevo cliente
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

            {{-- Indicadores --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Cotizaciones del mes</p>
                    <p class="mt-2 text-3xl font-bold text-[#0c3082] dark:text-blue-300">{{ $tarjetas['del_mes'] }}</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Por enviar al cliente</p>
                    <p class="mt-2 text-3xl font-bold text-[#0c3082] dark:text-blue-300">{{ $tarjetas['por_enviar'] }}</p>
                    <p class="mt-1 text-xs text-gray-400">Aprobadas y vigentes</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Vencen en {{ $recordatorios['dias_aviso'] }} días</p>
                    <p class="mt-2 text-3xl font-bold {{ $tarjetas['por_vencer'] > 0 ? 'text-red-600' : 'text-[#0c3082] dark:text-blue-300' }}">{{ $tarjetas['por_vencer'] }}</p>
                    <p class="mt-1 text-xs text-gray-400">Aprobadas sin recibo ni factura</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Ingresos aprobados del mes</p>
                    <p class="mt-2 text-3xl font-bold text-[#0c3082] dark:text-blue-300">Bs {{ number_format($tarjetas['total_mes'], 2) }}</p>
                    <dl class="mt-2 space-y-0.5 text-xs text-gray-500 dark:text-gray-400">
                        <div class="flex justify-between gap-4">
                            <dt>Recibos</dt>
                            <dd class="font-medium text-gray-700 dark:text-gray-300">Bs {{ number_format($tarjetas['recibos_mes'], 2) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt>Facturas</dt>
                            <dd class="font-medium text-gray-700 dark:text-gray-300">Bs {{ number_format($tarjetas['facturas_mes'], 2) }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {{-- Conexión con el SIN (solo administrador) --}}
            @if ($esAdmin && $sin)
                @php
                    $estilos = [
                        'ok'         => ['bg-green-100 text-green-800', 'Vigente'],
                        'por_vencer' => ['bg-yellow-200 text-yellow-900', 'Por vencer'],
                        'vencido'    => ['bg-red-100 text-red-800', 'Vencido'],
                        'falta'      => ['bg-red-100 text-red-800', 'No hay'],
                    ];
                @endphp
                <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-800 dark:text-gray-100">Conexión con el SIN</h3>
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $sin['ambiente'] === 'Producción' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">{{ $sin['ambiente'] }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm text-gray-700 dark:text-gray-300">
                            <thead class="text-left text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="py-2 pr-4">Punto de venta</th>
                                    <th class="py-2 pr-4">CUIS</th>
                                    <th class="py-2">CUFD</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach ($sin['filas'] as $fila)
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">{{ $fila['punto_venta'] }}</td>
                                        @foreach (['cuis', 'cufd'] as $clave)
                                            @php [$clase, $texto] = $estilos[$fila[$clave]['estado']]; @endphp
                                            <td class="py-2 {{ $clave === 'cuis' ? 'pr-4' : '' }}">
                                                <span class="rounded px-2 py-0.5 text-xs font-semibold {{ $clase }}">{{ $texto }}</span>
                                                @if ($fila[$clave]['hasta'])
                                                    <span class="ml-1 text-xs text-gray-500">hasta {{ $fila[$clave]['hasta'] }} ({{ $fila[$clave]['relativo'] }})</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-xs text-gray-400">El CUFD se renueva cada día con el cron; si aparece vencido no se puede facturar.</p>
                </div>
            @endif

            {{-- Recordatorios de vencimiento --}}
            @if ($recordatorios['por_vencer']['total'] > 0 || $recordatorios['vencidas']['total'] > 0)
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                    {{-- Por vencer --}}
                    <div class="rounded-lg border border-yellow-300 bg-yellow-50 p-5 dark:border-yellow-700 dark:bg-gray-800">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="font-semibold text-yellow-900 dark:text-yellow-200">Cotizaciones por vencer</h3>
                            <span class="rounded-full bg-yellow-200 px-2 py-0.5 text-xs font-semibold text-yellow-900">{{ $recordatorios['por_vencer']['total'] }}</span>
                        </div>
                        <ul class="divide-y divide-yellow-200 text-sm dark:divide-gray-700">
                            @forelse ($recordatorios['por_vencer']['lista'] as $c)
                                <li class="py-2">
                                    <a href="{{ route('cotizaciones.show', $c) }}" class="font-medium text-[#0c3082] hover:underline dark:text-blue-300">{{ $c->numero_completo }}</a>
                                    <span class="text-gray-600 dark:text-gray-400">· {{ $c->cliente->razon_social }}</span>
                                    @unless ($c->fueEnviada())
                                        <span class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-xs font-semibold text-red-800">Sin enviar</span>
                                    @endunless
                                    <div class="text-xs text-gray-500">
                                        Vence: {{ $c->fecha_vencimiento->format('d/m/Y H:i') }}
                                        @if ($esAdmin) · {{ $c->creador->nombre ?? '—' }} @endif
                                    </div>
                                </li>
                            @empty
                                <li class="py-2 text-gray-500">Ninguna por vencer.</li>
                            @endforelse
                        </ul>
                        @if ($recordatorios['por_vencer']['total'] > 8)
                            <p class="mt-2 text-xs text-gray-500">y {{ $recordatorios['por_vencer']['total'] - 8 }} más…</p>
                        @endif
                    </div>

                    {{-- Vencidas sin recibo ni factura --}}
                    <div class="rounded-lg border border-red-300 bg-red-50 p-5 dark:border-red-700 dark:bg-gray-800">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="font-semibold text-red-900 dark:text-red-200">
                                Vencieron en los últimos {{ $recordatorios['dias_vencidas'] }} días
                            </h3>
                            <span class="rounded-full bg-red-200 px-2 py-0.5 text-xs font-semibold text-red-900">{{ $recordatorios['vencidas']['total'] }}</span>
                        </div>
                        <ul class="divide-y divide-red-200 text-sm dark:divide-gray-700">
                            @forelse ($recordatorios['vencidas']['lista'] as $c)
                                <li class="py-2">
                                    <a href="{{ route('cotizaciones.show', $c) }}" class="font-medium text-[#0c3082] hover:underline dark:text-blue-300">{{ $c->numero_completo }}</a>
                                    <span class="text-gray-600 dark:text-gray-400">· {{ $c->cliente->razon_social }}</span>
                                    <div class="text-xs text-gray-500">
                                        Venció: {{ $c->fecha_vencimiento->format('d/m/Y H:i') }}
                                        @if ($esAdmin) · {{ $c->creador->nombre ?? '—' }} @endif
                                    </div>
                                </li>
                            @empty
                                <li class="py-2 text-gray-500">Ninguna.</li>
                            @endforelse
                        </ul>
                        @if ($recordatorios['vencidas']['total'] > 8)
                            <p class="mt-2 text-xs text-gray-500">y {{ $recordatorios['vencidas']['total'] - 8 }} más…</p>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Stock por terminar (siempre visible) --}}
            <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Stock por terminar</h3>
                    @if ($stockAlertas['total'] > 0)
                        <span class="rounded-full bg-yellow-200 px-2 py-0.5 text-xs font-semibold text-yellow-900">{{ $stockAlertas['total'] }}</span>
                    @endif
                </div>

                @if ($stockAlertas['total'] > 0)
                    <ul class="grid grid-cols-1 gap-x-6 gap-y-1 text-sm md:grid-cols-2">
                        @foreach ($stockAlertas['lista'] as $p)
                            <li class="flex items-center justify-between gap-3 text-gray-700 dark:text-gray-300">
                                <span class="truncate">
                                    @if ($esAdmin)
                                        <a href="{{ route('productos.movimientos', $p) }}" class="hover:underline">{{ $p->descripcion_producto }}</a>
                                    @else
                                        {{ $p->descripcion_producto }}
                                    @endif
                                </span>
                                @if ($p->estaAgotado())
                                    <span class="rounded bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Agotado</span>
                                @else
                                    <span class="rounded bg-yellow-200 px-2 py-0.5 text-xs font-semibold text-yellow-900"
                                          title="Mínimo: {{ rtrim(rtrim(number_format((float) $p->stock_minimo, 2, '.', ''), '0'), '.') ?: 'sin definir' }}">{{ rtrim(rtrim(number_format((float) $p->stock, 2, '.', ''), '0'), '.') }} disp.</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($stockAlertas['total'] > $stockAlertas['filas'])
                        <p class="mt-2 text-xs text-gray-500">y {{ $stockAlertas['total'] - $stockAlertas['filas'] }} más…</p>
                    @endif
                    <p class="mt-3 text-xs text-gray-400">
                        Se avisa cuando el stock llega a su mínimo; a los productos sin mínimo, cuando quedan {{ $stockAlertas['umbral'] }} o menos.
                    </p>
                @else
                    <p class="text-sm text-gray-500">Ningún producto está por terminarse. Todo el stock está en orden.</p>
                @endif
            </div>

            {{-- Pendientes de aprobación (solo administrador) --}}
            @if ($esAdmin)
                <div>
                    <h3 class="mb-3 text-lg font-semibold text-gray-800 dark:text-gray-200">Pendientes de aprobación</h3>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

                        {{-- Cotizaciones --}}
                        <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                            <div class="mb-3 flex items-center justify-between">
                                <h4 class="font-semibold text-gray-800 dark:text-gray-100">Cotizaciones</h4>
                                <span class="rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-semibold text-yellow-800">{{ $pendientes['cotizaciones']['total'] }}</span>
                            </div>
                            <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                                @forelse ($pendientes['cotizaciones']['lista'] as $c)
                                    <li class="py-2">
                                        <a href="{{ route('cotizaciones.show', $c) }}" class="font-medium text-[#0c3082] hover:underline dark:text-blue-300">{{ $c->numero_completo }}</a>
                                        <span class="text-gray-500 dark:text-gray-400">· {{ $c->cliente->razon_social }}</span>
                                        <div class="text-xs text-gray-400">Bs {{ number_format($c->total, 2) }} · {{ $c->fecha_emision->format('d/m H:i') }}</div>
                                    </li>
                                @empty
                                    <li class="py-2 text-gray-400">Sin pendientes.</li>
                                @endforelse
                            </ul>
                        </div>

                        {{-- Recibos --}}
                        <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                            <div class="mb-3 flex items-center justify-between">
                                <h4 class="font-semibold text-gray-800 dark:text-gray-100">Recibos</h4>
                                <span class="rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-semibold text-yellow-800">{{ $pendientes['recibos']['total'] }}</span>
                            </div>
                            <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                                @forelse ($pendientes['recibos']['lista'] as $r)
                                    <li class="py-2">
                                        <a href="{{ route('recibos.show', $r) }}" class="font-medium text-[#0c3082] hover:underline dark:text-blue-300">{{ $r->numero_completo }}</a>
                                        <span class="text-gray-500 dark:text-gray-400">· {{ $r->cotizacion->cliente->razon_social }}</span>
                                        <div class="text-xs text-gray-400">Bs {{ number_format($r->monto, 2) }} · {{ $r->fecha_emision->format('d/m H:i') }}</div>
                                    </li>
                                @empty
                                    <li class="py-2 text-gray-400">Sin pendientes.</li>
                                @endforelse
                            </ul>
                        </div>

                        {{-- Facturas --}}
                        <div class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                            <div class="mb-3 flex items-center justify-between">
                                <h4 class="font-semibold text-gray-800 dark:text-gray-100">Facturas</h4>
                                <span class="rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-semibold text-yellow-800">{{ $pendientes['facturas']['total'] }}</span>
                            </div>
                            <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                                @forelse ($pendientes['facturas']['lista'] as $f)
                                    <li class="py-2">
                                        <a href="{{ route('facturas.show', $f) }}" class="font-medium text-[#0c3082] hover:underline dark:text-blue-300">Factura #{{ $f->id_factura }}</a>
                                        <span class="text-gray-500 dark:text-gray-400">· {{ $f->cliente_razon_social }}</span>
                                        <div class="text-xs text-gray-400">Bs {{ number_format($f->monto_total, 2) }} · {{ $f->fecha_emision->format('d/m H:i') }}</div>
                                    </li>
                                @empty
                                    <li class="py-2 text-gray-400">Sin pendientes.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
