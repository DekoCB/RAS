<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Proveedor;
use App\Models\ProveedorCuenta;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Proveedores de compras y abastecimiento, con sus cuentas bancarias. */
class ProveedorController extends Controller
{
    public function index(Request $request)
    {
        $documento = trim((string) $request->input('documento'));
        $nombre = trim((string) $request->input('nombre'));

        $proveedores = Proveedor::withCount('egresos')->with('cuentas')
            ->when($documento !== '', fn ($q) => $q->where('documento', 'like', "%{$documento}%"))
            ->when($nombre !== '', fn ($q) => $q->where(fn ($s) => $s->where('nombre', 'like', "%{$nombre}%")->orWhere('alias', 'like', "%{$nombre}%")))
            ->orderBy('nombre')->get();

        return view('admin.proveedores.index', compact('proveedores', 'documento', 'nombre'));
    }

    public function store(Request $request)
    {
        Proveedor::create($this->validar($request));

        return redirect()->route('admin-sistema.proveedores.index')->with('status', 'Proveedor registrado.');
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $proveedor->update($this->validar($request, $proveedor));

        return redirect()->route('admin-sistema.proveedores.index')->with('status', 'Proveedor actualizado.');
    }

    public function destroy(Proveedor $proveedor)
    {
        $proveedor->delete();

        return redirect()->route('admin-sistema.proveedores.index')->with('status', 'Proveedor eliminado. Sus egresos se conservan.');
    }

    public function cuentaStore(Request $request, Proveedor $proveedor)
    {
        $data = $request->validate([
            'banco' => ['required', 'string', 'max:80'],
            'numero' => ['required', 'string', 'max:40'],
            'cci' => ['nullable', 'string', 'max:40'],
            'titular' => ['nullable', 'string', 'max:255'],
            'moneda' => ['required', Rule::in(['PEN', 'USD'])],
        ]);
        $proveedor->cuentas()->create($data);

        return redirect()->route('admin-sistema.proveedores.index', ['abrir' => $proveedor->id])->with('status', 'Cuenta agregada.');
    }

    public function cuentaDestroy(Proveedor $proveedor, ProveedorCuenta $cuenta)
    {
        abort_unless($cuenta->proveedor_id === $proveedor->id, 404);
        $cuenta->delete();

        return redirect()->route('admin-sistema.proveedores.index', ['abrir' => $proveedor->id])->with('status', 'Cuenta eliminada.');
    }

    private function validar(Request $request, ?Proveedor $actual = null): array
    {
        $data = $request->validate([
            'tipo_documento' => ['required', Rule::in(['DNI', 'RUC'])],
            'documento' => ['nullable', 'string', 'regex:/^\d{8,11}$/', Rule::unique('proveedores', 'documento')->ignore($actual?->id)],
            'alias' => ['nullable', 'string', 'max:80'],
            'nombre' => ['required', 'string', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ], [
            'documento.regex' => 'El documento debe tener solo numeros (DNI 8, RUC 11).',
            'documento.unique' => 'Ya existe un proveedor con ese documento.',
        ]);
        $data['documento'] = $data['documento'] ?: null;

        return $data;
    }
}
