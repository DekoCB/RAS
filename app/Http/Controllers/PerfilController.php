<?php

namespace App\Http\Controllers;

use App\Support\RolLayout;
use Illuminate\Http\Request;

/**
 * Perfil de usuario unificado: los datos (nombre, correo) son solo de lectura
 * y lo unico editable es la contrasena.
 */
class PerfilController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('perfil.mi-perfil', [
            'user'   => $user,
            'perfil' => RolLayout::para($user),
        ]);
    }
}
