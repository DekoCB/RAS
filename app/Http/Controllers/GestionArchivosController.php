<?php

namespace App\Http\Controllers;

use App\Models\ArchivoGestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Gestion de archivos (pestañas institucionales, UGEL y para imprimir) y modulo SIAGIE
 * (recursos que sube la direccion y entregas de los docentes).
 */
class GestionArchivosController extends Controller
{
    /** Quien puede ver cada categoria. */
    private const VER = [
        'institucional' => ['SuperAdmin', 'Director', 'Secretaria'],
        'ugel' => ['SuperAdmin', 'Director', 'Secretaria'],
        'imprimir' => ['SuperAdmin', 'Director', 'Secretaria', 'Docente', 'Auxiliar'],
        'siagie' => ['SuperAdmin', 'Director', 'Secretaria', 'Docente'],
    ];

    public function archivos(Request $request)
    {
        $visibles = array_values(array_filter(['institucional', 'ugel', 'imprimir'], fn ($c) => $this->puedeVer($request->user(), $c)));
        abort_if(! $visibles, 403);
        $tab = in_array($request->input('tab'), $visibles, true) ? $request->input('tab') : $visibles[0];

        return $this->vista($request, 'archivos', $tab, $visibles);
    }

    public function siagie(Request $request)
    {
        abort_unless($this->puedeVer($request->user(), 'siagie'), 403);

        return $this->vista($request, 'siagie', 'siagie', ['siagie']);
    }

    public function subir(Request $request)
    {
        $d = $request->validate([
            'categoria' => 'required|in:institucional,ugel,imprimir,siagie', 'tipo' => 'nullable|in:recurso,entrega',
            'titulo' => 'required|string|max:160', 'descripcion' => 'nullable|string|max:600',
            'archivo' => 'required|file|max:20480|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,zip,rar,jpg,jpeg,png,webp',
        ]);
        $user = $request->user();
        $tipo = $d['categoria'] === 'siagie' ? ($d['tipo'] ?? 'recurso') : 'recurso';
        abort_unless($this->puedeSubir($user, $d['categoria'], $tipo), 403);

        $f = $request->file('archivo');
        ArchivoGestion::create([
            'categoria' => $d['categoria'], 'tipo' => $tipo, 'titulo' => $d['titulo'], 'descripcion' => $d['descripcion'] ?? null,
            'ruta' => $f->store('gestion/' . $d['categoria'], 'local'), 'nombre_original' => $f->getClientOriginalName(),
            'mime' => $f->getClientMimeType(), 'tamano' => $f->getSize(), 'subido_por' => $user->id,
        ]);

        return back()->with('status', 'Archivo subido.');
    }

    public function descargar(Request $request, ArchivoGestion $archivo)
    {
        abort_unless($this->puedeVer($request->user(), $archivo->categoria) && $this->puedeVerEntrega($request->user(), $archivo), 403);
        abort_unless(Storage::disk('local')->exists($archivo->ruta), 404);

        return Storage::disk('local')->download($archivo->ruta, $archivo->nombre_original);
    }

    public function eliminar(Request $request, ArchivoGestion $archivo)
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['SuperAdmin', 'Director']) || ($archivo->tipo === 'entrega' && $archivo->subido_por === $user->id), 403);
        Storage::disk('local')->delete($archivo->ruta);
        $archivo->delete();

        return back()->with('status', 'Archivo eliminado.');
    }

    // ───────────────────────── apoyo ─────────────────────────

    private function vista(Request $request, string $modulo, string $tab, array $tabs)
    {
        $user = $request->user();
        $lista = ArchivoGestion::with('subidoPor')->where('categoria', $tab)
            ->when($tab === 'siagie', fn ($q) => $q->orderBy('tipo'))
            ->latest()->get()
            ->filter(fn ($a) => $this->puedeVerEntrega($user, $a))->values();

        return view('archivos.index', [
            'modulo' => $modulo, 'tab' => $tab, 'tabs' => $tabs, 'lista' => $lista,
            'puedeSubirRecurso' => $this->puedeSubir($user, $tab, 'recurso'),
            'puedeSubirEntrega' => $tab === 'siagie' && $this->puedeSubir($user, 'siagie', 'entrega'),
            'esGestor' => $user->hasAnyRole(['SuperAdmin', 'Director']),
            'sidebar' => match (true) {
                $user->hasRole('SuperAdmin') => 'admin.partials.sidebar',
                $user->hasRole('Director') => 'director.partials.sidebar',
                $user->hasRole('Secretaria') => 'secretaria.partials.sidebar',
                $user->hasRole('Auxiliar') => 'auxiliar.partials.sidebar',
                default => 'docente.partials.sidebar',
            },
            'cssRol' => match (true) {
                $user->hasRole('SuperAdmin') => 'superadmin',
                $user->hasRole('Director') => 'director',
                $user->hasRole('Secretaria') => 'secretaria',
                $user->hasRole('Auxiliar') => 'auxiliar',
                default => 'docente',
            },
        ]);
    }

    private function puedeVer($user, string $cat): bool
    {
        return $user->hasAnyRole(self::VER[$cat] ?? []);
    }

    /** Las entregas de SIAGIE las ve la direccion y quien las subio. */
    private function puedeVerEntrega($user, ArchivoGestion $a): bool
    {
        return $a->tipo !== 'entrega' || $user->hasAnyRole(['SuperAdmin', 'Director']) || $a->subido_por === $user->id;
    }

    private function puedeSubir($user, string $cat, string $tipo): bool
    {
        if ($user->hasAnyRole(['SuperAdmin', 'Director'])) {
            return true;
        }

        return $cat === 'siagie' && $tipo === 'entrega' && $user->hasRole('Docente');
    }
}
