<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Cuentas abiertas en este navegador. Permite iniciar sesion con varios usuarios (de distintos roles)
 * en el mismo equipo y cambiar entre ellos sin escribir la clave otra vez, solo con las cuentas que
 * ya iniciaron sesion aqui. Se guarda en la sesion: al cerrar todas las sesiones se pierde.
 */
class CuentasSesion
{
    public const MAXIMO = 6;

    /** @return array<int, int> */
    public static function ids(): array
    {
        return array_values(array_unique(array_map('intval', (array) session('cuentas_ids', []))));
    }

    public static function agregar(int $id): void
    {
        $ids = self::ids();
        if (!in_array($id, $ids, true)) {
            $ids[] = $id;
        }
        session(['cuentas_ids' => array_slice($ids, -self::MAXIMO)]);
    }

    public static function quitar(int $id): void
    {
        session(['cuentas_ids' => array_values(array_diff(self::ids(), [$id]))]);
    }

    public static function contiene(int $id): bool
    {
        return in_array($id, self::ids(), true);
    }

    /** Otras cuentas abiertas en este equipo (sin la actual). */
    public static function otras(?User $actual): Collection
    {
        if (!$actual) {
            return collect();
        }
        $ids = array_values(array_diff(self::ids(), [$actual->id]));

        return $ids ? User::with('roles')->whereIn('id', $ids)->get()->sortBy(fn ($u) => array_search($u->id, $ids))->values() : collect();
    }
}
