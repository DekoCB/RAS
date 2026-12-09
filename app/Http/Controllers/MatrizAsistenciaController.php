<?php

namespace App\Http\Controllers;

use App\Models\AnioEscolar;
use App\Models\Asistencia;
use App\Models\Comunicado;
use App\Models\Seccion;
use App\Models\User;
use App\Services\PersonalPlanilla;
use App\Services\RegistroAuxiliar;
use App\Support\AlcanceDocente;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Registro de asistencia en matriz (persona x dia) para el personal y para los alumnos,
 * con rango de fechas y filtro por puntual, tardanza o falta.
 * Codigos: P puntual, T tardanza, F falta, J justificada, W fin de semana, H feriado, - sin registro.
 */
class MatrizAsistenciaController extends Controller
{
    private const MAX_DIAS = 62;

    public function docentes(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['SuperAdmin', 'Director']), 403);
        [$desde, $hasta, $dias] = $this->rango($request);
        $q = trim((string) $request->input('q', ''));

        $usuarios = User::role(['Docente', 'Auxiliar'])->with('docente')
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('dni', 'like', "%{$q}%")))
            ->ordenApellidos()->get();

        $filas = [];
        foreach ($usuarios as $u) {
            $cod = [];
            for ($m = $desde->copy()->startOfMonth(); $m <= $hasta; $m->addMonth()) {
                foreach (PersonalPlanilla::resumenMes($u, $m->year, $m->month)['dias'] as $d) {
                    $cod[$d['fecha']] = match ($d['estado']) {
                        'asistio' => 'P', 'tarde' => 'T', 'falta' => 'F', 'fin_semana' => 'W', 'feriado' => 'H', default => '-',
                    };
                }
            }
            $filas[] = $this->fila(trim(($u->docente?->apellidos ? $u->docente->apellidos . ', ' . $u->docente->nombres : $u->name)), $cod, $dias);
        }

        return $this->vista($request, 'docentes', $desde, $hasta, $dias, $filas, [
            'titulo' => 'Registro de asistencia del personal', 'columna' => 'Personal',
            'viejo' => route($request->user()->hasRole('SuperAdmin') ? 'admin-sistema.asistencias-docentes.index' : 'director.asistencias-docentes.index'),
        ]);
    }

    public function alumnos(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria', 'Docente', 'Auxiliar']), 403);
        $anio = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('id')->first();
        [$desde, $hasta, $dias] = $this->rango($request);
        $q = mb_strtolower(trim((string) $request->input('q', '')));

        $secciones = Seccion::with('grado')->where('anio_escolar_id', $anio?->id)
            ->when($user->hasAnyRole(['Docente']) && ! $user->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria']), fn ($w) => $w->whereIn('id', AlcanceDocente::seccionIds($user, $anio?->id)))
            ->get()->sortBy(fn ($s) => [$s->grado->nivel === 'Inicial' ? 0 : ($s->grado->nivel === 'Primaria' ? 1 : 2), $s->grado->orden, $s->nombre])->values();
        $seccionId = (int) $request->input('seccion_id') ?: ($secciones->first()?->id);
        $seccion = $secciones->firstWhere('id', $seccionId);

        $filas = [];
        if ($seccion) {
            $feriados = $this->feriados($desde, $hasta);
            $marcas = Asistencia::where('seccion_id', $seccion->id)->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->get()
                ->groupBy('estudiante_id');
            foreach (RegistroAuxiliar::estudiantes($anio->id, $seccion->id) as $a) {
                $nombre = trim($a->apellidos . ', ' . $a->nombres);
                if ($q !== '' && ! str_contains(mb_strtolower($nombre), $q)) {
                    continue;
                }
                $cod = [];
                foreach (($marcas[$a->id] ?? collect()) as $m) {
                    $e = $m->estadoNormalizado();
                    $cod[Carbon::parse($m->fecha)->toDateString()] = ($m->justificada || $e === 'justificado') ? 'J' : match ($e) { 'presente' => 'P', 'tarde' => 'T', 'ausente' => 'F', default => '-' };
                }
                foreach ($dias as $d) {
                    $f = $d->toDateString();
                    if (! isset($cod[$f])) {
                        $cod[$f] = $d->isWeekend() ? 'W' : (isset($feriados[$f]) ? 'H' : '-');
                    }
                }
                $filas[] = $this->fila($nombre, $cod, $dias);
            }
        }

        return $this->vista($request, 'alumnos', $desde, $hasta, $dias, $filas, [
            'titulo' => 'Registro de asistencia de alumnos', 'columna' => 'Alumno',
            'secciones' => $secciones, 'seccionId' => $seccion?->id,
            'viejo' => $user->hasAnyRole(['Secretaria', 'SuperAdmin']) ? route($user->hasRole('SuperAdmin') ? 'secretaria.asistencias.index' : 'secretaria.asistencias.index') : null,
        ]);
    }

    // ───────────────────────── apoyo ─────────────────────────

    /** @return array{0: Carbon, 1: Carbon, 2: array<int, Carbon>} */
    private function rango(Request $request): array
    {
        $parse = function ($v, $def) {
            try {
                return $v ? Carbon::parse($v)->startOfDay() : $def;
            } catch (\Throwable $e) {
                return $def;
            }
        };
        $hasta = $parse($request->input('fecha2'), now()->startOfDay());
        $desde = $parse($request->input('fecha1'), now()->startOfMonth()->startOfDay());
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        if ($desde->diffInDays($hasta) >= self::MAX_DIAS) {
            $desde = $hasta->copy()->subDays(self::MAX_DIAS - 1);
        }
        $dias = [];
        for ($d = $desde->copy(); $d <= $hasta; $d->addDay()) {
            $dias[] = $d->copy();
        }

        return [$desde, $hasta, $dias];
    }

    private function feriados(Carbon $desde, Carbon $hasta): array
    {
        $out = [];
        foreach (Comunicado::where('tipo', 'feriado')->whereNotNull('fecha_evento')->get() as $c) {
            for ($d = Carbon::parse($c->fecha_evento)->startOfDay(); $d <= Carbon::parse($c->fecha_fin ?? $c->fecha_evento); $d->addDay()) {
                $out[$d->toDateString()] = true;
            }
        }

        return $out;
    }

    private function fila(string $nombre, array $cod, array $dias): array
    {
        $c = ['P' => 0, 'T' => 0, 'F' => 0, 'J' => 0];
        $dia = [];
        foreach ($dias as $d) {
            $k = $d->toDateString();
            $x = $cod[$k] ?? '-';
            $dia[$k] = $x;
            if (isset($c[$x])) {
                $c[$x]++;
            }
        }

        return ['nombre' => $nombre, 'dias' => $dia, 'p' => $c['P'], 't' => $c['T'], 'f' => $c['F'], 'j' => $c['J']];
    }

    private function vista(Request $request, string $tipo, Carbon $desde, Carbon $hasta, array $dias, array $filas, array $extra)
    {
        $estado = in_array($request->input('estado'), ['P', 'T', 'F'], true) ? $request->input('estado') : '';
        if ($estado !== '') {
            $campo = ['P' => 'p', 'T' => 't', 'F' => 'f'][$estado];
            $filas = array_values(array_filter($filas, fn ($f) => $f[$campo] > 0));
        }

        return view('asistencias.matriz', $extra + [
            'tipo' => $tipo, 'desde' => $desde, 'hasta' => $hasta, 'dias' => $dias, 'filas' => $filas,
            'estado' => $estado, 'q' => (string) $request->input('q', ''),
            'sidebar' => match (true) {
                $request->user()->hasRole('SuperAdmin') => 'admin.partials.sidebar',
                $request->user()->hasRole('Director') => 'director.partials.sidebar',
                $request->user()->hasRole('Secretaria') => 'secretaria.partials.sidebar',
                $request->user()->hasRole('Auxiliar') => 'auxiliar.partials.sidebar',
                default => 'docente.partials.sidebar',
            },
            'cssRol' => match (true) {
                $request->user()->hasRole('SuperAdmin') => 'superadmin',
                $request->user()->hasRole('Director') => 'director',
                $request->user()->hasRole('Secretaria') => 'secretaria',
                $request->user()->hasRole('Auxiliar') => 'auxiliar',
                default => 'docente',
            },
        ]);
    }
}
