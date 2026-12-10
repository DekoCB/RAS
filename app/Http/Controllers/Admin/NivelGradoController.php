<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grado;
use Illuminate\Http\Request;

class NivelGradoController extends Controller
{
    public function index()
    {
        $grados = Grado::withCount(['secciones', 'matriculas'])
            ->orderByRaw("field(nivel, 'Inicial', 'Primaria', 'Secundaria')")
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        $niveles = $grados->groupBy(function ($grado) {
            return $grado->nivel ?: 'Sin nivel';
        });

        $nivelesDisponibles = $grados->pluck('nivel')->filter()->unique()->values();

        return view('admin.niveles_grados.index', compact('niveles', 'nivelesDisponibles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nivel' => ['required', 'in:Inicial,Primaria,Secundaria'],
            'nombre' => ['required', 'string', 'max:100', 'unique:grados,nombre'],
        ], ['nombre.unique' => 'Ya existe un grado con ese nombre.']);

        // El orden es dentro de cada nivel: el grado nuevo va al final de su nivel.
        Grado::create([
            'nivel' => $data['nivel'],
            'nombre' => $data['nombre'],
            'orden' => (int) Grado::where('nivel', $data['nivel'])->max('orden') + 1,
        ]);

        return redirect()
            ->route('admin-sistema.niveles-grados.index')
            ->with('status', 'Grado creado.');
    }

    public function update(Request $request, Grado $grado)
    {
        $data = $request->validate([
            'nivel' => ['required', 'in:Inicial,Primaria,Secundaria'],
            'nombre' => ['required', 'string', 'max:100', 'unique:grados,nombre,' . $grado->id],
        ], ['nombre.unique' => 'Ya existe un grado con ese nombre.']);

        // El sitio y los reportes dependen del nombre y del nivel: con matriculas no se cambia de nivel.
        if ($data['nivel'] !== $grado->nivel && $grado->matriculas()->exists()) {
            return redirect()->route('admin-sistema.niveles-grados.index')
                ->with('error', 'No se puede cambiar de nivel un grado que ya tiene matrículas.');
        }

        $grado->update([
            'nivel' => $data['nivel'],
            'nombre' => $data['nombre'],
        ]);

        return redirect()
            ->route('admin-sistema.niveles-grados.index')
            ->with('status', 'Grado actualizado.');
    }

    public function destroy(Grado $grado)
    {
        if ($grado->secciones()->exists() || $grado->matriculas()->exists()) {
            return redirect()
                ->route('admin-sistema.niveles-grados.index')
                ->with('error', 'No se puede eliminar un grado con secciones o matrículas.');
        }

        $grado->delete();

        return redirect()
            ->route('admin-sistema.niveles-grados.index')
            ->with('status', 'Grado eliminado.');
    }
}
