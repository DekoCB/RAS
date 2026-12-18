<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Guarda fotos en el disco privado (no publico), reducidas a un tamano razonable. */
class Imagen
{
    private const LADO_MAXIMO = 1600;

    public static function guardar(UploadedFile $archivo, string $carpeta): string
    {
        $origen = @imagecreatefromstring((string) file_get_contents($archivo->getRealPath()));
        if (! $origen) {
            return $archivo->store($carpeta, 'local');
        }

        // Las fotos de celular traen la orientacion aparte: se aplica antes de reducir.
        $giro = function_exists('exif_read_data') ? [3 => 180, 6 => -90, 8 => 90][@exif_read_data($archivo->getRealPath())['Orientation'] ?? 0] ?? 0 : 0;
        if ($giro) {
            $origen = imagerotate($origen, $giro, 0);
        }

        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $escala = min(1, self::LADO_MAXIMO / max($ancho, $alto));
        $destino = imagecreatetruecolor((int) round($ancho * $escala), (int) round($alto * $escala));
        imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
        imagecopyresampled($destino, $origen, 0, 0, 0, 0, imagesx($destino), imagesy($destino), $ancho, $alto);

        ob_start();
        imagejpeg($destino, null, 82);
        $ruta = $carpeta . '/' . Str::uuid() . '.jpg';
        Storage::disk('local')->put($ruta, ob_get_clean());

        return $ruta;
    }

    public static function responder(?string $ruta)
    {
        abort_unless($ruta && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response($ruta, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    public static function borrar(?string $ruta): void
    {
        if ($ruta) {
            Storage::disk('local')->delete($ruta);
        }
    }
}
