<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asistencia;
use App\Models\Curso;
use App\Models\Incidencia;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\PeriodoAcademico;
use App\Models\Seccion;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $anioActivo = AnioEscolar::where('activo', true)->first();
        $anioId = $anioActivo?->id;
        $periodoActivo = PeriodoAcademico::actualParaAnio($anioId);

        $seccionesAsignadas = Seccion::query()
            ->whereHas('cursos', function ($q) use ($user, $anioId, $periodoActivo) {
                $q->where('seccion_curso.docente_id', $user->id);
                if ($anioId) {
                    $q->where('seccion_curso.anio_escolar_id', $anioId);
                }
                if ($periodoActivo) {
                    $q->where('seccion_curso.periodo_academico_id', $periodoActivo->id);
                }
            })
            ->get();

        $seccionesIds = $seccionesAsignadas->pluck('id');

        $estudiantesAsignados = Matricula::query()
            ->when($anioId, fn($q) => $q->where('anio_escolar_id', $anioId))
            ->when($periodoActivo, fn($q) => $q->where('periodo_academico_id', $periodoActivo->id))
            ->whereIn('seccion_id', $seccionesIds)
            ->count();

        $cursosAsignados = Curso::query()
            ->whereHas('secciones', function ($q) use ($user, $anioId, $periodoActivo) {
                $q->where('seccion_curso.docente_id', $user->id);
                if ($anioId) {
                    $q->where('seccion_curso.anio_escolar_id', $anioId);
                }
                if ($periodoActivo) {
                    $q->where('seccion_curso.periodo_academico_id', $periodoActivo->id);
                }
            })
            ->count();

        $asistenciasRegistradas = Asistencia::where('registrado_por', $user->id)
            ->with('estudiante')
            ->latest('fecha')
            ->take(10)
            ->get();

        $notasRegistradas = Nota::where('docente_id', $user->id)
            ->when($periodoActivo, fn($q) => $q->where('periodo_academico_id', $periodoActivo->id))
            ->with(['estudiante', 'curso'])
            ->latest()
            ->take(10)
            ->get();

        $incidenciasReportadas = Incidencia::where('reportado_por', $user->id)
            ->with('estudiante')
            ->latest('fecha_reporte')
            ->take(10)
            ->get();

        $resumen = [
            'asistencias' => Asistencia::where('registrado_por', $user->id)->count(),
            'asistencias_hoy' => Asistencia::where('registrado_por', $user->id)
                ->whereDate('fecha', Carbon::today())
                ->count(),
            'notas' => Nota::where('docente_id', $user->id)->count(),
            'incidencias' => Incidencia::where('reportado_por', $user->id)->count(),
            'secciones' => $seccionesIds->count(),
            'estudiantes' => $estudiantesAsignados,
            'cursos' => $cursosAsignados,
        ];

        // Area (especialidad) y grados/secciones/cursos que dicta en el periodo vigente
        $docente = $user->docente;
        $asignaciones = \DB::table('seccion_curso as sc')
            ->join('secciones as s', 's.id', '=', 'sc.seccion_id')
            ->join('grados as g', 'g.id', '=', 's.grado_id')
            ->join('cursos as c', 'c.id', '=', 'sc.curso_id')
            ->where('sc.docente_id', $user->id)
            ->when($anioId, fn ($q) => $q->where('sc.anio_escolar_id', $anioId))
            ->when($periodoActivo, fn ($q) => $q->where('sc.periodo_academico_id', $periodoActivo->id))
            ->orderBy('g.orden')->orderBy('s.nombre')->orderBy('c.nombre')
            ->get(['g.nivel', 'g.nombre as grado', 's.id as seccion_id', 's.nombre as seccion', 'c.nombre as curso'])
            ->groupBy('seccion_id')
            ->map(fn ($filas) => [
                'nivel'   => $filas->first()->nivel,
                'grado'   => $filas->first()->grado,
                'seccion' => $filas->first()->seccion,
                'cursos'  => $filas->pluck('curso')->unique()->values()->all(),
            ])->values();

        return view('dashboards.docente', compact(
            'docente',
            'asignaciones',
            'asistenciasRegistradas',
            'notasRegistradas',
            'incidenciasReportadas',
            'resumen',
            'anioActivo'
        ));
    }
}
