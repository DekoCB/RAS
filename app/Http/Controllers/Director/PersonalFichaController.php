<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Docente;
use App\Models\IngresoEgreso;
use App\Models\User;
use App\Services\PersonalPlanilla;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Ficha laboral, asistencia mensual y pagos/adelantos del personal docente. */
class PersonalFichaController extends Controller
{
    private const TIPOS_PAGO = ['adelanto' => 'Adelanto', 'pago' => 'Pago', 'prestamo' => 'Préstamo', 'descuento' => 'Descuento'];
    private const METODOS = ['Efectivo', 'Yape', 'Plin', 'Transferencia'];

    public function __construct()
    {
        $this->middleware('permission:usuarios.gestionar');
    }

    /** Tipos de personal: los tres primeros tienen usuario en el sistema; el resto es personal sin acceso. */
    public const TIPOS = [
        'Docente' => ['Profesor(a)', true], 'Auxiliar' => ['Auxiliar', true], 'Secretaria' => ['Secretaria', true],
        'Administrativo' => ['Administrativo', false], 'Limpieza' => ['Personal de limpieza', false], 'Otro' => ['Otro', false],
    ];

    public function nuevo()
    {
        $codigo = 'DOC-' . str_pad((string) ((\App\Models\Docente::withoutGlobalScopes()->max('id') ?? 0) + 1), 5, '0', STR_PAD_LEFT);

        return view('director.personal.nuevo', ['tipos' => self::TIPOS, 'codigo' => $codigo]);
    }

