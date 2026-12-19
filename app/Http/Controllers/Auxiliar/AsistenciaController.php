<?php

namespace App\Http\Controllers\Auxiliar;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asistencia;
use App\Models\AsistenciaDocente;
use App\Models\Estudiante;
use App\Models\PeriodoAcademico;
use App\Models\Seccion;
use App\Models\Matricula;
use App\Support\CarnetCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AsistenciaController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:asistencia.ver')->only(['index', 'historial']);
        $this->middleware('permission:asistencia.registrar')->only(['create', 'store', 'qr', 'scan']);
    }

    public function index()
    {
        $anio = AnioEscolar::where('activo', true)->first()
            ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
        $periodoActual = $anio ? PeriodoAcademico::actualParaAnio($anio->id) : null;

        // El auxiliar ve TODAS las secciones
        $seccionesAsignadas = Seccion::with(['grado', 'aula'])
            ->orderBy('grado_id')
            ->orderBy('nombre')
            ->get();

        return view('auxiliar.asistencias.index', compact('seccionesAsignadas', 'anio', 'periodoActual'));
    }

    public function create(Request $request)
    {
        $anio = AnioEscolar::where('activo', true)->first()
            ?? AnioEscolar::orderByDesc('fecha_inicio')->first();

        // El auxiliar ve TODAS las secciones
        $secciones = Seccion::with(['grado', 'aula'])
            ->orderBy('grado_id')
            ->orderBy('nombre')
            ->get();

        $seccionId = $request->input('seccion_id');
        $estudiantes = collect();
        $seccion = null;
        $mensajeFecha = null;
        $fechaSeleccionada = $request->input('fecha', date('Y-m-d'));
        $fechaHasta = $request->input('fecha_hasta');
        $existentes = [];
        $periodoAcademico = null;

        if ($seccionId) {
            $seccion = Seccion::with('grado')->find($seccionId);

            if ($seccion) {
                if (!$request->has('fecha')) {
                    $fechaCursor = $fechaSeleccionada;
                    while (Asistencia::where('seccion_id', $seccionId)
                        ->whereDate('fecha', $fechaCursor)
                        ->exists()
                    ) {
                        $fechaCursor = date('Y-m-d', strtotime($fechaCursor . ' +1 day'));
                    }
                    if ($fechaCursor !== $fechaSeleccionada) {
                        $fechaSeleccionada = $fechaCursor;
                        $mensajeFecha = 'La asistencia de hoy ya fue registrada. Se cargó la siguiente fecha disponible.';
                    }
                }

                $periodoAcademico = $anio
                    ? PeriodoAcademico::actualParaAnio($anio->id, $fechaSeleccionada)
                    : null;

                $estudiantes = Estudiante::habilitados()->whereHas('matriculas', function ($query) use ($seccionId, $anio, $periodoAcademico) {
                    $query->where('seccion_id', $seccionId);
                    if ($anio) $query->where('anio_escolar_id', $anio->id);
                    if ($periodoAcademico) $query->where('periodo_academico_id', $periodoAcademico->id);
                })->orderBy('apellidos')->get();

                // Estado ya registrado ese dia, para poder cambiarlo (por ejemplo de presente a tardanza)
                foreach (Asistencia::where('seccion_id', $seccionId)->whereDate('fecha', $fechaSeleccionada)->get() as $a) {
                    $e = $a->estadoNormalizado();
                    $existentes[$a->estudiante_id] = match (true) {
                        $a->esPermiso() => 'permiso',
                        $e === 'ausente' && $a->justificada => 'justificado',
                        $e === 'tarde' && $a->justificada => 'tarde_justificada',
                        $e === 'justificado' => 'justificado',
                        default => $e,
                    };
                }
            }
        }

        return view('auxiliar.asistencias.create', compact(
            'seccion', 'secciones', 'estudiantes', 'anio', 'fechaHasta', 'existentes',
            'fechaSeleccionada', 'mensajeFecha', 'periodoAcademico'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'anio_escolar_id'                  => ['required', 'exists:anios_escolares,id'],
            'seccion_id'                        => ['required', 'exists:secciones,id'],
            'fecha'                             => ['required', 'date'],
            'fecha_hasta'                       => ['nullable', 'date', 'after_or_equal:fecha'],
            'asistencias'                       => ['required', 'array'],
            'asistencias.*.estudiante_id'       => ['required', 'exists:estudiantes,id'],
            'asistencias.*.estado'              => ['required', 'in:presente,ausente,tarde,justificado,tarde_justificada,permiso'],
        ]);

        // Todos los alumnos enviados deben ser de la seccion elegida.
        $ids = collect($data['asistencias'])->pluck('estudiante_id')->unique();
        $deLaSeccion = \App\Models\Matricula::where('seccion_id', $data['seccion_id'])->where('anio_escolar_id', $data['anio_escolar_id'])
            ->whereIn('estudiante_id', $ids)->distinct()->count('estudiante_id');
        if ($deLaSeccion !== $ids->count()) {
            return back()->withInput()->withErrors(['seccion_id' => 'La lista no corresponde a la sección elegida. Vuelve a cargar los estudiantes.']);
        }

        // Un solo dia, o todos los dias habiles entre "desde" y "hasta". Lo ya registrado se actualiza (asi se corrige una tardanza o falta).
        $desde = Carbon::parse($data['fecha'])->startOfDay();
        $hasta = Carbon::parse($data['fecha_hasta'] ?? $data['fecha'])->startOfDay();
        if ($desde->diffInDays($hasta) > 62) {
            return back()->withInput()->withErrors(['fecha_hasta' => 'El rango no puede pasar de 62 dias.']);
        }
        $fechas = [];
        for ($d = $desde->copy(); $d <= $hasta; $d->addDay()) {
            if ($d->isWeekend() && ! $d->isSameDay($desde)) {
                continue;
            }
            $fechas[] = $d->toDateString();
        }

        $nuevas = 0;
        $actualizadas = 0;
        DB::transaction(function () use ($data, $request, $fechas, &$nuevas, &$actualizadas) {
            foreach ($fechas as $fecha) {
                foreach ($data['asistencias'] as $item) {
                    // 'justificado' = inasistencia justificada; 'tarde_justificada' = tardanza justificada
                    $permiso = $item['estado'] === 'permiso';
                    $justificada = $permiso || in_array($item['estado'], ['justificado', 'tarde_justificada'], true);
                    $estado = match ($item['estado']) {
                        'justificado', 'permiso' => 'ausente',
                        'tarde_justificada' => 'tarde',
                        default             => $item['estado'],
                    };

                    $registro = Asistencia::updateOrCreate(
                        ['seccion_id' => $data['seccion_id'], 'estudiante_id' => $item['estudiante_id'], 'fecha' => $fecha],
                        [
                            'anio_escolar_id'      => $data['anio_escolar_id'],
                            'estado'               => $estado,
                            'justificada'          => $justificada,
                            'justificacion_estado' => $justificada && ! $permiso ? 'aprobada' : null,
                            'justificacion_resuelta_por' => $justificada ? $request->user()->id : null,
                            'justificacion_resuelta_at'  => $justificada ? now() : null,
                            'registrado_por'       => $request->user()->id,
                        ]
                    );
                    if ($permiso !== ($registro->justificacion_motivo === 'Permiso')) {
                        $registro->update(['justificacion_motivo' => $permiso ? 'Permiso' : null]);
                    }
                    $registro->wasRecentlyCreated ? $nuevas++ : $actualizadas++;
                }
            }
        });

        $msg = 'Asistencia guardada: ' . count($fechas) . ' dia(s), ' . $nuevas . ' registro(s) nuevos' . ($actualizadas ? ' y ' . $actualizadas . ' actualizados.' : '.');

        return redirect()->route('auxiliar.asistencias.index')->with('status', $msg);
    }

    public function historial(Request $request)
    {
        $anio = AnioEscolar::where('activo', true)->first()
            ?? AnioEscolar::orderByDesc('fecha_inicio')->first();

        // El auxiliar ve TODAS las secciones
        $seccionesAsignadas = Seccion::with(['grado', 'aula'])
            ->orderBy('grado_id')
            ->orderBy('nombre')
            ->get();

        $seccionId = $request->input('seccion_id');
        $fecha     = $request->input('fecha');
        $seccionIds = $seccionesAsignadas->pluck('id');

        $asistenciasQuery = Asistencia::with(['estudiante', 'seccion.grado'])
            ->when($anio, fn($q) => $q->where('anio_escolar_id', $anio->id))
            ->when($seccionId, fn($q) => $q->where('seccion_id', $seccionId));

        $fechasDisponibles = Asistencia::query()
            ->when($anio, fn($q) => $q->where('anio_escolar_id', $anio->id))
            ->when($seccionId, fn($q) => $q->where('seccion_id', $seccionId))
            ->select('fecha')->distinct()->orderByDesc('fecha')->pluck('fecha');

        if ($fecha) {
            $asistenciasQuery->whereDate('fecha', $fecha);
        } else {
            $asistenciasQuery->whereRaw('1 = 0');
        }

        $asistencias = $asistenciasQuery
            ->orderByDesc('fecha')
            ->orderBy('estudiante_id')
            ->paginate(15)
            ->withQueryString();

        return view('auxiliar.asistencias.historial', compact(
            'asistencias', 'seccionesAsignadas', 'seccionId', 'fecha', 'fechasDisponibles', 'anio'
        ));
    }

    public function qr()
    {
        return view('auxiliar.asistencias.qr');
    }

    /**
     * Escaner unificado: el mismo QR sirve para alumnos y docentes (y demas
     * personal). Detecta a quien pertenece el carnet y registra su ingreso o
     * salida. Los alumnos quedan como Presente o Tardanza segun la hora.
     */
    public function scan(Request $request)
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'max:255'],
            'tipo'   => ['nullable', 'in:ENTRADA,SALIDA'],
        ]);

        $codigo = CarnetCode::normalize($data['codigo']);
        $movimiento = $data['tipo'] ?? 'ENTRADA';

        $anio = AnioEscolar::where('activo', true)->first();
        $ahora = Carbon::now('America/Lima');
        $hoy = $ahora->toDateString();
        $hora = $ahora->format('H:i:s');

        // 1) Alumno
        if ($estudiante = CarnetCode::findEstudiante($codigo)) {
            if (!$anio) {
                return response()->json(['ok' => false, 'message' => 'No hay año escolar activo.'], 422);
            }

            $matricula = Matricula::with(['grado', 'seccion'])
                ->where('anio_escolar_id', $anio->id)
                ->where('estudiante_id', $estudiante->id)
                ->orderByDesc('id')->first();

            if (!$matricula?->seccion_id) {
                return response()->json(['ok' => false, 'message' => 'El estudiante no tiene matrícula activa.'], 422);
            }

            $nombre = trim($estudiante->apellidos . ' ' . $estudiante->nombres);
            $detalle = trim(($matricula->grado?->nombre ?? '') . ' ' . ($matricula->seccion?->nombre ?? ''));
            $registro = Asistencia::where('estudiante_id', $estudiante->id)->whereDate('fecha', $hoy)->first();
            $base = ['tipo_persona' => 'alumno', 'nombre' => $nombre, 'detalle' => $detalle];

            if ($movimiento === 'SALIDA') {
                if (!$registro) {
                    return response()->json($base + ['ok' => false, 'message' => 'No tiene ingreso registrado hoy.'], 422);
                }
                if ($registro->hora_salida) {
                    return response()->json($base + ['ok' => false, 'message' => 'La salida ya fue registrada hoy.'], 409);
                }
                $registro->update(['hora_salida' => $hora]);

                return response()->json($base + ['ok' => true, 'movimiento' => 'SALIDA', 'estado' => 'Salida',
                    'hora' => substr($hora, 0, 5), 'message' => 'Salida registrada']);
            }

            if ($registro) {
                return response()->json($base + ['ok' => false, 'message' => 'Ya registrado hoy.'], 409);
            }

            $esTardanza = $this->llegoTarde($matricula->grado?->nivel, $ahora);
            Asistencia::create([
                'anio_escolar_id' => $anio->id,
                'seccion_id'      => $matricula->seccion_id,
                'estudiante_id'   => $estudiante->id,
                'fecha'           => $hoy,
                'estado'          => $esTardanza ? 'tarde' : 'presente',
                'hora_ingreso'    => $hora,
                'registrado_por'  => Auth::id(),
            ]);

            return response()->json($base + ['ok' => true, 'movimiento' => 'ENTRADA', 'estado' => $esTardanza ? 'Tardanza' : 'Presente',
                'hora' => substr($hora, 0, 5), 'message' => $esTardanza ? 'Ingreso registrado con tardanza' : 'Ingreso registrado']);
        }

        // 2) Docente
        if ($docente = CarnetCode::findDocente($codigo)) {
            $nombre = trim($docente->apellidos . ' ' . $docente->nombres);
            $base = ['tipo_persona' => 'docente', 'nombre' => $nombre, 'detalle' => $docente->especialidad ?: 'Docente'];

            if (($docente->estado ?? 'activo') !== 'activo') {
                return response()->json($base + ['ok' => false, 'message' => 'El docente está inactivo.'], 422);
            }

            $yaExiste = AsistenciaDocente::where('docente_id', $docente->id)->whereDate('fecha', $hoy)->where('tipo', $movimiento)->exists();
            if ($yaExiste) {
                return response()->json($base + ['ok' => false, 'message' => "Ya registrado hoy ($movimiento)."], 409);
            }

            AsistenciaDocente::create([
                'anio_escolar_id' => $anio?->id,
                'docente_id'      => $docente->id,
                'fecha'           => $hoy,
                'tipo'            => $movimiento,
                'registrado_por'  => Auth::id(),
            ]);

            return response()->json($base + ['ok' => true, 'movimiento' => $movimiento, 'estado' => $movimiento === 'ENTRADA' ? 'Ingreso' : 'Salida',
                'hora' => substr($hora, 0, 5), 'message' => $movimiento === 'ENTRADA' ? 'Ingreso de docente registrado' : 'Salida de docente registrada']);
        }

        // 3) Otro personal (secretaria, auxiliar, director)
        if ($personal = CarnetCode::findUser($codigo)) {
            $modelo = $personal->hasRole('Auxiliar') ? \App\Models\AsistenciaAuxiliar::class : \App\Models\AsistenciaSecretaria::class;
            $rol = $personal->roles->first()?->name ?? 'Personal';
            $base = ['tipo_persona' => 'personal', 'nombre' => $personal->name, 'detalle' => $rol];

            if ($modelo::where('user_id', $personal->id)->whereDate('fecha', $hoy)->where('tipo', $movimiento)->exists()) {
                return response()->json($base + ['ok' => false, 'message' => "Ya registrado hoy ($movimiento)."], 409);
            }

            $modelo::create([
                'anio_escolar_id' => $anio?->id,
                'user_id'         => $personal->id,
                'fecha'           => $hoy,
                'tipo'            => $movimiento,
                'registrado_por'  => Auth::id(),
            ]);

            return response()->json($base + ['ok' => true, 'movimiento' => $movimiento, 'estado' => $movimiento === 'ENTRADA' ? 'Ingreso' : 'Salida',
                'hora' => substr($hora, 0, 5), 'message' => 'Asistencia de personal registrada']);
        }

        return response()->json(['ok' => false, 'message' => 'Carnet no encontrado: ' . $codigo], 404);
    }

    /** Tardanza si llega despues de la hora de inicio del nivel + 10 minutos de tolerancia. */
    private function llegoTarde(?string $nivel, Carbon $ahora): bool
    {
        $inicio = $nivel ? \App\Models\HorarioEscolar::where('nivel', $nivel)->value('hora_inicio') : null;
        $limite = Carbon::parse($ahora->toDateString() . ' ' . ($inicio ?: '08:00:00'), 'America/Lima')->addMinutes(10);

        return $ahora->greaterThan($limite);
    }
}
