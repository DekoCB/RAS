<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Horario;
use App\Models\HorarioEscolar;
use App\Models\PeriodoAcademico;
use App\Services\HorarioModelo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HorarioController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:horario.ver')->only(['index', 'excel', 'imprimir']);
    }

    public function index(Request $request)
    {
        [$anios, $anio, $periodos, $periodo] = $this->resolveFiltros($request);

        $horarios = $this->horarioQuery($anio, $periodo, $request->user()->id)
            ->get();
        $horarios = Horario::fusionar($horarios)->groupBy('dia_semana');

        return view('docente.horarios.index', compact('horarios', 'anio', 'periodo', 'anios', 'periodos'));
    }

    public function excel(Request $request)
    {
        return HorarioModelo::excel([$this->hojaDocente($request)], 'HORARIO_DOCENTE_' . now()->format('d-m-Y') . '.xlsx');
    }

    /** Vista para imprimir el horario del docente con el formato de los cuadros del colegio. */
    public function imprimir(Request $request)
    {
        return view('horarios.modelo', ['hojas' => [$this->hojaDocente($request)], 'dias' => HorarioModelo::DIAS_LABEL]);
    }

    /** Cuadro semanal del docente: cada celda indica grado, seccion y curso. */
    private function hojaDocente(Request $request): array
    {
        [, $anio, , $periodo] = $this->resolveFiltros($request);
        $items = $this->horarioQuery($anio, $periodo, $request->user()->id)->get();
        $nivel = HorarioEscolar::where('nivel', $items->map(fn ($h) => $h->seccion?->grado?->nivel)->filter()->countBy()->sortDesc()->keys()->first())->first();

        return [
            'titulo' => 'HORARIO DOCENTE',
            'subtitulo' => 'Prof. ' . ($request->user()->name ?? ''),
            'detalle' => ($anio ? 'Año ' . $anio->nombre : '') . ($periodo ? ' · ' . $periodo->nombre : '') . ' · ' . $items->count() . ' horas semanales',
            'hoja' => 'Mi horario',
            'tema' => 'docente',
            'filas' => HorarioModelo::filas($items, $nivel, fn ($h) => [
                'texto' => trim(($h->seccion?->grado?->nombre ?? '') . ' ' . ($h->seccion?->nombre ?? '')),
                'sub' => mb_strtoupper($h->curso?->nombre ?? ''),
            ]),
        ];
    }

    private function resolveFiltros(Request $request): array
    {
        $anios = AnioEscolar::orderBy('nombre', 'desc')->get();
        $anioSeleccionado = (int) $request->input('anio_escolar_id');
        $anio = $anios->firstWhere('id', $anioSeleccionado)
            ?? AnioEscolar::where('activo', true)->first()
            ?? $anios->first();

        $periodos = collect();
        $periodo = null;

        if ($anio) {
            $periodos = $anio->periodosAcademicos()->orderBy('orden')->get();
            $periodoId = (int) $request->input('periodo_academico_id');
            $periodo = $periodos->firstWhere('id', $periodoId)
                ?? PeriodoAcademico::actualParaAnio($anio->id);
        }

        return [$anios, $anio, $periodos, $periodo];
    }

    private function horarioQuery(?AnioEscolar $anio, ?PeriodoAcademico $periodo, int $docenteId)
    {
        return Horario::with(['seccion.grado', 'curso'])
            ->when($anio, function ($query) use ($anio) {
                $query->where('anio_escolar_id', $anio->id);
            })
            ->when($periodo && Schema::hasColumn('horarios', 'periodo_academico_id'), function ($query) use ($periodo) {
                $query->where('periodo_academico_id', $periodo->id);
            })
            ->where('docente_id', $docenteId)
            ->orderByRaw("FIELD(dia_semana, 'Lunes','Martes','Miercoles','Jueves','Viernes','Sabado','Domingo')")
            ->orderBy('hora_inicio');
    }
}
