<?php

namespace App\Support;

use App\Models\User;

/** Datos de layout (body, css, sidebar) segun el rol principal del usuario. */
class RolLayout
{
    /** rol => [etiqueta, clase del body, css del rol, sidebar] */
    private const ROLES = [
        'SuperAdmin' => ['Administrador', 'role-superadmin', 'css/superadmin-dashboard.css', 'admin.partials.sidebar'],
        'Director'   => ['Director', 'role-director', 'css/director-dashboard.css', 'director.partials.sidebar'],
        'Secretaria' => ['Secretaría', 'role-secretaria', 'css/secretaria-dashboard.css', 'secretaria.partials.sidebar'],
        'Docente'    => ['Docente', 'role-docente', 'css/docente-dashboard.css', 'docente.partials.sidebar'],
        'Auxiliar'   => ['Auxiliar', 'role-auxiliar', 'css/auxiliar-dashboard.css', 'auxiliar.partials.sidebar'],
        'Estudiante' => ['Estudiante', 'role-estudiante', 'css/estudiante-modules.css', 'estudiante.partials.sidebar'],
    ];

    public static function para(User $user): array
    {
        foreach (self::ROLES as $rol => [$etiqueta, $body, $css, $sidebar]) {
            if ($user->hasRole($rol)) {
                return ['rol' => $etiqueta, 'clave' => $rol, 'body' => $body, 'css' => $css, 'sidebar' => $sidebar];
            }
        }

        abort(403);
    }
}
