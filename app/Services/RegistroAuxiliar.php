<?php

namespace App\Services;

use App\Models\Competencia;
use App\Models\RegistroNota;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/** Reglas del registro auxiliar (hoja de calculo del colegio): logro por competencia, promedio del bimestre y nivel de logro. */
class RegistroAuxiliar
{
    public const BIMESTRES = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];

    public const MESES = [3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto', 9 => 'Setiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'];

    /** Mes 3-12 valido o null (todos los meses). */
    public static function mes($valor): ?int
    {
        $m = (int) $valor;

        return isset(self::MESES[$m]) ? $m : null;
    }

    /** Estudiantes habilitados con matricula activa en la seccion, por apellidos de la A a la Z. */
    public static function estudiantes(int $anioId, int $seccionId)
    {
        return DB::table('matriculas')->join('estudiantes', 'estudiantes.id', '=', 'matriculas.estudiante_id')
            ->where('matriculas.anio_escolar_id', $anioId)->where('matriculas.seccion_id', $seccionId)->where('matriculas.estado', 'activa')
            ->where(fn ($q) => $q->whereNull('estudiantes.estado')->orWhere('estudiantes.estado', '!=', 'inactivo'))
            ->orderBy('estudiantes.apellidos')->orderBy('estudiantes.nombres')
            ->get(['estudiantes.id', 'estudiantes.apellidos', 'estudiantes.nombres']);
    }

    /** Registro de un curso en una seccion: estructura, filas con calculo y resumen. Con $mes solo cuentan las notas registradas ese mes. */
    public static function armar(int $anioId, int $bimestre, \App\Models\Seccion $seccion, \App\Models\Curso $curso, ?int $mes = null): array
    {
        $estructura = self::estructura($curso->id, $seccion->grado->nivel);
        $alumnos = self::estudiantes($anioId, $seccion->id);
        $notas = RegistroNota::where('anio_escolar_id', $anioId)->where('bimestre', $bimestre)
            ->where('seccion_id', $seccion->id)->where('curso_id', $curso->id)
            ->when($mes, fn ($q) => $q->where('mes', $mes))->get()
            ->groupBy('estudiante_id')->map(fn ($g) => $g->pluck('valor', 'capacidad_id')->all());

        $filas = [];
        foreach ($alumnos as $a) {
            $valores = $notas[$a->id] ?? [];
            $filas[] = ['id' => $a->id, 'nombre' => trim($a->apellidos . ', ' . $a->nombres), 'valores' => $valores, 'calculo' => self::calcular($estructura, $valores)];
        }
        $docente = DB::table('seccion_curso')->join('users', 'users.id', '=', 'seccion_curso.docente_id')
            ->where('seccion_curso.anio_escolar_id', $anioId)->where('seccion_id', $seccion->id)->where('curso_id', $curso->id)
            ->orderByDesc('seccion_curso.periodo_academico_id')->value('users.name');

        return [
            'seccion' => $seccion, 'curso' => $curso, 'estructura' => $estructura, 'filas' => $filas, 'docente' => $docente,
            'resumen' => self::resumen(array_map(fn ($f) => $f['calculo']['promedio'], $filas), count($filas)),
            'estructuraTexto' => $estructura->map(fn ($c) => $c->nombre . "\n" . $c->capacidades->map(fn ($k) => '- ' . $k->nombre)->implode("\n"))->implode("\n"),
        ];
    }

    /** Competencias con capacidades de un curso en un nivel. */
    public static function estructura(int $cursoId, string $nivel): Collection
    {
        return Competencia::with('capacidades')
            ->where('curso_id', $cursoId)->where('nivel', $nivel)
            ->orderBy('orden')->get();
    }

    /** Redondeo de la hoja: .5 sube. */
    public static function redondear(float $v): int
    {
        return (int) floor($v + 0.5);
    }

    /** Calificacion cualitativa: AD 18-20, A 14-17, B 11-13, C 0-10. */
    public static function letra(?int $nota): string
    {
        if ($nota === null) {
            return '';
        }

        return match (true) {
            $nota >= 18 => 'AD',
            $nota >= 14 => 'A',
            $nota >= 11 => 'B',
            default => 'C',
        };
    }

    public static function nivelLogro(?int $promedio): string
    {
        if ($promedio === null || $promedio <= 0) {
            return '';
        }

        return match (true) {
            $promedio >= 17 => 'SATISFACTORIO',
            $promedio >= 10.5 => 'EN PROCESO',
            default => 'EN INICIO',
        };
    }

    /**
     * @param  Collection  $estructura  competencias con capacidades
     * @param  array<int,int|null>  $valores  capacidad_id => nota del estudiante
     * @return array{logros: array<int,int|null>, promedio: ?int, nivel: string}
     */
    public static function calcular(Collection $estructura, array $valores): array
    {
        $logros = [];
        foreach ($estructura as $comp) {
            $notas = [];
            foreach ($comp->capacidades as $cap) {
                $v = $valores[$cap->id] ?? null;
                if ($v !== null && $v !== '') {
                    $notas[] = (float) $v;
                }
            }
            $logros[$comp->id] = $notas ? self::redondear(array_sum($notas) / count($notas)) : null;
        }
        $con = array_filter($logros, fn ($l) => $l !== null);
        $promedio = $con ? self::redondear(array_sum($con) / count($con)) : null;

        return ['logros' => $logros, 'promedio' => $promedio, 'nivel' => self::nivelLogro($promedio)];
    }

    /** Pie de la hoja: puntaje, mayor/menor, evaluados, aprobados y distribucion por bandas. */
    public static function resumen(array $promedios, int $matriculados): array
    {
        $ev = array_values(array_filter($promedios, fn ($p) => $p !== null && $p > 0));
        $n = count($ev);
        $bandas = ['18 - 20' => 0, '14 - 17' => 0, '11 - 13' => 0, '0 - 10' => 0];
        foreach ($ev as $p) {
            $k = $p >= 18 ? '18 - 20' : ($p >= 14 ? '14 - 17' : ($p >= 11 ? '11 - 13' : '0 - 10'));
            $bandas[$k]++;
        }
        $aprob = count(array_filter($ev, fn ($p) => $p >= 11));
        $pct = fn ($x, $base) => $base ? round($x / $base * 100, 1) : 0;

        return [
            'puntaje' => array_sum($ev),
            'mayor' => $n ? max($ev) : null,
            'menor' => $n ? min($ev) : null,
            'promedio' => $n ? round(array_sum($ev) / $n, 2) : null,
            'matriculados' => $matriculados,
            'evaluados' => $n,
            'no_evaluados' => $matriculados - $n,
            'aprobados' => $aprob,
            'desaprobados' => $n - $aprob,
            'pct_evaluados' => $pct($n, $matriculados),
            'pct_no_evaluados' => $pct($matriculados - $n, $matriculados),
            'pct_aprobados' => $pct($aprob, $n),
            'pct_desaprobados' => $pct($n - $aprob, $n),
            'bandas' => array_map(fn ($c) => ['f' => $c, 'pct' => $pct($c, $n)], $bandas),
        ];
    }
}
