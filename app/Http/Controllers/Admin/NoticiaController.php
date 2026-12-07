<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Noticia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Noticias y avisos de la pagina web publica. */
class NoticiaController extends Controller
{
    public function index()
    {
        return view('admin.noticias.index', [
            'noticias' => Noticia::orderByDesc('destacada')->orderBy('orden')->orderByDesc('fecha')->get(),
            'categorias' => Noticia::CATEGORIAS,
        ]);
    }

    public function store(Request $request)
    {
        Noticia::create($this->datos($request));

        return redirect()->route('noticias.index')->with('status', 'Noticia publicada.');
    }

    public function update(Request $request, Noticia $noticia)
    {
        $datos = $this->datos($request, $noticia);
        $noticia->update($datos);

        return redirect()->route('noticias.index')->with('status', 'Noticia actualizada.');
    }

    public function destroy(Noticia $noticia)
    {
        $this->borrarImagen($noticia);
        $noticia->delete();

        return redirect()->route('noticias.index')->with('status', 'Noticia eliminada.');
    }

    private function datos(Request $request, ?Noticia $actual = null): array
    {
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:180'],
            'categoria' => ['required', Rule::in(Noticia::CATEGORIAS)],
            'resumen' => ['nullable', 'string', 'max:300'],
            'contenido' => ['nullable', 'string', 'max:5000'],
            'fecha' => ['nullable', 'date'],
            'imagen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'imagen.mimes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'imagen.max' => 'La imagen pesa demasiado (maximo 4 MB).',
        ]);

        $datos = [
            'titulo' => $data['titulo'],
            'categoria' => $data['categoria'],
            'resumen' => $data['resumen'] ?? null,
            'contenido' => $data['contenido'] ?? null,
            'fecha' => $data['fecha'] ?? now()->toDateString(),
            'destacada' => $request->boolean('destacada'),
            'activo' => $request->boolean('activo', true),
        ];

        if ($request->hasFile('imagen')) {
            if ($actual) {
                $this->borrarImagen($actual);
            }
            $datos['imagen'] = $request->file('imagen')->store('noticias', 'public');
        }

        return $datos;
    }

    /** Solo se borran las imagenes subidas desde el panel, no las que vienen con el sitio. */
    private function borrarImagen(Noticia $noticia): void
    {
        if ($noticia->imagen && !str_starts_with($noticia->imagen, 'images/')) {
            Storage::disk('public')->delete($noticia->imagen);
        }
    }
}
