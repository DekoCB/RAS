<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/** Credenciales de todos los usuarios, solo para el SuperAdmin. */
class CredencialController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $rol = $request->input('rol');

        $usuarios = User::with('roles')
            ->when($q !== '', fn ($query) => $query->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('dni', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($rol, fn ($query) => $query->role($rol))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.credenciales.index', [
            'usuarios' => $usuarios,
            'roles' => Role::orderBy('name')->pluck('name'),
            'q' => $q,
            'rol' => $rol,
        ]);
    }

    /** Fija una clave nueva (la indicada o una al azar) y la deja visible para el administrador. */
    public function restablecer(Request $request, User $user)
    {
        $data = $request->validate(['clave' => ['nullable', 'string', 'min:6', 'max:60']]);
        $clave = $data['clave'] ?: Str::upper(Str::random(3)) . random_int(1000, 9999) . Str::lower(Str::random(2));

        $user->update(['password' => $clave]);
        AuditoriaService::log($request->user()?->id, 'restablecer_clave', 'users', $user->id, ['usuario' => $user->dni], $request);

        return back()->with('status', 'Clave de ' . $user->name . ' restablecida.')->with('clave_nueva', $clave);
    }
}
