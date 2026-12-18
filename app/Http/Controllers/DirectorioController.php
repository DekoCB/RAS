<?php

namespace App\Http\Controllers;

use App\Models\DirectorioDocente;
use App\Models\Estudiante;
use App\Models\GrupoWhatsapp;
use App\Models\Matricula;
use App\Models\User;
use App\Support\RolLayout;
use Illuminate\Http\Request;

/** Directorio de docentes: administracion designa quien sale en cada nivel; el alumno ve solo el suyo. */
class DirectorioController extends Controller
{
    private const ADMINISTRAN = ['SuperAdmin', 'Director', 'Secretaria', 'Administracion'];

    public function index(Request $request)
    {
        $user = $request->user();
        $esAlumno = $user->hasRole('Estudiante');
        $nivel = null;
        if ($esAlumno) {
            $alumno = Estudiante::where('user_id', $user->id)->first();
            $nivel = $alumno ? Matricula::where('estudiante_id', $alumno->id)->where('estado', 'activa')->latest('id')->with('seccion.grado')->first()?->seccion?->grado?->nivel : null;
        }
        $administra = $user->hasAnyRole(self::ADMINISTRAN);

        return view('directorio.index', [
            'porNivel' => DirectorioDocente::with('usuario')->when($esAlumno, fn ($q) => $q->where('nivel', $nivel ?: '-'))
                ->get()->sortBy(fn ($d) => [array_search($d->nivel, GrupoWhatsapp::NIVELES), $d->orden, $d->usuario?->name])->groupBy('nivel'),
            'administra' => $administra,
            'docentes' => $administra ? User::role('Docente')->orderBy('name')->get(['id', 'name']) : collect(),
            'perfil' => RolLayout::para($user),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(self::ADMINISTRAN), 403);
        $data = $request->validate([
            'docentes' => ['required', 'array'],
            'docentes.*' => ['exists:users,id'],
            'nivel' => ['required', 'in:' . implode(',', GrupoWhatsapp::NIVELES)],
            'detalle' => ['nullable', 'string', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
        ], ['docentes.required' => 'Elige al menos un docente.']);

        // Detalle y telefono son por persona: solo se guardan al agregar de a uno.
        $uno = count($data['docentes']) === 1;
        foreach ($data['docentes'] as $id) {
            DirectorioDocente::updateOrCreate(['user_id' => $id, 'nivel' => $data['nivel']], $uno ? ['detalle' => $data['detalle'] ?? null, 'telefono' => $data['telefono'] ?? null] : []);
        }

        return back()->with('status', count($data['docentes']) . ' docente(s) en el directorio de ' . $data['nivel'] . '.');
    }

    public function destroy(Request $request, DirectorioDocente $entrada)
    {
        abort_unless($request->user()->hasAnyRole(self::ADMINISTRAN), 403);
        $entrada->delete();

        return back()->with('status', 'Quitado del directorio.');
    }
}