    public function crear(Request $request)
    {
        $tipo = $request->input('tipo');
        abort_unless(isset(self::TIPOS[$tipo]), 422);
        $conAcceso = self::TIPOS[$tipo][1];

        $data = $request->validate([
            'tipo' => ['required'],
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'documento' => ['required', 'string', 'max:20', Rule::unique('docentes', 'dni')],
            'direccion' => ['nullable', 'string', 'max:255'],
            'email' => [$conAcceso ? 'required' : 'nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'telefono' => ['nullable', 'string', 'max:30'],
            'usuario' => [$conAcceso ? 'required' : 'nullable', 'string', 'regex:/^[A-Za-z0-9 ._-]{4,20}$/', Rule::unique('users', 'dni')],
            'clave' => ['nullable', 'string', 'min:6', 'max:60'],
            'especialidad' => ['nullable', 'string', 'max:120'],
            'sueldo' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'cuenta' => ['nullable', 'string', 'max:40'],
            'afp' => ['nullable', 'string', 'max:60'],
            'seguro' => ['nullable', 'string', 'max:60'],
            'fecha_planilla' => ['nullable', 'date'],
            'estado' => ['required', 'in:activo,inactivo'],
            'fecha_cese' => ['nullable', 'date'],
            'motivo_cese' => ['nullable', 'string', 'max:255'],
            'observacion' => ['nullable', 'string', 'max:1500'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ], ['usuario.regex' => 'El usuario debe tener entre 4 y 20 caracteres (letras, numeros, punto, guion).']);

        $user = null;
        DB::transaction(function () use ($data, $request, $tipo, $conAcceso, &$user) {
            $foto = $request->hasFile('foto') ? $request->file('foto')->store('avatars', 'public') : null;
            if ($conAcceso) {
                $user = User::create([
                    'name' => trim($data['nombres'] . ' ' . $data['apellidos']),
                    'email' => $data['email'],
                    'dni' => $data['usuario'],
                    'password' => $data['clave'] ?: $data['documento'],
                    'avatar_path' => $foto,
                ]);
                $user->assignRole($tipo);
            }

            $docente = \App\Models\Docente::create([
                'user_id' => $user?->id, 'tipo_personal' => $tipo,
                'nombres' => $data['nombres'], 'apellidos' => $data['apellidos'], 'dni' => $data['documento'],
                'direccion' => $data['direccion'] ?? null, 'telefono' => $data['telefono'] ?? null, 'especialidad' => $data['especialidad'] ?? null,
                'sueldo' => $data['sueldo'] ?? 0, 'cuenta' => $data['cuenta'] ?? null, 'afp' => $data['afp'] ?? null, 'seguro' => $data['seguro'] ?? null,
                'fecha_planilla' => $data['fecha_planilla'] ?? null, 'estado' => $data['estado'],
                'fecha_cese' => $data['fecha_cese'] ?? null, 'motivo_cese' => $data['motivo_cese'] ?? null, 'observacion' => $data['observacion'] ?? null,
                'foto_path' => $conAcceso ? null : $foto,
            ]);
            $docente->codigo = 'DOC-' . str_pad((string) $docente->id, 5, '0', STR_PAD_LEFT);
            $docente->carnet_codigo = 'RAS-DOC-' . strtoupper(\Illuminate\Support\Str::random(8));
            $docente->save();
        });

        return $user
            ? redirect()->route('director.personal.ficha', $user)->with('status', 'Personal registrado.')
            : redirect()->route('director.personal.index')->with('status', 'Personal registrado (sin acceso al sistema).');
    }

    public function ficha(User $user)
    {
        $docente = $this->docente($user);

        return view('director.personal.ficha', [
            'user' => $user,
            'docente' => $docente,
            'esAuxiliar' => $user->hasRole('Auxiliar'),
            'tipoEtiqueta' => strtoupper($docente->tipo_personal ? (self::TIPOS[$docente->tipo_personal][0] ?? $docente->tipo_personal) : ($user->roles->pluck('name')->first() === 'Docente' ? 'Profesor(a)' : (string) $user->roles->pluck('name')->first())),
        ]);
    }

    public function guardarFicha(Request $request, User $user)
    {
        $docente = $this->docente($user);

        $data = $request->validate([
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'documento' => ['nullable', 'string', 'max:20', Rule::unique('docentes', 'dni')->ignore($docente->id)],
            'direccion' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'telefono' => ['nullable', 'string', 'max:30'],
            'usuario' => ['required', 'string', 'regex:/^[A-Za-z0-9 ._-]{4,20}$/', Rule::unique('users', 'dni')->ignore($user->id)],
            'clave' => ['nullable', 'string', 'min:6', 'max:60'],
            'especialidad' => ['nullable', 'string', 'max:120'],
            'sueldo' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'cuenta' => ['nullable', 'string', 'max:40'],
            'afp' => ['nullable', 'string', 'max:60'],
            'seguro' => ['nullable', 'string', 'max:60'],
            'fecha_planilla' => ['nullable', 'date'],
            'estado' => ['required', 'in:activo,inactivo'],
            'fecha_cese' => ['nullable', 'date'],
            'motivo_cese' => ['nullable', 'string', 'max:255'],
            'observacion' => ['nullable', 'string', 'max:1500'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ], [
            'usuario.regex' => 'El usuario debe tener entre 4 y 20 caracteres (letras, numeros, punto, guion).',
        ]);

        DB::transaction(function () use ($data, $user, $docente, $request) {
            $docente->update([
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'dni' => $data['documento'] ?: null,
                'direccion' => $data['direccion'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'especialidad' => $data['especialidad'] ?? null,
                'sueldo' => $data['sueldo'] ?? 0,
                'cuenta' => $data['cuenta'] ?? null,
                'afp' => $data['afp'] ?? null,
                'seguro' => $data['seguro'] ?? null,
                'fecha_planilla' => $data['fecha_planilla'] ?? null,
                'estado' => $data['estado'],
                'fecha_cese' => $data['fecha_cese'] ?? null,
                'motivo_cese' => $data['motivo_cese'] ?? null,
                'observacion' => $data['observacion'] ?? null,
            ]);

            $usuario = [
                'name' => trim($data['nombres'] . ' ' . $data['apellidos']),
                'email' => $data['email'],
                'dni' => $data['usuario'],
            ];
            if (!empty($data['clave'])) {
                $usuario['password'] = $data['clave'];
            }
            if ($request->hasFile('foto')) {
                if ($user->avatar_path) {
                    Storage::disk('public')->delete($user->avatar_path);
                }
                $usuario['avatar_path'] = $request->file('foto')->store('avatars', 'public');
            }
            $user->update($usuario);
        });

        return redirect()->route('director.personal.ficha', $user)->with('status', 'Ficha guardada.');
    }

    public function asistencias(Request $request, User $user)
    {
        [$anio, $mes] = $this->mes($request);
        $resumen = PersonalPlanilla::resumenMes($user, $anio, $mes);

        return view('director.personal.asistencias', [
            'user' => $user,
            'docente' => $this->docente($user),
            'anio' => $anio,
            'mes' => $mes,
            'resumen' => $resumen,
            'primerDia' => Carbon::create($anio, $mes, 1)->dayOfWeekIso,
        ]);
    }

    public function pagos(Request $request, User $user)
    {
        [$anio, $mes] = $this->mes($request);
        $docente = $this->docente($user);
        $inicio = Carbon::parse($request->input('fecha1', Carbon::create($anio, $mes, 1)->toDateString()))->startOfDay();
        $fin = Carbon::parse($request->input('fecha2', Carbon::create($anio, $mes, 1)->endOfMonth()->toDateString()))->endOfDay();

        $resumen = PersonalPlanilla::resumenMes($user, $inicio->year, $inicio->month);
        $movimientos = DB::table('personal_pagos')->where('user_id', $user->id)
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->orderBy('fecha')->orderBy('id')->get();

        $abonos = $movimientos->whereIn('tipo', ['adelanto', 'pago', 'prestamo'])->sum('monto');
        $descuentosManuales = $movimientos->where('tipo', 'descuento')->sum('monto');
        $descuentoAuto = $resumen['descuento_falta'] + $resumen['descuento_tardanza'];
        $neto = max(0, $resumen['sueldo'] - $descuentoAuto - $descuentosManuales);

        return view('director.personal.pagos', [
            'user' => $user,
            'docente' => $docente,
            'anio' => $inicio->year,
            'mes' => $inicio->month,
            'inicio' => $inicio,
            'fin' => $fin,
            'resumen' => $resumen,
            'movimientos' => $movimientos,
            'abonos' => $abonos,
            'descuentosManuales' => $descuentosManuales,
            'descuentoAuto' => $descuentoAuto,
            'neto' => $neto,
            'saldo' => round($neto - $abonos, 2),
            'config' => PersonalPlanilla::config(),
            'tipos' => self::TIPOS_PAGO,
            'metodos' => self::METODOS,
        ]);
    }

    public function guardarPago(Request $request, User $user)
    {
        $data = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(self::TIPOS_PAGO))],
            'fecha' => ['required', 'date'],
            'detalle' => ['nullable', 'string', 'max:255'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'metodo_pago' => ['nullable', Rule::in(self::METODOS)],
        ]);

        DB::transaction(function () use ($data, $user, $request) {
            $pagoId = DB::table('personal_pagos')->insertGetId([
                'user_id' => $user->id, 'tipo' => $data['tipo'], 'fecha' => $data['fecha'], 'detalle' => $data['detalle'] ?? null,
                'monto' => $data['monto'], 'metodo_pago' => $data['metodo_pago'] ?? 'Efectivo', 'registrado_por' => $request->user()->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            // Lo que sale de caja (adelanto, pago, prestamo) tambien queda como egreso para el contador.
            if ($data['tipo'] !== 'descuento') {
                $anio = AnioEscolar::where('activo', true)->value('id');
                $egreso = IngresoEgreso::create([
                    'tipo' => 'egreso', 'subtipo' => 'pago_docente', 'categoria' => 'salarios',
                    'concepto' => self::TIPOS_PAGO[$data['tipo']] . ' - ' . $user->name . (! empty($data['detalle']) ? ' (' . $data['detalle'] . ')' : ''),
                    'monto' => $data['monto'], 'fecha' => $data['fecha'], 'usuario_id' => $request->user()->id, 'anio_escolar_id' => $anio,
                    'metodo_pago' => $data['metodo_pago'] ?? 'Efectivo', 'tipo_comprobante' => 'Recibo',
                    'referencia' => 'personal_pago:' . $pagoId, 'docente_curso' => $user->name, 'estado' => 'registrado',
                ]);
                DB::table('personal_pagos')->where('id', $pagoId)->update(['ingreso_egreso_id' => $egreso->id]);
            }
        });

        return back()->with('status', 'Movimiento registrado.');
    }

    public function eliminarPago(Request $request, User $user, int $pago)
    {
        $fila = DB::table('personal_pagos')->where('id', $pago)->where('user_id', $user->id)->first();
        abort_unless($fila, 404);

        DB::transaction(function () use ($fila, $request) {
            if ($fila->ingreso_egreso_id) {
                IngresoEgreso::where('id', $fila->ingreso_egreso_id)->update([
                    'estado' => 'anulado', 'anulado_motivo' => 'Movimiento de personal eliminado',
                    'anulado_por' => $request->user()->id, 'anulado_en' => now(),
                ]);
            }
            DB::table('personal_pagos')->where('id', $fila->id)->delete();
        });

        return back()->with('status', 'Movimiento eliminado.');
    }

    public function guardarConfig(Request $request)
    {
        $data = $request->validate([
            'tolerancia_min' => ['required', 'integer', 'min:0', 'max:120'],
            'dias_mes' => ['required', 'integer', 'min:20', 'max:31'],
            'horas_dia' => ['required', 'numeric', 'min:1', 'max:12'],
        ]);
        DB::table('personal_config')->update($data + [
            'descontar_tardanza' => $request->boolean('descontar_tardanza'),
            'descontar_falta' => $request->boolean('descontar_falta'),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Reglas de descuento guardadas.');
    }

    private function docente(User $user): Docente
    {
        // Todo el personal del colegio; nunca alumnos ni padres de familia.
        abort_if($user->hasAnyRole(['Estudiante', 'PadreFamilia']) || ! $user->roles()->exists(), 404);

        return Docente::firstOrCreate(['user_id' => $user->id], [
            'nombres' => $user->name, 'apellidos' => '', 'estado' => 'activo',
        ]);
    }

    /** @return array{0: int, 1: int} */
    private function mes(Request $request): array
    {
        return [
            (int) $request->input('anio', now()->year),
            max(1, min(12, (int) $request->input('mes', now()->month))),
        ];
    }
}
