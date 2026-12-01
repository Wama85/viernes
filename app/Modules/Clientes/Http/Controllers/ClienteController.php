<?php

namespace App\Modules\Clientes\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clientes\Http\Requests\StoreClienteRequest;
use App\Modules\Clientes\Http\Requests\UpdateClienteRequest;
use App\Modules\Clientes\Models\Cliente;
use App\Modules\Clientes\Models\TipoDocumento;
use App\Modules\Sin\Services\SinNitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ClienteController extends Controller
{
    public function __construct(private SinNitService $nit)
    {
    }

    public function index()
    {
        // Los dados de baja se ven y se restauran desde la Papelera.
        $clientes = Cliente::with(['tipoDocumento', 'correos', 'telefonos'])
            ->where('cliente_estado', 1)
            ->orderBy('razon_social')
            ->get();

        return view('clientes.index', compact('clientes'));
    }

    public function create()
    {
        $tiposDocumento = TipoDocumento::where('tipo_documento_estado', 1)->get();

        return view('clientes.create', compact('tiposDocumento'));
    }

    public function store(StoreClienteRequest $request)
    {
        $datos = $request->validated();

        DB::transaction(function () use ($datos) {
            $cliente = Cliente::create(
                Arr::except($datos, ['correos', 'telefonos']) + ['cliente_estado' => 1]
            );

            $this->guardarContactos($cliente, $datos);
        });

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente registrado correctamente.');
    }

    public function edit(Cliente $cliente)
    {
        $cliente->load(['correos', 'telefonos']);
        $tiposDocumento = TipoDocumento::where('tipo_documento_estado', 1)->get();

        return view('clientes.edit', compact('cliente', 'tiposDocumento'));
    }

    public function update(UpdateClienteRequest $request, Cliente $cliente)
    {
        $datos = $request->validated();

        DB::transaction(function () use ($datos, $cliente) {
            $cliente->update(Arr::except($datos, ['correos', 'telefonos']));

            $this->guardarContactos($cliente, $datos);
        });

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente actualizado correctamente.');
    }

    /** Consulta al SIN si un NIT existe (aviso en el formulario; no impide guardar). */
    public function verificarNit(Request $request): JsonResponse
    {
        $nit = trim((string) $request->query('nit'));

        if ($nit === '') {
            return response()->json(['estado' => SinNitService::DESCONOCIDO, 'mensaje' => '']);
        }

        $resultado = $this->nit->verificar($nit);

        return response()->json([
            'estado'  => $resultado['estado'],
            'mensaje' => $resultado['mensaje'],
        ]);
    }

    /** Da de baja al cliente (pasa a la Papelera; allí se restaura o se elimina). */
    public function cambiarEstado(Cliente $cliente)
    {
        if ((int) $cliente->cliente_estado === 1) {
            $cliente->cliente_estado = 0;
            $cliente->save();
        }

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente dado de baja. Está en la Papelera por si quieres restaurarlo.');
    }

    private function guardarContactos(Cliente $cliente, array $datos): void
    {
        $cliente->correos()->delete();
        $cliente->telefonos()->delete();

        foreach (array_filter($datos['correos'] ?? []) as $correo) {
            $cliente->correos()->create(['correo' => $correo]);
        }

        foreach (array_filter($datos['telefonos'] ?? []) as $telefono) {
            $cliente->telefonos()->create(['telefono' => $telefono]);
        }
    }
}
