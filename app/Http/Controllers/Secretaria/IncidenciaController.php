<?php

namespace App\Http\Controllers\Secretaria;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Estudiante;
use App\Models\Incidencia;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IncidenciaController extends Controller
{
    private function routePrefix(): string
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if ($user?->hasRole('SuperAdmin')) {
            return 'admin-sistema.';
        }

        return $user?->hasRole('Auxiliar') && ! $user->hasRole('Secretaria') ? 'auxiliar.' : 'secretaria.';
    }
    public function __construct()
    {
        $this->middleware('permission:incidencia.ver')->only(['index', 'show']);
        $this->middleware('permission:incidencia.crear')->only(['create', 'store']);
        $this->middleware('permission:incidencia.actualizar')->only(['edit', 'update']);
    }

    public function index(Request $request)
    {
        $q = $request->input('q');
        $tipo = $request->input('tipo');
        $gravedad = $request->input('gravedad');
        $estado = $request->input('estado');

        $gradoId = (int) $request->input('grado_id', 0) ?: null;

        $query = Incidencia::with(['estudiante.matriculas.grado', 'estudiante.matriculas.seccion', 'seccion.grado', 'reportadoPor'])
            ->orderByDesc('fecha_reporte');

        if ($gradoId) {
            $query->whereHas('estudiante.matriculas', function ($sub) use ($gradoId) {
                $sub->where('grado_id', $gradoId);
            });
        }

        if ($q) {
            $query->whereHas('estudiante', function ($sub) use ($q) {
                $sub->where('dni', 'like', "%{$q}%")
                    ->orWhere('nombres', 'like', "%{$q}%")
                    ->orWhere('apellidos', 'like', "%{$q}%");
            });
        }

        if ($tipo) {
            $query->where('tipo', $tipo);
        }

        if ($gravedad) {
            $query->where('gravedad', $gravedad);
        }

        if ($estado) {
            $query->where('estado', $estado);
        }

        $incidencias = $query->paginate(15)->withQueryString();

        $tipos = ['Fisico', 'Verbal', 'Bullying', 'Ciberbullying', 'Sexual', 'Disciplinaria', 'Conducta', 'Academica', 'Otro'];
        $gravedades = ['Leve', 'Moderada', 'Grave', 'Critica'];
        $estados = Incidencia::ESTADOS;

        $grados = \App\Models\Grado::orderBy('orden')->get();
        $anios = AnioEscolar::orderByDesc('fecha_inicio')->get();
        $estudiantes = Estudiante::habilitados()->orderBy('apellidos')->orderBy('nombres')->get();
        $anioActivoId = $anios->first()?->id;

        return view('secretaria.incidencias.index', compact(
            'incidencias',
            'anios',
            'estudiantes',
            'anioActivoId',
            'tipos',
            'gravedades',
            'estados',
            'grados'
        ));
    }

    public function create()
    {
        $anios = AnioEscolar::orderByDesc('fecha_inicio')->get();
        $estudiantes = Estudiante::habilitados()->orderBy('apellidos')->orderBy('nombres')->get();

        return view('secretaria.incidencias.create', compact('anios', 'estudiantes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'anio_escolar_id' => ['required', 'exists:anios_escolares,id'],
            'estudiante_id' => ['required', 'exists:estudiantes,id'],
            'fecha_reporte' => ['required', 'date'],
            'tipo' => ['required', 'string', 'max:50'],
            'gravedad' => ['required', 'string', 'max:30'],
            'descripcion' => ['required', 'string'],
        ]);

        $data['reportado_por'] = $request->user()->id;
        $data['estado'] = 'abierta';

        $incidencia = Incidencia::create($data);

        AuditoriaService::log($request->user()?->id, 'crear', 'incidencias', $incidencia->id, $data, $request);

        if ($request->boolean('desde_alumnos')) {
            return redirect()->route($this->routePrefix() . 'estudiantes.index')->with('status', 'Incidencia registrada.');
        }

        return redirect()->route($this->routePrefix() . 'incidencias.index')->with('status', 'Incidencia registrada.');
    }

    public function show(Incidencia $incidencia)
    {
        return view('secretaria.incidencias.show', compact('incidencia'));
    }

    public function edit(Incidencia $incidencia)
    {
        return view('secretaria.incidencias.edit', compact('incidencia'));
    }

    public function update(Request $request, Incidencia $incidencia)
    {
        $this->soloAdministrador($request);

        $data = $request->validate([
            'estado' => ['sometimes', 'required', 'string', 'in:' . implode(',', Incidencia::ESTADOS)],
            'tipo' => ['sometimes', 'required', 'string', 'max:50'],
            'gravedad' => ['sometimes', 'required', 'string', 'max:30'],
            'descripcion' => ['sometimes', 'required', 'string'],
            'seguimiento' => ['nullable', 'string'],
        ]);

        $incidencia->update($data);

        AuditoriaService::log($request->user()?->id, 'editar', 'incidencias', $incidencia->id, $data, $request);

        return redirect()->route($this->routePrefix() . 'incidencias.index')->with('status', 'Incidencia actualizada.');
    }

    public function destroy(Request $request, Incidencia $incidencia)
    {
        $this->soloAdministrador($request);

        $incidencia->delete();

        AuditoriaService::log($request->user()?->id, 'eliminar', 'incidencias', $incidencia->id, null, $request);

        return redirect()->route($this->routePrefix() . 'incidencias.index')->with('status', 'Incidencia eliminada.');
    }

    /** Modificar o eliminar incidencias queda reservado al administrador del sistema. */
    private function soloAdministrador(Request $request): void
    {
        abort_unless($request->user()?->hasRole('SuperAdmin'), 403, 'Solo el administrador puede modificar o eliminar incidencias.');
    }
}
