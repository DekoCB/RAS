<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Citacion;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Support\AlcanceDocente;
use Illuminate\Http\Request;

/** El docente agenda citaciones para los estudiantes de las secciones en las que dicta. */
class CitacionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
        $seccionIds = AlcanceDocente::seccionIds($user, $anio?->id);

        $secciones = Seccion::with('grado')
            ->whereIn('id', $seccionIds)
            ->orderBy('grado_id')->orderBy('nombre')->get();

        // Estudiantes matriculados en sus secciones: { seccion_id => [ {id, nombre} ] }
        $estudiantesPorSeccion = [];
        if ($anio) {
            Matricula::with('estudiante')
                ->where('anio_escolar_id', $anio->id)
                ->whereIn('seccion_id', $seccionIds)
                ->whereIn('estado', ['activa', 'registrada'])
                ->get()
                ->unique(fn ($m) => $m->seccion_id . '-' . $m->estudiante_id)
                ->each(function ($m) use (&$estudiantesPorSeccion) {
                    if (!$m->estudiante) {
                        return;
                    }
                    $estudiantesPorSeccion[$m->seccion_id][] = [
                        'id'     => $m->estudiante_id,
                        'nombre' => trim($m->estudiante->apellidos . ' ' . $m->estudiante->nombres),
                    ];
                });
            foreach ($estudiantesPorSeccion as &$lista) {
                usort($lista, fn ($a, $b) => strcmp($a['nombre'], $b['nombre']));
            }
            unset($lista);
        }

        $estado = $request->input('estado');
        $citaciones = Citacion::with(['estudiante', 'seccion.grado'])
            ->where('docente_id', $user->id)
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->orderByRaw("FIELD(estado, 'pendiente', 'confirmada', 'realizada', 'no_asistio', 'cancelada')")
            ->orderBy('fecha')->orderBy('hora')
            ->paginate(15)->withQueryString();

        return view('docente.citaciones.index', [
            'secciones'             => $secciones,
            'estudiantesPorSeccion' => $estudiantesPorSeccion,
            'citaciones'            => $citaciones,
            'estados'               => Citacion::ESTADOS,
            'estado'                => $estado,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'seccion_id'    => ['required', 'exists:secciones,id'],
            'estudiante_id' => ['required', 'exists:estudiantes,id'],
            'fecha'         => ['required', 'date', 'after_or_equal:today'],
            'hora'          => ['required', 'date_format:H:i'],
            'motivo'        => ['required', 'string', 'max:200'],
            'detalle'       => ['nullable', 'string', 'max:2000'],
            'imagen'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], ['imagen.max' => 'La imagen puede pesar hasta 8 MB.', 'imagen.image' => 'El archivo debe ser una imagen.']);

        AlcanceDocente::autorizarSeccion($user, (int) $data['seccion_id']);

        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
        $matriculado = Matricula::where('seccion_id', $data['seccion_id'])
            ->where('estudiante_id', $data['estudiante_id'])
            ->when($anio, fn ($q) => $q->where('anio_escolar_id', $anio->id))
            ->exists();

        if (!$matriculado) {
            return back()->withInput()->withErrors(['estudiante_id' => 'El estudiante no pertenece a la sección elegida.']);
        }

        if ($request->hasFile('imagen')) {
            $data['imagen'] = \App\Support\Imagen::guardar($request->file('imagen'), 'citaciones');
        }

        Citacion::create($data + [
            'anio_escolar_id' => $anio?->id,
            'docente_id'      => $user->id,
            'estado'          => 'pendiente',
        ]);

        return redirect()->route('docente.citaciones.index')->with('status', 'Citación agendada. El estudiante la verá en su panel.');
    }

    public function update(Request $request, Citacion $citacion)
    {
        abort_unless($citacion->docente_id === $request->user()->id, 403);

        $data = $request->validate([
            'estado'    => ['required', 'in:' . implode(',', array_keys(Citacion::ESTADOS))],
            'resultado' => ['nullable', 'string', 'max:2000'],
        ]);

        $citacion->update($data);

        return back()->with('status', 'Citación actualizada.');
    }

    public function destroy(Request $request, Citacion $citacion)
    {
        abort_unless($citacion->docente_id === $request->user()->id, 403);
        $citacion->update(['estado' => 'cancelada']);

        return back()->with('status', 'Citación cancelada.');
    }
}
