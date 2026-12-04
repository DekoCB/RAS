<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Curso;
use App\Models\Deuda;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminApiController extends Controller
{
    public function resumen(): JsonResponse
    {
        $pend = Deuda::whereIn('estado', ['pendiente', 'parcial']);

        return response()->json([
            'usuarios' => User::count(),
            'estudiantes' => Estudiante::count(),
            'matriculas' => Matricula::count(),
            'cursos' => Curso::count(),
            'deudas_pendientes' => (clone $pend)->count(),
            'saldo_por_cobrar' => (float) (clone $pend)->sum('saldo'),
            'total_pagado' => (float) DB::table('pagos')->where('estado', '!=', 'anulado')->sum('monto'),
            'anio_activo' => AnioEscolar::where('activo', true)->value('nombre'),
        ]);
    }

    public function filtros(): JsonResponse
    {
        $anio = AnioEscolar::where('activo', true)->value('id');

        return response()->json([
            'roles' => \Spatie\Permission\Models\Role::orderBy('name')->pluck('name'),
            'niveles' => DB::table('grados')->distinct()->orderBy('nivel')->pluck('nivel'),
            'grados' => DB::table('grados')->orderBy('orden')->get(['id', 'nombre', 'nivel']),
            'secciones' => DB::table('secciones')
                ->join('grados', 'grados.id', '=', 'secciones.grado_id')
                ->when($anio, fn ($q) => $q->where('secciones.anio_escolar_id', $anio))
                ->orderBy('grados.orden')->orderBy('secciones.nombre')
                ->get(['secciones.id', 'secciones.nombre', 'secciones.grado_id']),
            'metodos_pago' => DB::table('pagos')->whereNotNull('metodo')->distinct()->pluck('metodo'),
        ]);
    }

    public function usuarios(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));
        $role = $request->input('role');
        $users = User::with('roles')
            ->when($role, fn ($x) => $x->whereHas('roles', fn ($r) => $r->where('name', $role)))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('name', 'like', "%$q%")->orWhere('dni', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy('name')->limit(200)->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'dni' => $u->dni,
                'email' => $u->email,
                'roles' => $u->roles->pluck('name')->values(),
            ]);

        return response()->json(['usuarios' => $users]);
    }

    public function anios(Request $request): JsonResponse
    {
        return response()->json(['anios' => AnioEscolar::orderByDesc('fecha_inicio')
            ->when($request->filled('activo'), fn ($q) => $q->where('activo', $request->input('activo') === '1'))
            ->when($request->filled('q'), fn ($q) => $q->where('nombre', 'like', '%'.trim($request->input('q')).'%'))
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'nombre' => $a->nombre,
                'fecha_inicio' => optional($a->fecha_inicio)->format('Y-m-d') ?? $a->fecha_inicio,
                'fecha_fin' => optional($a->fecha_fin)->format('Y-m-d') ?? $a->fecha_fin,
                'activo' => (bool) $a->activo,
            ])]);
    }

    public function cursos(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));

        return response()->json(['cursos' => Curso::orderBy('nombre')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('nombre', 'like', "%$q%")->orWhere('codigo', 'like', "%$q%")))
            ->get(['id', 'nombre', 'codigo'])]);
    }

    public function secciones(Request $request): JsonResponse
    {
        $rows = DB::table('secciones')
            ->join('grados', 'grados.id', '=', 'secciones.grado_id')
            ->join('anios_escolares', 'anios_escolares.id', '=', 'secciones.anio_escolar_id')
            ->where('anios_escolares.activo', true)
            ->when($request->filled('nivel'), fn ($q) => $q->where('grados.nivel', $request->input('nivel')))
            ->when($request->filled('grado_id'), fn ($q) => $q->where('grados.id', $request->input('grado_id')))
            ->when($request->filled('turno'), fn ($q) => $q->where('secciones.turno', $request->input('turno')))
            ->orderBy('grados.orden')->orderBy('secciones.nombre')
            ->get(['secciones.id', 'grados.nombre as grado', 'grados.nivel', 'secciones.nombre as seccion', 'secciones.turno']);

        return response()->json(['secciones' => $rows]);
    }

    public function matriculas(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));
        $rows = DB::table('matriculas')
            ->join('estudiantes', 'estudiantes.id', '=', 'matriculas.estudiante_id')
            ->leftJoin('grados', 'grados.id', '=', 'matriculas.grado_id')
            ->leftJoin('secciones', 'secciones.id', '=', 'matriculas.seccion_id')
            ->when($request->filled('nivel'), fn ($x) => $x->where('grados.nivel', $request->input('nivel')))
            ->when($request->filled('grado_id'), fn ($x) => $x->where('matriculas.grado_id', $request->input('grado_id')))
            ->when($request->filled('seccion_id'), fn ($x) => $x->where('matriculas.seccion_id', $request->input('seccion_id')))
            ->when($request->filled('estado'), fn ($x) => $x->where('matriculas.estado', $request->input('estado')))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('estudiantes.nombres', 'like', "%$q%")
                ->orWhere('estudiantes.apellidos', 'like', "%$q%")
                ->orWhere('estudiantes.dni', 'like', "%$q%")))
            ->orderBy('estudiantes.apellidos')->limit(200)
            ->get([
                'matriculas.id', 'matriculas.estado', 'matriculas.fecha_matricula',
                'estudiantes.nombres', 'estudiantes.apellidos', 'estudiantes.dni',
                'grados.nombre as grado', 'secciones.nombre as seccion',
            ]);

        return response()->json(['matriculas' => $rows]);
    }

    public function finanzas(Request $request): JsonResponse
    {
        $ini = $request->input('fecha_inicio');
        $fin = $request->input('fecha_fin');

        $pagosQ = DB::table('pagos')
            ->when($ini, fn ($q) => $q->whereDate('fecha_pago', '>=', $ini))
            ->when($fin, fn ($q) => $q->whereDate('fecha_pago', '<=', $fin))
            ->when($request->filled('metodo'), fn ($q) => $q->where('metodo', $request->input('metodo')))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->input('estado')));

        $egresosQ = DB::table('ingresos_egresos')->where('tipo', 'egreso')
            ->when($ini, fn ($q) => $q->whereDate('fecha', '>=', $ini))
            ->when($fin, fn ($q) => $q->whereDate('fecha', '<=', $fin))
            ->when($request->filled('q'), fn ($q) => $q->where('concepto', 'like', '%'.trim($request->input('q')).'%'));

        return response()->json([
            'total_pagos' => (float) (clone $pagosQ)->where('estado', '!=', 'anulado')->sum('monto'),
            'total_egresos' => (float) (clone $egresosQ)->where('estado', '!=', 'anulado')->sum('monto'),
            'pagos' => (clone $pagosQ)->orderByDesc('fecha_pago')->limit(100)->get(['id', 'monto', 'fecha_pago', 'metodo', 'estado']),
            'egresos' => (clone $egresosQ)->orderByDesc('fecha')->limit(100)->get(['id', 'concepto', 'monto', 'fecha', 'estado']),
        ]);
    }
}
