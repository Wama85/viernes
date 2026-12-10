<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Registro de accesos
        </h2>
    </x-slot>

    @php
        $colores = [
            'verde'    => 'bg-green-100 text-green-800',
            'amarillo' => 'bg-yellow-100 text-yellow-800',
            'rojo'     => 'bg-red-100 text-red-800',
            'gris'     => 'bg-gray-200 text-gray-700',
        ];
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            <p class="text-sm text-gray-600 dark:text-gray-400">
                Inicios y cierres de sesión, intentos fallidos, bloqueos, recuperación de contraseña y acceso con Google.
                Se conserva un archivo por día durante 90 días. Nunca se guardan contraseñas.
            </p>

            @if ($dia === null)
                <div class="p-4 rounded bg-yellow-100 text-yellow-800 text-sm">
                    Todavía no hay registros. Aparecerán en cuanto alguien inicie sesión.
                </div>
            @else
                {{-- Resumen del día --}}
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    <div class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
                        <p class="text-xs text-gray-500">Eventos del día</p>
                        <p class="mt-1 text-2xl font-bold text-[#0c3082] dark:text-blue-300">{{ $conteo['total'] }}</p>
                    </div>
                    <div class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
                        <p class="text-xs text-gray-500">Inicios de sesión</p>
                        <p class="mt-1 text-2xl font-bold text-green-700">{{ $conteo['exitosos'] }}</p>
                    </div>
                    <div class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
                        <p class="text-xs text-gray-500">Intentos fallidos</p>
                        <p class="mt-1 text-2xl font-bold {{ $conteo['fallidos'] > 0 ? 'text-yellow-600' : 'text-gray-700 dark:text-gray-300' }}">{{ $conteo['fallidos'] }}</p>
                    </div>
                    <div class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
                        <p class="text-xs text-gray-500">Bloqueos</p>
                        <p class="mt-1 text-2xl font-bold {{ $conteo['bloqueos'] > 0 ? 'text-red-600' : 'text-gray-700 dark:text-gray-300' }}">{{ $conteo['bloqueos'] }}</p>
                    </div>
                </div>

                {{-- Filtros --}}
                <form method="GET" action="{{ route('accesos.index') }}" class="flex flex-wrap gap-3">
                    <select name="fecha" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        @foreach ($dias as $d)
                            <option value="{{ $d }}" @selected($d === $dia)>{{ \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') }}</option>
                        @endforeach
                    </select>
                    <select name="evento" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Todos los eventos</option>
                        @foreach ($tipos as $t)
                            <option value="{{ $t }}" @selected(request('evento') === $t)>{{ $eventos[$t][0] ?? $t }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Correo o IP"
                           class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <button type="submit" class="px-4 py-2 bg-gray-700 text-white rounded-md">Filtrar</button>
                    <a href="{{ route('accesos.index') }}" class="px-4 py-2 text-gray-600 dark:text-gray-400">Limpiar</a>
                </form>

                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg overflow-x-auto">
                    <table class="min-w-full text-sm text-gray-700 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700 text-left">
                            <tr>
                                <th class="px-4 py-3">Hora</th>
                                <th class="px-4 py-3">Evento</th>
                                <th class="px-4 py-3">Correo</th>
                                <th class="px-4 py-3">IP</th>
                                <th class="px-4 py-3">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($filas as $fila)
                                @php
                                    [$etiqueta, $color] = $eventos[$fila['evento']] ?? [$fila['evento'], 'gris'];
                                @endphp
                                <tr class="border-t dark:border-gray-700 align-top">
                                    <td class="px-4 py-2 whitespace-nowrap">{{ \Illuminate\Support\Str::after($fila['hora'], ' ') }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">
                                        <span class="rounded px-2 py-0.5 text-xs font-semibold {{ $colores[$color] }}">{{ $etiqueta }}</span>
                                    </td>
                                    <td class="px-4 py-2">{{ $fila['email'] ?: '—' }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $fila['ip'] ?: '—' }}</td>
                                    <td class="px-4 py-2 text-xs text-gray-500" title="{{ $fila['user_agent'] }}">{{ $fila['detalle'] ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">No hay eventos con esos filtros.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $filas->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
