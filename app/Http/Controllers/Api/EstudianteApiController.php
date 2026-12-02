<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asistencia;
use App\Models\Deuda;
use App\Models\Estudiante;
use App\Models\Nota;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EstudianteApiController extends Controller
{
    private function estudiante(Request $request): Estudiante
    {
        $estudiante = Estudiante::where('user_id', $request->user()->id)->first();
        abort_if(! $estudiante, 403, 'Este usuario no tiene perfil de estudiante.');

        return $estudiante;
    }

    private function deudasQuery(Estudiante $e)
    {
        return Deuda::whereHas('matricula', fn ($q) => $q->where('estudiante_id', $e->id))->with('concepto');
    }

    public function resumen(Request $request): JsonResponse
    {
        $e = $this->estudiante($request);
        $pend = $this->deudasQuery($e)->whereIn('estado', ['pendiente', 'parcial']);

        return response()->json([
            'estudiante' => ['id' => $e->id, 'nombres' => $e->nombres, 'apellidos' => $e->apellidos],
            'deudas_pendientes' => (clone $pend)->count(),
            'saldo_pendiente' => (float) (clone $pend)->sum('saldo'),
            'total_asistencias' => Asistencia::where('estudiante_id', $e->id)->count(),
            'total_notas' => Nota::where('estudiante_id', $e->id)->count(),
        ]);
    }

    public function notas(Request $request): JsonResponse
    {
        $e = $this->estudiante($request);
        $anioId = $request->input('anio_escolar_id')
            ?? (AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first())?->id;

        $cursos = Nota::where('estudiante_id', $e->id)
            ->with('curso')
            ->when($anioId, fn ($q) => $q->where('anio_escolar_id', $anioId))
            ->when($request->filled('periodo_academico_id'), fn ($q) => $q->where('periodo_academico_id', $request->periodo_academico_id))
            ->get()
            ->groupBy('curso_id')
            ->map(function ($items) {
                $valores = $items->mapWithKeys(fn ($n) => [$n->periodo => $n->valor]);
                $nums = $valores->filter(fn ($v) => $v !== null && $v !== '')->map(fn ($v) => (float) $v);

                return [
                    'curso' => $items->first()->curso?->nombre ?? 'Curso',
                    'valores' => $valores,
                    'promedio' => $nums->isNotEmpty() ? round($nums->avg(), 2) : null,
                ];
            })
            ->sortBy('curso')->values();

        return response()->json(['anio_escolar_id' => $anioId, 'cursos' => $cursos]);
    }

    public function deudas(Request $request): JsonResponse
    {
        $e = $this->estudiante($request);
        $q = $this->deudasQuery($e);
        $hoy = Carbon::today();

        match ($request->input('f')) {
            'pendientes' => $q->whereIn('estado', ['pendiente', 'parcial']),
            'vencidas' => $q->whereIn('estado', ['pendiente', 'parcial'])->whereDate('fecha_vencimiento', '<', $hoy),
            'pagadas' => $q->where('estado', 'pagado'),
            default => null,
        };

        $items = $q->orderBy('fecha_vencimiento')->get()->map(fn ($d) => [
            'id' => $d->id,
            'concepto' => $d->concepto?->nombre ?? 'Concepto',
            'monto' => (float) $d->monto,
            'saldo' => (float) $d->saldo,
            'estado' => $d->estado,
            'fecha_vencimiento' => $d->fecha_vencimiento ? Carbon::parse($d->fecha_vencimiento)->toDateString() : null,
        ]);

        return response()->json([
            'saldo_pendiente' => (float) $this->deudasQuery($e)->whereIn('estado', ['pendiente', 'parcial'])->sum('saldo'),
            'deudas' => $items,
        ]);
    }

    public function asistencias(Request $request): JsonResponse
    {
        $e = $this->estudiante($request);
        $anio = (int) $request->input('anio', now()->year);
        $mes = (int) $request->input('mes', now()->month);
        $ini = Carbon::create($anio, $mes, 1)->startOfMonth();

        $items = Asistencia::where('estudiante_id', $e->id)
            ->whereBetween('fecha', [$ini->toDateString(), $ini->copy()->endOfMonth()->toDateString()])
            ->orderBy('fecha')->get()
            ->map(fn ($a) => [
                'fecha' => Carbon::parse($a->fecha)->toDateString(),
                'estado' => strtolower((string) $a->estado),
            ]);

        return response()->json([
            'anio' => $anio,
            'mes' => $mes,
            'resumen' => $items->countBy('estado'),
            'asistencias' => $items->values(),
        ]);
    }
}
