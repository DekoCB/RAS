<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoAcademico;
use App\Models\Seccion;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Promocion de alumnos al siguiente grado cuando se prepara un nuevo año escolar (1.º Sec 2026 pasa a 2.º Sec 2027). */
class PromocionController extends Controller
{
    public function index(Request $request, AnioEscolar $anioEscolar)
    {
        $origen = $this->origen($request, $anioEscolar);
        $grados = Grado::orderBy('orden')->get();
        $filas = collect();

        if ($origen) {
            $yaMatriculados = Matricula::where('anio_escolar_id', $anioEscolar->id)->pluck('estudiante_id')->flip();
            $filas = DB::table('matriculas')
                ->join('estudiantes', 'estudiantes.id', '=', 'matriculas.estudiante_id')
                ->join('grados', 'grados.id', '=', 'matriculas.grado_id')
                ->join('secciones', 'secciones.id', '=', 'matriculas.seccion_id')
                ->where('matriculas.anio_escolar_id', $origen->id)->where('matriculas.estado', 'activa')
                ->where(fn ($q) => $q->whereNull('estudiantes.estado')->orWhere('estudiantes.estado', '!=', 'inactivo'))
                ->select('estudiantes.id', 'estudiantes.apellidos', 'estudiantes.nombres', 'grados.id as grado_id', 'grados.nombre as grado', 'grados.nivel', 'grados.orden', 'secciones.nombre as seccion')
                ->get()
                ->map(function ($f) use ($grados, $yaMatriculados) {
                    $f->siguiente = $this->siguiente($grados, $f->grado_id);
                    $f->ya = $yaMatriculados->has($f->id);

                    return $f;
                })
                ->sortBy(fn ($f) => [['Inicial' => 0, 'Primaria' => 1, 'Secundaria' => 2][$f->nivel] ?? 3, $f->orden, $f->seccion, $f->apellidos, $f->nombres])
                ->values();
        }

        return view('admin.anios_escolares.promocion', [
            'destino' => $anioEscolar, 'origen' => $origen, 'filas' => $filas,
            'anios' => AnioEscolar::orderByDesc('id')->get(),
        ]);
    }

    public function promover(Request $request, AnioEscolar $anioEscolar)
    {
        $data = $request->validate(['origen' => 'required|integer|exists:anios_escolares,id', 'filas' => 'required|array', 'filas.*' => 'in:promover,repetir,no']);
        abort_if((int) $data['origen'] === $anioEscolar->id, 422, 'El año de origen y el de destino deben ser distintos.');
        $origen = AnioEscolar::findOrFail($data['origen']);
        $grados = Grado::orderBy('orden')->get()->keyBy('id');
        $periodo = PeriodoAcademico::where('anio_escolar_id', $anioEscolar->id)->where('es_vacacional', false)->orderBy('orden')->first();

        $hechos = 0;
        $omitidos = 0;
        DB::transaction(function () use ($data, $anioEscolar, $origen, $grados, $periodo, $request, &$hechos, &$omitidos) {
            $actuales = Matricula::with('seccion')->where('anio_escolar_id', $origen->id)->where('estado', 'activa')
                ->whereIn('estudiante_id', array_keys($data['filas']))->get()->groupBy('estudiante_id');

            foreach ($data['filas'] as $estudianteId => $accion) {
                $m = $actuales[$estudianteId][0] ?? null;
                if ($accion === 'no' || ! $m || Matricula::where('anio_escolar_id', $anioEscolar->id)->where('estudiante_id', $estudianteId)->exists()) {
                    $omitidos++;

                    continue;
                }
                $destino = $accion === 'repetir' ? $grados[$m->grado_id] : $this->siguiente($grados->values(), $m->grado_id);
                if (! $destino) {
                    $omitidos++;

                    continue;
                }
                $seccion = Seccion::firstOrCreate(
                    ['anio_escolar_id' => $anioEscolar->id, 'grado_id' => $destino->id, 'nombre' => $m->seccion->nombre],
                    ['turno' => $m->seccion->turno]
                );
                Matricula::create([
                    'anio_escolar_id' => $anioEscolar->id, 'periodo_academico_id' => $periodo?->id, 'estudiante_id' => $estudianteId,
                    'grado_id' => $destino->id, 'seccion_id' => $seccion->id, 'situacion_alumno' => $accion === 'repetir' ? 'Repitente' : 'Promovido',
                    'institucion_procedencia' => 'Real American School',
                    'repitente' => $accion === 'repetir', 'fecha_matricula' => now()->toDateString(), 'estado' => Matricula::ESTADO_ACTIVA,
                    'registrado_por_id' => $request->user()->id,
                ]);
                $hechos++;
            }
        });

        AuditoriaService::log($request->user()->id, 'promocion_alumnos', 'anios_escolares', $anioEscolar->id, ['origen' => $origen->nombre, 'promovidos' => $hechos], $request);

        return redirect()->route('admin-sistema.anios-escolares.index')
            ->with('status', "Promoción lista: {$hechos} alumnos matriculados en {$anioEscolar->nombre}" . ($omitidos ? " ({$omitidos} sin cambios)." : '.'));
    }

    private function origen(Request $request, AnioEscolar $destino): ?AnioEscolar
    {
        if ($request->filled('origen')) {
            return AnioEscolar::find($request->input('origen'));
        }
        $activo = AnioEscolar::where('activo', true)->first();

        return ($activo && $activo->id !== $destino->id) ? $activo : AnioEscolar::where('id', '<', $destino->id)->orderByDesc('id')->first();
    }

    /** Siguiente grado: mismo nivel orden+1; Inicial 5 años pasa a 1.º Primaria, 6.º Primaria a 1.º Secundaria; 5.º Secundaria egresa. */
    private function siguiente($grados, int $gradoId): ?Grado
    {
        $g = $grados->firstWhere('id', $gradoId);
        if (! $g) {
            return null;
        }
        $mismo = $grados->first(fn ($x) => $x->nivel === $g->nivel && $x->orden === $g->orden + 1);
        if ($mismo) {
            return $mismo;
        }
        $nivelSig = ['Inicial' => 'Primaria', 'Primaria' => 'Secundaria'][$g->nivel] ?? null;

        return $nivelSig ? $grados->first(fn ($x) => $x->nivel === $nivelSig && $x->orden === 1) : null;
    }
}
