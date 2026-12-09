<?php

namespace App\Http\Controllers\Secretaria;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\ConceptoPago;
use App\Models\Grado;
use App\Models\Seccion;
use App\Services\AuditoriaService;
use App\Services\RegistroAuxiliar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Cambia de una vez el monto de las mensualidades (u otro concepto) pendientes de un grupo de alumnos. */
class MensualidadMasivaController extends Controller
{
    public function index(Request $request)
    {
        $f = $this->filtros($request);
        $conceptos = ConceptoPago::orderBy('nombre')->get(['id', 'nombre']);
        $resumen = null;

        if ($request->boolean('previa') && $f['concepto']) {
            $base = $this->consulta($f);
            $nuevo = fn ($monto) => $this->nuevoMonto((float) $monto, $f);
            $filas = (clone $base)->orderBy('estudiantes.apellidos')->orderBy('estudiantes.nombres')->orderBy('deudas.fecha_vencimiento')
                ->get(['deudas.id', 'deudas.periodo', 'deudas.monto', 'deudas.saldo', 'deudas.fecha_vencimiento', 'estudiantes.apellidos', 'estudiantes.nombres', 'grados.nombre as grado', 'secciones.nombre as seccion']);
            $resumen = [
                'cantidad' => $filas->count(),
                'alumnos' => $filas->pluck('apellidos')->count() ? DB::table('deudas')->whereIn('id', $filas->pluck('id'))->distinct()->count('matricula_id') : 0,
                'actual' => round((float) $filas->sum('monto'), 2),
                'nuevo' => round((float) $filas->sum(fn ($x) => $nuevo($x->monto)), 2),
                'muestra' => $filas->take(15)->map(fn ($x) => (object) ['alumno' => $x->apellidos . ', ' . $x->nombres, 'grado' => $x->grado . ' ' . $x->seccion, 'periodo' => $x->periodo, 'monto' => $x->monto, 'nuevo' => $nuevo($x->monto)]),
            ];
        }

        return view('secretaria.pagos.mensualidades', [
            'f' => $f, 'conceptos' => $conceptos, 'resumen' => $resumen,
            'grados' => Grado::orderBy('orden')->get(),
            'secciones' => Seccion::with('grado')->where('anio_escolar_id', $f['anio'])->orderBy('grado_id')->orderBy('nombre')->get(),
            'meses' => RegistroAuxiliar::MESES + [1 => 'Enero', 2 => 'Febrero'],
            'anio' => AnioEscolar::find($f['anio']),
            'rp' => $request->user()->hasRole('SuperAdmin') ? 'admin-sistema.' : 'secretaria.',
        ]);
    }

    public function aplicar(Request $request)
    {
        $f = $this->filtros($request);
        $request->validate(['concepto' => 'required|integer', 'valor' => 'required|numeric|min:0|max:99999', 'modo' => 'required|in:monto,porcentaje']);
        abort_if($f['modo'] === 'monto' && $f['valor'] <= 0, 422);

        $n = 0;
        DB::transaction(function () use ($f, &$n) {
            $this->consulta($f)->orderBy('deudas.id')->select('deudas.id', 'deudas.monto', 'deudas.saldo')->get()->each(function ($d) use ($f, &$n) {
                $nuevo = $this->nuevoMonto((float) $d->monto, $f);
                $pagado = max(0, (float) $d->monto - (float) $d->saldo);
                DB::table('deudas')->where('id', $d->id)->update(['monto' => $nuevo, 'saldo' => max(0, round($nuevo - $pagado, 2)), 'updated_at' => now()]);
                $n++;
            });
        });

        AuditoriaService::log($request->user()->id, 'modificar_mensualidades', 'deudas', 0, ['filtros' => $f, 'modificadas' => $n], $request);

        return redirect()->route(($request->user()->hasRole('SuperAdmin') ? 'admin-sistema.' : 'secretaria.') . 'pagos.mensualidades')
            ->with('status', "Se actualizaron {$n} cuotas pendientes.");
    }

    private function filtros(Request $request): array
    {
        $anio = $request->integer('anio_escolar_id') ?: AnioEscolar::where('activo', true)->value('id');
        $pension = ConceptoPago::where('nombre', 'like', 'Pensi%')->orderBy('id')->value('id');

        return [
            'anio' => $anio,
            'concepto' => $request->integer('concepto') ?: $pension,
            'nivel' => in_array($request->input('nivel'), ['Inicial', 'Primaria', 'Secundaria'], true) ? $request->input('nivel') : null,
            'grado' => $request->integer('grado_id') ?: null,
            'seccion' => $request->integer('seccion_id') ?: null,
            'meses' => array_values(array_filter(array_map('intval', (array) $request->input('meses', [])), fn ($m) => $m >= 1 && $m <= 12)),
            'modo' => $request->input('modo', 'monto') === 'porcentaje' ? 'porcentaje' : 'monto',
            'valor' => (float) $request->input('valor', 0),
        ];
    }

    private function consulta(array $f)
    {
        return DB::table('deudas')
            ->join('matriculas', 'matriculas.id', '=', 'deudas.matricula_id')
            ->join('estudiantes', 'estudiantes.id', '=', 'matriculas.estudiante_id')
            ->join('grados', 'grados.id', '=', 'matriculas.grado_id')
            ->join('secciones', 'secciones.id', '=', 'matriculas.seccion_id')
            ->where('deudas.anio_escolar_id', $f['anio'])->where('deudas.concepto_pago_id', $f['concepto'])->where('deudas.estado', 'pendiente')
            ->where(fn ($q) => $q->whereNull('estudiantes.estado')->orWhere('estudiantes.estado', '!=', 'inactivo'))
            ->when($f['nivel'], fn ($q) => $q->where('grados.nivel', $f['nivel']))
            ->when($f['grado'], fn ($q) => $q->where('matriculas.grado_id', $f['grado']))
            ->when($f['seccion'], fn ($q) => $q->where('matriculas.seccion_id', $f['seccion']))
            ->when($f['meses'], fn ($q) => $q->whereIn(DB::raw('MONTH(deudas.fecha_vencimiento)'), $f['meses']));
    }

    /** Monto nuevo: fijo, o el actual con el porcentaje (positivo sube, negativo baja). */
    private function nuevoMonto(float $actual, array $f): float
    {
        return $f['modo'] === 'monto' ? round($f['valor'], 2) : max(0, round($actual * (1 + $f['valor'] / 100), 2));
    }
}
