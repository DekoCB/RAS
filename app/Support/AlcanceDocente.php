<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Alcance de un docente: solo las secciones y cursos en los que dicta clases
 * (tabla seccion_curso). Los roles de gestion (SuperAdmin, Director,
 * Secretaria) no tienen restriccion.
 */
class AlcanceDocente
{
    public static function sinRestriccion(User $user): bool
    {
        return $user->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria']);
    }

    /** IDs de secciones en las que el docente dicta algun curso (todos los anios). */
    public static function seccionIds(User $user, ?int $anioId = null): Collection
    {
        $dicta = DB::table('seccion_curso')
            ->where('docente_id', $user->id)
            ->when($anioId, fn ($q) => $q->where('anio_escolar_id', $anioId))
            ->distinct()
            ->pluck('seccion_id');

        return $dicta->merge(DB::table('seccion_cotutores')->where('user_id', $user->id)->pluck('seccion_id'))->unique()->values();
    }

    public static function dictaEnSeccion(User $user, ?int $seccionId): bool
    {
        if (self::sinRestriccion($user)) {
            return true;
        }

        return $seccionId !== null && self::seccionIds($user)->contains((int) $seccionId);
    }

    /** Aborta con 403 si el docente no dicta en la seccion indicada. */
    public static function autorizarSeccion(User $user, ?int $seccionId): void
    {
        abort_unless(self::dictaEnSeccion($user, $seccionId), 403, 'No dictas clases en esta sección.');
    }
}
