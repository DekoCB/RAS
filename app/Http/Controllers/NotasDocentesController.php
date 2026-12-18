<?php

namespace App\Http\Controllers;

use App\Models\AnioEscolar;
use App\Models\Curso;
use App\Models\Nota;
use App\Models\PeriodoAcademico;
use App\Models\Seccion;
use App\Models\User;
use App\Support\RolLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Direccion consulta (sin editar) las notas que suben los docentes. */
class NotasDocentesController extends Controller
{
    public function index(Request $request)
    {
        $anios = AnioEscolar::orderByDesc('fecha_inicio')->get();
        $anioId = (int) $request->input('anio_escolar_id', ($anios->firstWhere('activo', true) ?? $anios->first())?->id);
        $filtros = $request->only(['periodo_academico_id', 'periodo', 'seccion_id', 'curso_id', 'docente_id']);
        $buscar = trim((string) $request->input('buscar', ''));

        $notas = Nota::with(['estudiante', 'curso', 'seccion.grado', 'docente'])
            ->where('anio_escolar_id', $anioId)
            ->where(function ($q) use ($filtros) {
                foreach (array_filter($filtros) as $columna => $valor) {
                    $q->where($columna, $valor);
                }
            })
            ->when($buscar !== '', fn ($q) => $q->whereHas('estudiante', fn ($e) => $e->where('nombres', 'like', "%{$buscar}%")
                ->orWhere('apellidos', 'like', "%{$buscar}%")->orWhere('dni', 'like', "%{$buscar}%")))
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(30)->withQueryString();

        // Detalle por concepto (lo que compone cada nota) de los alumnos de esta pagina.
        $detalles = DB::table('nota_concepto_detalles as d')
            ->join('nota_conceptos as c', 'c.id', '=', 'd.nota_concepto_id')
            ->where('c.anio_escolar_id', $anioId)
            ->whereIn('d.estudiante_id', $notas->pluck('estudiante_id'))
            ->get(['d.estudiante_id', 'd.nota', 'c.nombre', 'c.curso_id', 'c.seccion_id', 'c.periodo', 'c.periodo_academico_id'])
            ->groupBy(fn ($d) => implode('|', [$d->estudiante_id, $d->curso_id, $d->seccion_id, $d->periodo_academico_id, $d->periodo]));

        return view('notas_docentes.index', [
            'notas' => $notas,
            'detalles' => $detalles,
            'anios' => $anios,
            'anioId' => $anioId,
            'filtros' => $filtros,
            'buscar' => $buscar,
            'periodosAcademicos' => PeriodoAcademico::where('anio_escolar_id', $anioId)->orderBy('orden')->get(),
            'periodos' => AnioEscolar::evaluacionesDe($anioId),
            'secciones' => Seccion::with('grado')->where('anio_escolar_id', $anioId)->orderBy('grado_id')->orderBy('nombre')->get(),
            'cursos' => Curso::orderBy('nombre')->get(),
            'docentes' => User::whereIn('id', Nota::where('anio_escolar_id', $anioId)->distinct()->pluck('docente_id'))->orderBy('name')->get(),
            'perfil' => RolLayout::para($request->user()),
        ]);
    }
}
