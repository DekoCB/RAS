<?php

namespace App\Services;

use App\Models\AnioEscolar;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Models\User;
use App\Support\AlcanceDocente;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cada quien ve solo sus grupos de WhatsApp. Si el grupo tiene personas elegidas, solo ellas (y su docente);
 * si no, segun grado, nivel y curso.
 */
class GruposVisibles
{
    public static function filtrar(User $user, Collection $grupos): Collection
    {
        return $user->hasRole('Estudiante') ? self::alumno($user, $grupos) : self::personal($user, $grupos);
    }

    private static function alumno(User $user, Collection $grupos): Collection
    {
        $estudiante = Estudiante::where('user_id', $user->id)->first();
        $seccion = $estudiante ? Matricula::where('estudiante_id', $estudiante->id)->where('estado', 'activa')->latest('id')->with('seccion.grado')->first()?->seccion : null;
        $cursos = $seccion ? DB::table('seccion_curso')->where('seccion_id', $seccion->id)->pluck('curso_id') : collect();

        return $grupos->filter(function ($g) use ($user, $seccion, $cursos) {
            if ($g->miembros->isNotEmpty()) {
                return $g->miembros->contains('id', $user->id);
            }
            if (! $seccion || ! in_array($g->tipo, ['alumnos', 'padres'], true) || ($g->curso_id && ! $cursos->contains($g->curso_id))) {
                return false;
            }

            return $g->grado_id ? (int) $g->grado_id === (int) $seccion->grado_id : (! $g->nivel || $g->nivel === $seccion->grado?->nivel);
        })->values();
    }

    private static function personal(User $user, Collection $grupos): Collection
    {
        $anio = AnioEscolar::where('activo', true)->value('id');
        $secciones = Seccion::with('grado')->whereIn('id', AlcanceDocente::seccionIds($user, $anio))->get();
        $dicta = DB::table('seccion_curso')->where('docente_id', $user->id)->when($anio, fn ($q) => $q->where('anio_escolar_id', $anio))->get(['seccion_id', 'curso_id']);
        $coordina = $user->getRoleNames()->contains(fn ($r) => str_starts_with($r, 'Coordinador'));

        return $grupos->filter(function ($g) use ($user, $secciones, $dicta, $coordina) {
            if ((int) $g->docente_id === (int) $user->id || $g->miembros->contains('id', $user->id)) {
                return true;
            }
            if ($g->miembros->isNotEmpty() || $g->docente_id) {
                return false;
            }
            if ($g->tipo === 'coordinadores') {
                return $coordina;
            }
            // Un grado que no corresponde al nivel elegido se ignora: manda el nivel.
            $grado = $g->grado && (! $g->nivel || $g->grado->nivel === $g->nivel) ? (int) $g->grado_id : null;
            $mias = $secciones->filter(fn ($s) => $grado ? (int) $s->grado_id === $grado : (! $g->nivel || $s->grado?->nivel === $g->nivel));
            if ($g->curso_id) {
                return $dicta->where('curso_id', $g->curso_id)->whereIn('seccion_id', $mias->pluck('id')->all())->isNotEmpty();
            }

            return $g->tipo === 'docentes' && $user->hasRole('Docente') && (($grado === null && ! $g->nivel) || $mias->isNotEmpty());
        })->values();
    }
}
