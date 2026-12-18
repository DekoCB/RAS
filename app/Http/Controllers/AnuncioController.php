<?php

namespace App\Http\Controllers;

use App\Models\Anuncio;
use App\Support\Imagen;
use App\Support\RolLayout;
use Illuminate\Http\Request;

/** Imagenes que aparecen como noticias al ingresar; las programa direccion. */
class AnuncioController extends Controller
{
    private function autorizar(Request $request): void
    {
        abort_unless($request->user()->hasAnyRole(['SuperAdmin', 'Director']), 403);
    }

    public function index(Request $request)
    {
        $this->autorizar($request);

        return view('anuncios.index', ['anuncios' => Anuncio::latest('id')->get(), 'perfil' => RolLayout::para($request->user())]);
    }

    public function store(Request $request)
    {
        $this->autorizar($request);
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'tipo' => ['required', 'in:anuncio,deuda'],
            'publico' => ['required', 'in:' . implode(',', array_keys(Anuncio::PUBLICOS))],
            'imagen' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'enlace' => ['nullable', 'url', 'max:300'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ], ['imagen.required' => 'Elige la imagen.', 'imagen.max' => 'La imagen puede pesar hasta 8 MB.', 'hasta.after_or_equal' => '"Hasta" no puede ser anterior a "desde".']);
        $data['imagen'] = Imagen::guardar($request->file('imagen'), 'anuncios');
        if ($data['tipo'] === 'deuda') {
            $data['publico'] = 'estudiantes';
        }
        Anuncio::create($data);

        return back()->with('status', 'Anuncio programado.');
    }

    public function alternar(Request $request, Anuncio $anuncio)
    {
        $this->autorizar($request);
        $anuncio->update(['activo' => ! $anuncio->activo]);

        return back();
    }

    public function destroy(Request $request, Anuncio $anuncio)
    {
        $this->autorizar($request);
        Imagen::borrar($anuncio->imagen);
        $anuncio->delete();

        return back()->with('status', 'Anuncio eliminado.');
    }

    public function imagen(Anuncio $anuncio)
    {
        return Imagen::responder($anuncio->imagen);
    }
}
