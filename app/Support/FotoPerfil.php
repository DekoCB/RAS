<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Foto de perfil de un usuario: se recorta al centro en cuadrado y se guarda a 512 px (JPEG). */
class FotoPerfil
{
    /** Guarda la foto y borra la anterior. Devuelve false si el archivo no es una imagen legible. */
    public static function guardar(User $user, UploadedFile $archivo, int $lado = 512): bool
    {
        $datos = self::cuadrar((string) file_get_contents($archivo->getRealPath()), $lado);
        if ($datos === null) {
            return false;
        }

        $ruta = 'avatars/' . $user->id . '-' . Str::random(10) . '.jpg';
        Storage::disk('public')->put($ruta, $datos);
        self::borrar($user, false);
        $user->update(['avatar_path' => $ruta]);

        return true;
    }

    public static function borrar(User $user, bool $limpiarCampo = true): void
    {
        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        if ($limpiarCampo) {
            $user->update(['avatar_path' => null]);
        }
    }

    private static function cuadrar(string $binario, int $lado): ?string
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
