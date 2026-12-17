<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Credenciales de todos los usuarios, solo para el SuperAdmin. Mismas pestanas por rol que Usuarios. */
class CredencialController extends Controller
{
    /** pestana => [etiqueta, icono, roles]; "otros" agrupa los roles de modulo. */
    public const TABS = [
        'estudiantes' => ['Estudiantes', 'book-open', ['Estudiante']],
        'docentes' => ['Docentes', 'book', ['Docente']],
        'auxiliares' => ['Auxiliares', 'user-check', ['Auxiliar']],
        'secretarias' => ['Secretarias', 'users', ['Secretaria']],
        'directores' => ['Directores', 'briefcase', ['Director']],
        'administradores' => ['Administradores', 'shield', ['SuperAdmin']],
        'otros' => ['Otros roles', 'grid', null],
    ];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->input('tab'), self::TABS) ? $request->input('tab') : 'estudiantes';
        $q = trim((string) $request->input('q', ''));

        $conteos = [];
        foreach (self::TABS as $clave => [, , $roles]) {
            $conteos[$clave] = $this->consulta($roles)->count();
        }

        // Solo estudiantes: ubicar por nivel, grado y seccion segun la matricula activa del año en curso.
        $anio = AnioEscolar::where('activo', true)->first();
        $nivel = in_array($request->input('nivel'), ['Inicial', 'Primaria', 'Secundaria'], true) ? $request->input('nivel') : '';
        $gradoId = (int) $request->input('grado_id');
        $seccionId = (int) $request->input('seccion_id');
        $filtraAlumnos = $tab === 'estudiantes' && ($nivel !== '' || $gradoId || $seccionId);

        $usuarios = $this->consulta(self::TABS[$tab][2])
            ->with('roles')
            ->when($filtraAlumnos, fn ($query) => $query->whereHas('estudiante.matriculas', function ($m) use ($anio, $nivel, $gradoId, $seccionId) {
                $m->where('estado', Matricula::ESTADO_ACTIVA)
                    ->when($anio, fn ($x) => $x->where('anio_escolar_id', $anio->id))
                    ->when($nivel !== '', fn ($x) => $x->whereHas('grado', fn ($g) => $g->where('nivel', $nivel)))
                    ->when($gradoId, fn ($x) => $x->where('grado_id', $gradoId))
                    ->when($seccionId, fn ($x) => $x->where('seccion_id', $seccionId));
            }))
            ->when($q !== '', fn ($query) => $query->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('dni', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->ordenApellidos()
            ->paginate(12)
            ->withQueryString();

        return view('admin.credenciales.index', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'conteos' => $conteos,
            'usuarios' => $usuarios,
            'q' => $q,
            'nivel' => $nivel,
            'gradoId' => $gradoId,
            'seccionId' => $seccionId,
            'grados' => Grado::orderByRaw("FIELD(nivel, 'Inicial', 'Primaria', 'Secundaria')")->orderBy('orden')->get(['id', 'nombre', 'nivel']),
            'secciones' => $anio ? Seccion::where('anio_escolar_id', $anio->id)->orderBy('nombre')->get(['id', 'nombre', 'grado_id']) : collect(),
        ]);
    }

    /** Fija una clave nueva (la indicada o una al azar) y la deja visible para el administrador. */
    public function restablecer(Request $request, User $user)
    {
        $data = $request->validate(['clave' => ['nullable', 'string', 'min:6', 'max:60']]);
        $clave = ($data['clave'] ?? null) ?: Str::upper(Str::random(3)) . random_int(1000, 9999) . Str::lower(Str::random(2));

        $user->update(['password' => $clave]);
        AuditoriaService::log($request->user()?->id, 'restablecer_clave', 'users', $user->id, ['usuario' => $user->dni], $request);

        return back()->with('status', 'Clave de ' . $user->name . ' restablecida.')->with('clave_nueva', $clave);
    }

    private function consulta(?array $roles)
    {
        $principales = collect(self::TABS)->pluck(2)->filter()->flatten()->all();

        return $roles
            ? User::role($roles)
            : User::query()->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', $principales));
    }
}
