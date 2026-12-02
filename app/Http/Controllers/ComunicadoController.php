<?php

namespace App\Http\Controllers;

use App\Models\Comunicado;
use App\Support\RolLayout;
use Illuminate\Http\Request;

/** Comunicados, feriados y festividades que administracion publica a la comunidad. */
class ComunicadoController extends Controller
{
    public function index(Request $request)
    {
        $tipo = $request->input('tipo');
        $buscar = trim((string) $request->input('q', ''));

        $comunicados = Comunicado::with('creador')
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->when($buscar !== '', fn ($q) => $q->where('titulo', 'like', "%{$buscar}%"))
            ->orderByRaw('fecha_evento IS NULL, fecha_evento DESC')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('comunicados.index', [
            'comunicados' => $comunicados,
            'tipos'       => Comunicado::TIPOS,
            'destinos'    => Comunicado::DESTINATARIOS,
            'filtroTipo'  => $tipo,
            'buscar'      => $buscar,
            'perfil'      => RolLayout::para($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        Comunicado::create($this->datos($request) + ['creado_por' => $request->user()->id]);

        return redirect()->route('comunicados.index')->with('status', 'Comunicado publicado.');
    }

    public function update(Request $request, Comunicado $comunicado)
    {
        $comunicado->update($this->datos($request));

        return redirect()->route('comunicados.index')->with('status', 'Comunicado actualizado.');
    }

    public function destroy(Comunicado $comunicado)
    {
        $comunicado->delete();

        return redirect()->route('comunicados.index')->with('status', 'Comunicado eliminado.');
    }

    public function toggle(Comunicado $comunicado)
    {
        $comunicado->update(['activo' => !$comunicado->activo]);

        return back()->with('status', $comunicado->activo ? 'Comunicado activado.' : 'Comunicado ocultado.');
    }

    private function datos(Request $request): array
    {
        $data = $request->validate([
            'titulo'         => ['required', 'string', 'max:160'],
            'contenido'      => ['nullable', 'string', 'max:5000'],
            'tipo'           => ['required', 'in:' . implode(',', array_keys(Comunicado::TIPOS))],
            'fecha_evento'   => ['nullable', 'date'],
            'fecha_fin'      => ['nullable', 'date', 'after_or_equal:fecha_evento'],
            'publicar_desde' => ['nullable', 'date'],
            'publicar_hasta' => ['nullable', 'date', 'after_or_equal:publicar_desde'],
            'destinatarios'  => ['required', 'in:' . implode(',', array_keys(Comunicado::DESTINATARIOS))],
        ]);

        $data['importante'] = $request->boolean('importante');
        $data['activo'] = $request->boolean('activo', true);

        return $data;
    }
}
