<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->hasRole('SuperAdmin')) {
            return redirect()->route('admin-sistema.dashboard');
        }

        if ($user->hasRole('Director')) {
            return redirect()->route('director.dashboard');
        }

        if ($user->hasRole('Secretaria')) {
            return redirect()->route('secretaria.dashboard');
        }

        if ($user->hasRole('Auxiliar')) {
            return redirect()->route('auxiliar.dashboard');
        }

        if ($user->hasRole('Docente')) {
            return redirect()->route('docente.dashboard');
        }

        if ($user->hasRole('Estudiante')) {
            return redirect()->route('estudiante.dashboard');
        }

        if ($user->hasRole('PadreFamilia')) {
            return redirect()->route('padre.dashboard');
        }

        // Roles de modulo (sin panel propio): entran directo a su modulo principal.
        $modulos = [
            'Bibliotecario' => 'biblioteca.index',
            'Comedor' => 'comedor.index',
            'Psicologia' => 'psicologia.index',
            'Pastoral' => 'pastoral.index',
            'Academia' => 'academia.index',
            'Administracion' => 'admision.index',
            'Contador' => 'admin-sistema.finanzas.ingresos',
            'CoordinadorGeneral' => 'academico.evaluaciones',
            'CoordinadorAcademico' => 'academico.evaluaciones',
            'CoordinadorNivel' => 'academico.evaluaciones',
            'EspecialistaUGEL' => 'academico.evaluaciones',
            'Promotora' => 'documentos.cumpleanos',
        ];
        foreach ($modulos as $rol => $ruta) {
            if ($user->hasRole($rol)) {
                return redirect()->route($ruta);
            }
        }

        abort(403, 'Tu usuario no tiene un rol asignado. Contacta con administracion.');
    }
}
