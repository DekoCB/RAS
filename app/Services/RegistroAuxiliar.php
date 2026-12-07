<?php

namespace App\Services;

use App\Models\Competencia;
use Illuminate\Support\Collection;

/** Reglas del registro auxiliar (hoja de calculo del colegio): logro por competencia, promedio del bimestre y nivel de logro. */
class RegistroAuxiliar
{
    public const BIMESTRES = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];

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
