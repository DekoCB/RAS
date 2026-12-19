<?php

namespace App\Services;

use App\Models\Asistencia;
use App\Models\Seccion;
use App\Models\User;
use App\Support\AlcanceDocente;

/**
 * Quien ve y resuelve las justificaciones. Direccion, Secretaria y Auxiliar: todas.
 * Docentes: solo las de Inicial y Primaria de sus secciones (o dirigidas a ellos). Secundaria no.
 */
class Justificaciones
{
    public const GESTION = ['SuperAdmin', 'Director', 'Secretaria', 'Auxiliar'];

    public const NIVELES_DOCENTE = ['Inicial', 'Primaria'];

    public static function limitar($consulta, User $user)
    {
        if ($user->hasAnyRole(self::GESTION)) {
            return $consulta;
        }

        return $consulta
            ->whereHas('seccion.grado', fn ($g) => $g->whereIn('nivel', self::NIVELES_DOCENTE))
            ->where(fn ($w) => $w->whereIn('seccion_id', AlcanceDocente::seccionIds($user))->orWhere('justificacion_destinatario_id', $user->id));
    }

    public static function autorizar(User $user, Asistencia $asistencia): void
    {
        abort_unless(self::limitar(Asistencia::whereKey($asistencia->id), $user)->exists(), 403, 'Esta justificación no te corresponde.');
    }

    /** A quien puede dirigirla el alumno: direccion, secretaria y auxiliar; en Inicial y Primaria tambien sus docentes. */
    public static function destinatarios(?Seccion $seccion)
    {
        $gestion = User::role(['Director', 'Secretaria', 'Auxiliar'])->with('roles')->orderBy('name')->get(['id', 'name']);
        if (! $seccion || ! in_array($seccion->grado?->nivel, self::NIVELES_DOCENTE, true)) {
            return $gestion;
        }
        $ids = \DB::table('seccion_curso')->where('seccion_id', $seccion->id)->pluck('docente_id')
            ->merge(\DB::table('seccion_cotutores')->where('seccion_id', $seccion->id)->pluck('user_id'))->filter()->unique();

        return $gestion->concat(User::role('Docente')->with('roles')->whereIn('id', $ids)->orderBy('name')->get(['id', 'name']))->unique('id')->values();
    }
}
