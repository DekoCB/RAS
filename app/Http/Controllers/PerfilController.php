<?php

namespace App\Http\Controllers;

use App\Support\FotoPerfil;
use App\Support\RolLayout;
use Illuminate\Http\Request;

/**
 * Perfil de usuario unificado para todos los roles: los datos (nombre, correo)
 * son solo de lectura; se puede cambiar la contrasena y la foto.
 */
class PerfilController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('perfil.mi-perfil', [
            'user'   => $user,
            'perfil' => RolLayout::para($user),
            'nacimiento' => substr((string) (\DB::table('docentes')->where('user_id', $user->id)->value('fecha_nacimiento') ?? $user->fecha_nacimiento), 0, 10),
        ]);
    }

    /** Cada miembro del personal llena su cumpleanos; se copia a su ficha de docente si la tiene. */
    public function cumpleanos(Request $request)
    {
        $user = $request->user();
        abort_unless($user->esPersonal(), 403);
        $data = $request->validate(['fecha_nacimiento' => ['required', 'date', 'after:1930-01-01', 'before:-15 years']], [
            'fecha_nacimiento.*' => 'Revisa la fecha de nacimiento.',
        ]);
        $user->forceFill($data)->save();
        \DB::table('docentes')->where('user_id', $user->id)->update($data);

        return back()->with('status', 'cumple-guardado');
    }

    /** Cambia la foto de perfil: se recorta al centro en cuadrado y se guarda a 512 px. */
    public function foto(Request $request)
    {
        $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'foto.required' => 'Elige una imagen.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'foto.max' => 'La foto pesa demasiado (maximo 4 MB).',
            'foto.uploaded' => 'No se pudo subir la foto. Prueba con una de menos de 4 MB.',
        ]);

        if (!FotoPerfil::guardar($request->user(), $request->file('foto'))) {
            return back()->withErrors(['foto' => 'No se pudo leer la imagen. Prueba con otra.']);
        }

        return back()->with('status', 'foto-updated');
    }

    public function quitarFoto(Request $request)
    {
        FotoPerfil::borrar($request->user());

        return back()->with('status', 'foto-removed');
    }
}
