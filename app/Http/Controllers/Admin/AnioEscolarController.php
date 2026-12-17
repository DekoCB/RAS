<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AnioEscolarController extends Controller
{
    public function index()
    {
        $anios = AnioEscolar::with(['bimestres', 'periodosAcademicos'])
            ->orderByDesc('fecha_inicio')
            ->get();

        return view('admin.anios_escolares.index', compact('anios'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:50', 'unique:anios_escolares,nombre'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'periodo_0_inicio' => ['required', 'date'],
            'periodo_0_fin' => ['required', 'date', 'after_or_equal:periodo_0_inicio'],
            'periodo_1_inicio' => ['required', 'date'],
            'periodo_1_fin' => ['required', 'date', 'after_or_equal:periodo_1_inicio'],
            'periodo_2_inicio' => ['required', 'date'],
            'periodo_2_fin' => ['required', 'date', 'after_or_equal:periodo_2_inicio'],
            'bimestre_1_inicio' => ['required', 'date'],
            'bimestre_1_fin' => ['required', 'date', 'after_or_equal:bimestre_1_inicio'],
            'bimestre_2_inicio' => ['required', 'date'],
            'bimestre_2_fin' => ['required', 'date', 'after_or_equal:bimestre_2_inicio'],
            'bimestre_3_inicio' => ['required', 'date'],
            'bimestre_3_fin' => ['required', 'date', 'after_or_equal:bimestre_3_inicio'],
            'tipo_periodo' => ['required', 'in:bimestre,trimestre'],
            'bimestre_4_inicio' => ['required_if:tipo_periodo,bimestre', 'nullable', 'date'],
            'bimestre_4_fin' => ['required_if:tipo_periodo,bimestre', 'nullable', 'date', 'after_or_equal:bimestre_4_inicio'],
        ]);

        $errores = $this->validarRangosPeriodos($data);
        if (!empty($errores)) {
            return back()->withInput()->withErrors($errores);
        }

        DB::transaction(function () use ($data) {
            $anio = AnioEscolar::create([
                'nombre' => $data['nombre'],
                'tipo_periodo' => $data['tipo_periodo'],
                'fecha_inicio' => $data['fecha_inicio'],
                'fecha_fin' => $data['fecha_fin'],
                'activo' => false,
            ]);

            $codigoBase = trim((string) $anio->nombre);
            $hoy = Carbon::today();
            $periodos = [
                [
                    'codigo' => $codigoBase . '-0',
                    'nombre' => 'Vacacional',
                    'fecha_inicio' => $data['periodo_0_inicio'],
                    'fecha_fin' => $data['periodo_0_fin'],
                    'es_vacacional' => true,
                    'orden' => 0,
                ],
                [
                    'codigo' => $codigoBase . '-1',
                    'nombre' => 'Periodo 1',
                    'fecha_inicio' => $data['periodo_1_inicio'],
                    'fecha_fin' => $data['periodo_1_fin'],
                    'es_vacacional' => false,
                    'orden' => 1,
                ],
                [
                    'codigo' => $codigoBase . '-2',
                    'nombre' => 'Periodo 2',
                    'fecha_inicio' => $data['periodo_2_inicio'],
                    'fecha_fin' => $data['periodo_2_fin'],
                    'es_vacacional' => false,
                    'orden' => 2,
                ],
            ];

            $activoAsignado = false;
            foreach ($periodos as &$periodo) {
                $inicio = Carbon::parse($periodo['fecha_inicio']);
                $fin = Carbon::parse($periodo['fecha_fin']);
                $esActivo = !$activoAsignado && $hoy->between($inicio, $fin);
                $periodo['activo'] = $esActivo;
                $activoAsignado = $activoAsignado || $esActivo;
            }
            unset($periodo);

            if (!$activoAsignado && isset($periodos[1])) {
                $periodos[1]['activo'] = true;
            }

            $anio->periodosAcademicos()->createMany($periodos);

            $etapa = $data['tipo_periodo'] === 'trimestre' ? 'Trimestre' : 'Bimestre';
            $cantidad = $data['tipo_periodo'] === 'trimestre' ? 3 : 4;
            $bimestres = [];
            for ($i = 1; $i <= $cantidad; $i++) {
                $bimestres[] = [
                    'nombre' => $etapa . ' ' . $i,
                    'fecha_inicio' => $data["bimestre_{$i}_inicio"],
                    'fecha_fin' => $data["bimestre_{$i}_fin"],
                ];
            }

            foreach ($bimestres as $bimestre) {
                $anio->bimestres()->create($bimestre);
            }
        });

        return redirect()
            ->route('admin-sistema.anios-escolares.index')
            ->with('status', 'Ano escolar creado.');
    }

    /** Edita nombre, fechas, periodos y etapas de un año ya creado, sin perder lo que depende de él. */
    public function update(Request $request, AnioEscolar $anioEscolar)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:50', Rule::unique('anios_escolares', 'nombre')->ignore($anioEscolar->id)],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'periodo_0_inicio' => ['required', 'date'],
            'periodo_0_fin' => ['required', 'date', 'after_or_equal:periodo_0_inicio'],
            'periodo_1_inicio' => ['required', 'date'],
            'periodo_1_fin' => ['required', 'date', 'after_or_equal:periodo_1_inicio'],
            'periodo_2_inicio' => ['required', 'date'],
            'periodo_2_fin' => ['required', 'date', 'after_or_equal:periodo_2_inicio'],
            'bimestre_1_inicio' => ['required', 'date'],
            'bimestre_1_fin' => ['required', 'date', 'after_or_equal:bimestre_1_inicio'],
            'bimestre_2_inicio' => ['required', 'date'],
            'bimestre_2_fin' => ['required', 'date', 'after_or_equal:bimestre_2_inicio'],
            'bimestre_3_inicio' => ['required', 'date'],
            'bimestre_3_fin' => ['required', 'date', 'after_or_equal:bimestre_3_inicio'],
            'tipo_periodo' => ['required', 'in:bimestre,trimestre'],
            'bimestre_4_inicio' => ['required_if:tipo_periodo,bimestre', 'nullable', 'date'],
            'bimestre_4_fin' => ['required_if:tipo_periodo,bimestre', 'nullable', 'date', 'after_or_equal:bimestre_4_inicio'],
        ]);

        $errores = $this->validarRangosPeriodos($data);
        if (!empty($errores)) {
            return back()->withInput()->withErrors($errores)->with('editar_anio', $anioEscolar->id);
        }

        $cantidad = $data['tipo_periodo'] === 'trimestre' ? 3 : 4;
        $tieneNotas = DB::table('registro_notas')->where('anio_escolar_id', $anioEscolar->id)->exists();
        if ($tieneNotas && $data['tipo_periodo'] !== $anioEscolar->tipo_periodo && $anioEscolar->bimestres()->count() > $cantidad) {
            return back()->withInput()->with('editar_anio', $anioEscolar->id)
                ->withErrors(['tipo_periodo' => 'Este año ya tiene notas registradas: no se puede reducir el número de etapas.']);
        }

        DB::transaction(function () use ($data, $anioEscolar, $cantidad) {
            $anioEscolar->update([
                'nombre' => $data['nombre'],
                'tipo_periodo' => $data['tipo_periodo'],
                'fecha_inicio' => $data['fecha_inicio'],
                'fecha_fin' => $data['fecha_fin'],
            ]);

            // Los periodos se actualizan en su sitio (conservan su id) porque horarios, notas y asistencias dependen de ellos.
            $nombres = [0 => 'Vacacional', 1 => 'Periodo 1', 2 => 'Periodo 2'];
            $codigoBase = trim((string) $anioEscolar->nombre);
            $activo = $anioEscolar->periodosAcademicos()->where('activo', true)->exists();
            foreach ($nombres as $orden => $nombre) {
                $periodo = $anioEscolar->periodosAcademicos()->where('orden', $orden)->first()
                    ?? $anioEscolar->periodosAcademicos()->make(['orden' => $orden, 'activo' => !$activo && $orden === 1]);
                $periodo->fill([
                    'codigo' => $codigoBase . '-' . $orden,
                    'nombre' => $nombre,
                    'fecha_inicio' => $data["periodo_{$orden}_inicio"],
                    'fecha_fin' => $data["periodo_{$orden}_fin"],
                    'es_vacacional' => $orden === 0,
                ])->save();
            }

            $etapa = $data['tipo_periodo'] === 'trimestre' ? 'Trimestre' : 'Bimestre';
            $existentes = $anioEscolar->bimestres()->orderBy('id')->get();
            for ($i = 1; $i <= $cantidad; $i++) {
                $valores = [
                    'nombre' => $etapa . ' ' . $i,
                    'fecha_inicio' => $data["bimestre_{$i}_inicio"],
                    'fecha_fin' => $data["bimestre_{$i}_fin"],
                ];
                $actual = $existentes->get($i - 1);
                $actual ? $actual->update($valores) : $anioEscolar->bimestres()->create($valores);
            }
            foreach ($existentes->slice($cantidad) as $sobrante) {
                $sobrante->delete();
            }
        });

        return redirect()
            ->route('admin-sistema.anios-escolares.index')
            ->with('status', "Año escolar {$anioEscolar->nombre} actualizado.");
    }

    public function activar(AnioEscolar $anioEscolar)
    {
        DB::transaction(function () use ($anioEscolar) {
            AnioEscolar::where('activo', true)->update(['activo' => false]);
            $anioEscolar->update(['activo' => true]);
        });

        return redirect()
            ->route('admin-sistema.anios-escolares.index')
            ->with('status', 'Año escolar activado. Si aún no pasaste a los alumnos al siguiente grado, usa «Promover alumnos» en este año.');
    }

    /**
     * Abre o cierra la campana de admision publicada en el sitio web.
     * Solo un anio puede estar abierto a la vez: la portada apunta a uno.
     */
    public function campanaAdmision(Request $request, AnioEscolar $anioEscolar)
    {
        $data = $request->validate([
            'admision_abierta' => ['required', 'boolean'],
            'admision_cierre'  => ['nullable', 'date', 'after_or_equal:today'],
            'admision_mensaje' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($anioEscolar, $data) {
            if ($data['admision_abierta']) {
                AnioEscolar::where('id', '!=', $anioEscolar->id)
                    ->where('admision_abierta', true)
                    ->update(['admision_abierta' => false]);
            }

            $anioEscolar->update([
                'admision_abierta' => (bool) $data['admision_abierta'],
                'admision_cierre'  => $data['admision_cierre'] ?? null,
                'admision_mensaje' => $data['admision_mensaje'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin-sistema.anios-escolares.index')
            ->with('status', $data['admision_abierta']
                ? "Pre-inscripcion web abierta para el {$anioEscolar->nombre}."
                : "Pre-inscripcion web cerrada para el {$anioEscolar->nombre}.");
    }

    private function validarRangosPeriodos(array $data): array
    {
        $errores = [];

        $anioInicio = Carbon::parse($data['fecha_inicio'])->startOfDay();
        $anioFin = Carbon::parse($data['fecha_fin'])->startOfDay();

        $periodos = [
            [
                'key' => 'periodo_0',
                'label' => 'Periodo 0 (Vacacional)',
                'inicio' => Carbon::parse($data['periodo_0_inicio'])->startOfDay(),
                'fin' => Carbon::parse($data['periodo_0_fin'])->startOfDay(),
            ],
            [
                'key' => 'periodo_1',
                'label' => 'Periodo 1',
                'inicio' => Carbon::parse($data['periodo_1_inicio'])->startOfDay(),
                'fin' => Carbon::parse($data['periodo_1_fin'])->startOfDay(),
            ],
            [
                'key' => 'periodo_2',
                'label' => 'Periodo 2',
                'inicio' => Carbon::parse($data['periodo_2_inicio'])->startOfDay(),
                'fin' => Carbon::parse($data['periodo_2_fin'])->startOfDay(),
            ],
        ];

        foreach ($periodos as $periodo) {
            if ($periodo['inicio']->lt($anioInicio)) {
                $errores[$periodo['key'] . '_inicio'] = "{$periodo['label']} inicia antes del ano escolar.";
            }

            if ($periodo['fin']->gt($anioFin)) {
                $errores[$periodo['key'] . '_fin'] = "{$periodo['label']} termina despues del ano escolar.";
            }
        }

        for ($i = 0; $i < count($periodos); $i++) {
            for ($j = $i + 1; $j < count($periodos); $j++) {
                $a = $periodos[$i];
                $b = $periodos[$j];

                if ($this->rangosSeTraslapan($a['inicio'], $a['fin'], $b['inicio'], $b['fin'])) {
                    $errores[$b['key'] . '_inicio'] = "{$b['label']} se traslapa con {$a['label']}.";
                }
            }
        }

        if ($periodos[0]['inicio']->gt($periodos[1]['inicio'])) {
            $errores['periodo_1_inicio'] = 'Periodo 1 debe iniciar despues de Periodo 0.';
        }

        if ($periodos[1]['inicio']->gt($periodos[2]['inicio'])) {
            $errores['periodo_2_inicio'] = 'Periodo 2 debe iniciar despues de Periodo 1.';
        }

        return $errores;
    }

    private function rangosSeTraslapan(Carbon $inicioA, Carbon $finA, Carbon $inicioB, Carbon $finB): bool
    {
        return $inicioA->lte($finB) && $inicioB->lte($finA);
    }
}
