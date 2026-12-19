<?php

namespace App\Http\Controllers;

use App\Models\Comunicado;
use App\Support\RolLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
            'destinos'    => $this->destinosPermitidos($request->user()),
            'filtroTipo'  => $tipo,
            'buscar'      => $buscar,
            'perfil'      => RolLayout::para($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->datos($request);
        $data['imagenes'] = $this->guardarImagenes($request, []) ?: null;
        Comunicado::create($data + ['creado_por' => $request->user()->id]);

        return redirect()->route('comunicados.index')->with('status', 'Comunicado publicado.');
    }

    public function update(Request $request, Comunicado $comunicado)
    {
        $this->autorizar($request, $comunicado);
        $data = $this->datos($request);
        $data['imagenes'] = $this->guardarImagenes($request, $comunicado->imagenes ?? []) ?: null;
        $comunicado->update($data);

        return redirect()->route('comunicados.index')->with('status', 'Comunicado actualizado.');
    }

    public function destroy(Request $request, Comunicado $comunicado)
    {
        $this->autorizar($request, $comunicado);
        foreach ($comunicado->imagenes ?? [] as $ruta) {
            Storage::disk('public')->delete($ruta);
        }
        $comunicado->delete();

        return redirect()->route('comunicados.index')->with('status', 'Comunicado eliminado.');
    }

    public function toggle(Request $request, Comunicado $comunicado)
    {
        $this->autorizar($request, $comunicado);
        $comunicado->update(['activo' => !$comunicado->activo]);

        return back()->with('status', $comunicado->activo ? 'Comunicado activado.' : 'Comunicado ocultado.');
    }

    /** El auxiliar solo escribe a docentes y personal; los demas, a cualquiera. */
    private function destinosPermitidos(\App\Models\User $user): array
    {
        return $this->soloAuxiliar($user)
            ? array_intersect_key(Comunicado::DESTINATARIOS, array_flip(['docentes', 'personal']))
            : Comunicado::DESTINATARIOS;
    }

    private function soloAuxiliar(\App\Models\User $user): bool
    {
        return $user->hasRole('Auxiliar') && ! $user->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria']);
    }

    /** El auxiliar solo modifica lo que el mismo publico. */
    private function autorizar(Request $request, Comunicado $comunicado): void
    {
        abort_if($this->soloAuxiliar($request->user()) && (int) $comunicado->creado_por !== (int) $request->user()->id, 403, 'Solo puedes modificar tus propios comunicados.');
    }

    /** Quita las imagenes marcadas y agrega las nuevas (maximo 6 por comunicado). */
    private function guardarImagenes(Request $request, array $actuales): array
    {
        $request->validate([
            'imagenes'   => ['nullable', 'array', 'max:6'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'quitar'     => ['nullable', 'array'],
            'quitar.*'   => ['string'],
        ], [
            'imagenes.max'   => 'Puedes subir hasta 6 imágenes por comunicado.',
            'imagenes.*.image' => 'Cada archivo debe ser una imagen.',
            'imagenes.*.mimes' => 'Las imágenes deben ser JPG, PNG o WEBP.',
            'imagenes.*.max'   => 'Cada imagen puede pesar hasta 4 MB.',
        ]);

        $quitar = array_intersect((array) $request->input('quitar', []), $actuales);
        foreach ($quitar as $ruta) {
            Storage::disk('public')->delete($ruta);
        }
        $imagenes = array_values(array_diff($actuales, $quitar));

        foreach ($request->file('imagenes', []) as $archivo) {
            if (count($imagenes) >= 6) {
                break;
            }
            $imagenes[] = $archivo->store('comunicados', 'public');
        }

        return $imagenes;
    }

    private function datos(Request $request): array
    {
        $data = $request->validate([
            'titulo'         => ['required', 'string', 'max:160'],
            'contenido'      => ['nullable', 'string', 'max:5000'],
            'tipo'           => ['required', 'in:' . implode(',', array_keys(Comunicado::TIPOS))],
            'fecha_evento'   => ['nullable', 'date'],
            'fecha_fin'      => ['nullable', 'date', 'after_or_equal:fecha_evento'],
            'hora_inicio'    => ['nullable', 'date_format:H:i'],
            'hora_fin'       => ['nullable', 'date_format:H:i'],
            'publicar_desde' => ['nullable', 'date'],
            'publicar_hasta' => ['nullable', 'date', 'after_or_equal:publicar_desde'],
            'destinatarios'  => ['required', 'in:' . implode(',', array_keys($this->destinosPermitidos($request->user())))],
        ]);

        $data['importante'] = $request->boolean('importante');
        // Solo administracion decide que sale en la ventana al ingresar.
        if (! $this->soloAuxiliar($request->user())) {
            $data['emergente'] = $request->boolean('emergente');
        }
        $data['activo'] = $request->boolean('activo', true);

        return $data;
    }
}
