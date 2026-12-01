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

    public function usuarios(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));
        $users = User::with('roles')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('name', 'like', "%$q%")->orWhere('dni', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy('name')->limit(100)->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'dni' => $u->dni,
                'email' => $u->email,
                'roles' => $u->roles->pluck('name')->values(),
            ]);

        return response()->json(['usuarios' => $users]);
    }

    public function anios(): JsonResponse
    {
        return response()->json(['anios' => AnioEscolar::orderByDesc('fecha_inicio')->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'nombre' => $a->nombre,
                'fecha_inicio' => optional($a->fecha_inicio)->format('Y-m-d') ?? $a->fecha_inicio,
                'fecha_fin' => optional($a->fecha_fin)->format('Y-m-d') ?? $a->fecha_fin,
                'activo' => (bool) $a->activo,
            ])]);
    }

    public function cursos(): JsonResponse
    {
        return response()->json(['cursos' => Curso::orderBy('nombre')->get(['id', 'nombre', 'codigo'])]);
    }

    public function secciones(): JsonResponse
    {
        $rows = DB::table('secciones')
            ->join('grados', 'grados.id', '=', 'secciones.grado_id')
            ->join('anios_escolares', 'anios_escolares.id', '=', 'secciones.anio_escolar_id')
            ->where('anios_escolares.activo', true)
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
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('estudiantes.nombres', 'like', "%$q%")
                ->orWhere('estudiantes.apellidos', 'like', "%$q%")
                ->orWhere('estudiantes.dni', 'like', "%$q%")))
            ->orderByDesc('matriculas.id')->limit(100)
            ->get([
                'matriculas.id', 'matriculas.estado', 'matriculas.fecha_matricula',
                'estudiantes.nombres', 'estudiantes.apellidos', 'estudiantes.dni',
                'grados.nombre as grado', 'secciones.nombre as seccion',
            ]);

        return response()->json(['matriculas' => $rows]);
    }

    public function finanzas(): JsonResponse
    {
        $pagos = DB::table('pagos')->orderByDesc('fecha_pago')->limit(50)
            ->get(['id', 'monto', 'fecha_pago', 'metodo', 'estado']);
        $egresos = DB::table('ingresos_egresos')->where('tipo', 'egreso')->orderByDesc('fecha')->limit(50)
            ->get(['id', 'concepto', 'monto', 'fecha', 'estado']);

        return response()->json([
            'total_pagos' => (float) DB::table('pagos')->where('estado', '!=', 'anulado')->sum('monto'),
            'total_egresos' => (float) DB::table('ingresos_egresos')->where('tipo', 'egreso')->where('estado', '!=', 'anulado')->sum('monto'),
            'pagos' => $pagos,
            'egresos' => $egresos,
        ]);
    }
}
