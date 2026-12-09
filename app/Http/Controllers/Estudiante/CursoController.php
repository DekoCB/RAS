<?php

namespace App\Http\Controllers\Estudiante;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Services\RegistroAuxiliar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Cursos del estudiante segun su grado y nivel, con el registro de notas de la seccion. */
class CursoController extends Controller
{
    public function index(Request $request)
    {
        [$estudiante, $anio, $matricula] = $this->contexto($request);

        $cursos = collect();
        if ($matricula) {
            $cursos = DB::table('seccion_curso')
                ->join('cursos', 'cursos.id', '=', 'seccion_curso.curso_id')
                ->leftJoin('users', 'users.id', '=', 'seccion_curso.docente_id')
                ->where('seccion_curso.anio_escolar_id', $anio->id)->where('seccion_curso.seccion_id', $matricula->seccion_id)
                ->select('cursos.id', 'cursos.nombre', DB::raw('MAX(users.name) as docente'))
                ->groupBy('cursos.id', 'cursos.nombre')->orderBy('cursos.nombre')->get();
        }

        return view('estudiante.cursos.index', compact('estudiante', 'anio', 'matricula', 'cursos'));
    }

    public function show(Request $request, Curso $curso)
    {
        [$estudiante, $anio, $matricula] = $this->contexto($request);
        abort_unless($matricula && DB::table('seccion_curso')->where('anio_escolar_id', $anio->id)->where('seccion_id', $matricula->seccion_id)->where('curso_id', $curso->id)->exists(), 404);

        $bimestre = in_array((int) $request->input('bimestre'), [1, 2, 3, 4], true) ? (int) $request->input('bimestre') : 1;
        $mes = RegistroAuxiliar::mes($request->input('mes'));
        $seccion = Seccion::with('grado')->findOrFail($matricula->seccion_id);
        $r = RegistroAuxiliar::armar($anio->id, $bimestre, $seccion, $curso, $mes);
        $mio = collect($r['filas'])->firstWhere('id', $estudiante->id);

        return view('estudiante.cursos.show', compact('estudiante', 'anio', 'curso', 'seccion', 'bimestre', 'mes', 'r', 'mio'));
    }

    private function contexto(Request $request): array
    {
        $estudiante = Estudiante::where('user_id', $request->user()->id)->firstOrFail();
        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('id')->first();
        $matricula = Matricula::where('estudiante_id', $estudiante->id)->where('anio_escolar_id', $anio?->id)
            ->where('estado', 'activa')->with(['grado', 'seccion'])->latest()->first();

        return [$estudiante, $anio, $matricula];
    }
}
