<?php

namespace App\Http\Controllers;

use App\Support\RolLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        ]);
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

        $user = $request->user();
        $archivo = $request->file('foto');
        $datos = $this->cuadrar((string) file_get_contents($archivo->getRealPath()), 512);

        if ($datos === null) {
            return back()->withErrors(['foto' => 'No se pudo leer la imagen. Prueba con otra.']);
        }

        $ruta = 'avatars/' . $user->id . '-' . Str::random(10) . '.jpg';
        Storage::disk('public')->put($ruta, $datos);

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        $user->update(['avatar_path' => $ruta]);

        return back()->with('status', 'foto-updated');
    }

    public function quitarFoto(Request $request)
    {
        $user = $request->user();
        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        $user->update(['avatar_path' => null]);

        return back()->with('status', 'foto-removed');
    }

    /** Recorta al centro y reduce a lado x lado (JPEG). Devuelve null si no es una imagen valida. */
    private function cuadrar(string $binario, int $lado): ?string
    {
        $origen = @imagecreatefromstring($binario);
        if (!$origen) {
            return null;
        }
        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $corte = min($ancho, $alto);
        $destino = imagecreatetruecolor($lado, $lado);
        imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
        imagecopyresampled($destino, $origen, 0, 0, intdiv($ancho - $corte, 2), intdiv($alto - $corte, 2), $lado, $lado, $corte, $corte);

        ob_start();
        imagejpeg($destino, null, 86);
        $jpg = ob_get_clean();
        imagedestroy($origen);
        imagedestroy($destino);

        return $jpg ?: null;
    }
}
