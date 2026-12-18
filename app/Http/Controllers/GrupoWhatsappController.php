<?php

namespace App\Http\Controllers;

use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\GrupoWhatsapp;
use App\Models\Matricula;
use Illuminate\Http\Request;

/**
 * Grupos de WhatsApp: el administrador (SuperAdmin o Director) los registra y los genera por grado y nivel;
 * alumnos y docentes ven solo los grupos que les corresponden, con el boton verde para entrar.
 */
class GrupoWhatsappController extends Controller
{
    private function admin(Request $request): bool
    {
        return $request->user()->hasAnyRole(['SuperAdmin', 'Director']);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $esAdmin = $this->admin($request);
        $tipo = in_array($request->input('tipo'), array_keys(GrupoWhatsapp::TIPOS), true) ? $request->input('tipo') : null;

        $grupos = GrupoWhatsapp::with(['grado', 'curso', 'docente', 'miembros'])->orderBy('tipo')->orderBy('nivel')->orderBy('grado_id')->orderBy('nombre')
            ->when($tipo, fn ($w) => $w->where('tipo', $tipo))
            ->when(! $esAdmin, fn ($w) => $w->where('activo', true)->whereNotNull('enlace'))
            ->get();
        if (! $esAdmin) {
            $grupos = \App\Services\GruposVisibles::filtrar($user, $grupos);
        }

        return view('grupos_whatsapp.index', [
            'grupos' => $grupos,
            'cursos' => $esAdmin ? \App\Models\Curso::orderBy('nombre')->get(['id', 'nombre']) : collect(),
            'personas' => $esAdmin ? \App\Models\User::whereHas('roles', fn ($r) => $r->whereNotIn('name', ['Estudiante']))->orderBy('name')->get(['id', 'name']) : collect(),
            'esAdmin' => $esAdmin,
            'tipo' => $tipo,
            'grados' => Grado::orderBy('orden')->get()->sortBy(fn ($g) => [array_search($g->nivel, GrupoWhatsapp::NIVELES), $g->orden])->values(),
            'sidebar' => match (true) {
                $user->hasRole('SuperAdmin') => 'admin.partials.sidebar',
                $user->hasRole('Director') => 'director.partials.sidebar',
                $user->hasRole('Secretaria') => 'secretaria.partials.sidebar',
                $user->hasRole('Auxiliar') => 'auxiliar.partials.sidebar',
                $user->hasRole('Estudiante') => 'estudiante.partials.sidebar',
                default => 'docente.partials.sidebar',
            },
            'cssRol' => match (true) {
                $user->hasRole('SuperAdmin') => 'superadmin',
                $user->hasRole('Director') => 'director',
                $user->hasRole('Secretaria') => 'secretaria',
                $user->hasRole('Auxiliar') => 'auxiliar',
                $user->hasRole('Estudiante') => 'estudiante',
                default => 'docente',
            },
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->admin($request), 403);
        GrupoWhatsapp::create($this->validar($request))->miembros()->sync($request->input('miembros', []));

        return back()->with('status', 'Grupo registrado.');
    }

    public function update(Request $request, GrupoWhatsapp $grupo)
    {
        abort_unless($this->admin($request), 403);
        $grupo->update($this->validar($request) + ['activo' => $request->boolean('activo')]);
        $grupo->miembros()->sync($request->input('miembros', []));

        return back()->with('status', 'Grupo actualizado.');
    }

    public function destroy(Request $request, GrupoWhatsapp $grupo)
    {
        abort_unless($this->admin($request), 403);
        $grupo->delete();

        return back()->with('status', 'Grupo eliminado.');
    }

    /** Crea los grupos que faltan: alumnos y padres por cada grado, docentes por nivel y coordinadores por nivel. Quedan sin enlace hasta que se cree el grupo en WhatsApp. */
    public function generar(Request $request)
    {
        abort_unless($this->admin($request), 403);
        $nuevos = 0;
        foreach (Grado::orderBy('orden')->get() as $g) {
            foreach (['alumnos' => 'Alumnos', 'padres' => 'Padres de familia'] as $tipo => $etq) {
                $nuevos += GrupoWhatsapp::firstOrCreate(['tipo' => $tipo, 'grado_id' => $g->id], ['nombre' => $etq . ' · ' . $g->nombre, 'nivel' => $g->nivel])->wasRecentlyCreated ? 1 : 0;
            }
        }
        foreach (GrupoWhatsapp::NIVELES as $nivel) {
            foreach (['docentes' => 'Docentes', 'coordinadores' => 'Coordinadores'] as $tipo => $etq) {
                $nuevos += GrupoWhatsapp::firstOrCreate(['tipo' => $tipo, 'nivel' => $nivel, 'grado_id' => null], ['nombre' => $etq . ' · ' . $nivel])->wasRecentlyCreated ? 1 : 0;
            }
        }

        return back()->with('status', $nuevos ? "Se crearon {$nuevos} grupos. Falta pegar el enlace de invitacion de cada uno." : 'Ya existen todos los grupos.');
    }

    private function validar(Request $request): array
    {
        $d = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'tipo' => ['required', 'in:' . implode(',', array_keys(GrupoWhatsapp::TIPOS))],
            'nivel' => ['nullable', 'in:' . implode(',', GrupoWhatsapp::NIVELES)],
            'grado_id' => ['nullable', 'exists:grados,id'],
            'curso_id' => ['nullable', 'exists:cursos,id'],
            'docente_id' => ['nullable', 'exists:users,id'],
            'miembros' => ['array'],
            'miembros.*' => ['exists:users,id'],
            'enlace' => ['nullable', 'url', 'max:300', 'regex:~^https://(chat\.whatsapp\.com|wa\.me|api\.whatsapp\.com|whatsapp\.com)/~i'],
        ], ['enlace.regex' => 'El enlace debe ser de WhatsApp (https://chat.whatsapp.com/...).']);
        unset($d['miembros']);
        if (! empty($d['grado_id'])) {
            $nivel = Grado::find($d['grado_id'])?->nivel;
            if (! empty($d['nivel']) && $d['nivel'] !== $nivel) {
                throw \Illuminate\Validation\ValidationException::withMessages(['grado_id' => 'Ese grado no pertenece al nivel elegido.']);
            }
            $d['nivel'] = $nivel;
        }

        return $d + ['enlace' => $d['enlace'] ?? null];
    }
}
