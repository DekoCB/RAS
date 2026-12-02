<?php

namespace App\Http\Controllers\Padre;

use App\Http\Controllers\Controller;
use App\Models\Apoderado;
use App\Models\Asistencia;
use App\Models\Citacion;
use App\Models\Deuda;
use App\Models\Incidencia;
use App\Models\Nota;
use Illuminate\Http\Request;

/** Panel del padre de familia: resumen de cada hijo vinculado a su cuenta. */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $apoderado = Apoderado::where('user_id', $request->user()->id)->first();
        $hijos = $apoderado
            ? $apoderado->estudiantes()->with(['matriculas' => fn ($q) => $q->latest('id')->with('seccion.grado')])->get()
            : collect();

        $resumen = $hijos->map(function ($hijo) {
            $matricula = $hijo->matriculas->first();
            $asistencias = Asistencia::where('estudiante_id', $hijo->id)->get()->countBy(fn ($a) => $a->estadoNormalizado());
            $notas = Nota::where('estudiante_id', $hijo->id)->with('curso')->get()
                ->groupBy('curso_id')
                ->map(fn ($items) => [
                    'curso' => $items->first()->curso?->nombre ?? '-',
                    'promedio' => round($items->whereNotNull('valor')->avg('valor'), 1),
                ])->sortBy('curso')->values();
            $deudas = Deuda::whereHas('matricula', fn ($q) => $q->where('estudiante_id', $hijo->id))
                ->whereIn('estado', ['pendiente', 'parcial']);

            return [
                'estudiante' => $hijo,
                'seccion' => $matricula ? ($matricula->seccion?->grado?->nombre . ' - ' . $matricula->seccion?->nombre) : '-',
                'asistencias' => $asistencias,
                'notas' => $notas,
                'deuda_total' => (float) (clone $deudas)->sum('saldo'),
                'deuda_cuotas' => (clone $deudas)->count(),
                'citaciones' => Citacion::where('estudiante_id', $hijo->id)->whereIn('estado', ['pendiente', 'confirmada'])
                    ->orderBy('fecha')->get(),
                'incidencias' => Incidencia::where('estudiante_id', $hijo->id)->count(),
            ];
        });

        return view('padre.dashboard', ['apoderado' => $apoderado, 'resumen' => $resumen]);
    }
}
