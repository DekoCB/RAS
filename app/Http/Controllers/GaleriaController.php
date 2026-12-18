<?php

namespace App\Http\Controllers;

use App\Models\GaleriaCarpeta;
use App\Models\GaleriaFoto;
use App\Models\User;
use App\Support\Imagen;
use App\Support\RolLayout;
use Illuminate\Http\Request;

/** Galeria interna del personal: carpetas con fotos (administrativos y docentes). */
class GaleriaController extends Controller
{
    private function personal(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->esPersonal(), 403);

        return $user;
    }

    private function puedeBorrar(User $user, ?int $autor): bool
    {
        return $user->hasAnyRole(['SuperAdmin', 'Director']) || (int) $autor === (int) $user->id;
    }

    public function index(Request $request)
    {
        $user = $this->personal($request);

        return view('galeria.index', [
            'carpetas' => GaleriaCarpeta::withCount('fotos')->with(['creador', 'fotos' => fn ($q) => $q->latest('id')])->latest()->get(),
            'perfil' => RolLayout::para($user),
        ]);
    }

    public function crear(Request $request)
    {
        $user = $this->personal($request);
        $data = $request->validate(['nombre' => ['required', 'string', 'max:120'], 'descripcion' => ['nullable', 'string', 'max:255']]);
        $carpeta = GaleriaCarpeta::create($data + ['creado_por' => $user->id]);

        return redirect()->route('galeria.ver', $carpeta)->with('status', 'Carpeta creada. Ahora puedes subir fotos.');
    }

    public function ver(Request $request, GaleriaCarpeta $carpeta)
    {
        $user = $this->personal($request);

        return view('galeria.ver', [
            'carpeta' => $carpeta,
            'fotos' => $carpeta->fotos()->latest('id')->get(),
            'puedeBorrarCarpeta' => $this->puedeBorrar($user, $carpeta->creado_por),
            'esDireccion' => $user->hasAnyRole(['SuperAdmin', 'Director']),
            'perfil' => RolLayout::para($user),
        ]);
    }

    public function subir(Request $request, GaleriaCarpeta $carpeta)
    {
        $user = $this->personal($request);
        $request->validate([
            'fotos' => ['required', 'array', 'max:20'],
            'fotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'fotos.required' => 'Elige al menos una foto.',
            'fotos.max' => 'Sube como máximo 20 fotos por vez.',
            'fotos.*.max' => 'Cada foto puede pesar hasta 8 MB.',
            'fotos.*.image' => 'Solo se pueden subir imágenes.',
            'fotos.*.mimes' => 'Las fotos deben ser JPG, PNG o WEBP.',
        ]);

        foreach ($request->file('fotos') as $archivo) {
            $carpeta->fotos()->create(['ruta' => Imagen::guardar($archivo, 'galeria'), 'subido_por' => $user->id]);
        }

        return back()->with('status', count($request->file('fotos')) . ' foto(s) subida(s).');
    }

    public function foto(Request $request, GaleriaFoto $foto)
    {
        $this->personal($request);

        return Imagen::responder($foto->ruta);
    }

    public function eliminarFoto(Request $request, GaleriaFoto $foto)
    {
        abort_unless($this->puedeBorrar($this->personal($request), $foto->subido_por), 403);
        Imagen::borrar($foto->ruta);
        $foto->delete();

        return back()->with('status', 'Foto eliminada.');
    }

    public function eliminar(Request $request, GaleriaCarpeta $carpeta)
    {
        $user = $this->personal($request);
        abort_unless($this->puedeBorrar($user, $carpeta->creado_por), 403);
        // Quien creo la carpeta no puede llevarse las fotos de otros.
        if (! $user->hasAnyRole(['SuperAdmin', 'Director']) && $carpeta->fotos()->where('subido_por', '!=', $user->id)->exists()) {
            return back()->withErrors(['fotos' => 'La carpeta tiene fotos de otras personas: pide a dirección que la elimine.']);
        }
        $carpeta->fotos->each(fn ($f) => Imagen::borrar($f->ruta));
        $carpeta->delete();

        return redirect()->route('galeria.index')->with('status', 'Carpeta eliminada.');
    }
}
