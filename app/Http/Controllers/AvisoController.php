<?php

namespace App\Http\Controllers;

use App\Models\Comunicado;
use App\Support\RolLayout;
use Illuminate\Http\Request;

/** Bandeja de comunicados del personal: ver la lista, abrir cada uno y marcarlo como leido. */
class AvisoController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_if($user->hasRole('Estudiante') && ! $user->hasAnyRole(Comunicado::VEN_TODO), 403);

        $comunicados = Comunicado::paraPersonal($user)->with('creador')->latest()->paginate(15);

        return view('avisos.index', [
            'comunicados' => $comunicados,
            'leidos' => \DB::table('comunicado_lecturas')->where('user_id', $user->id)->pluck('comunicado_id')->flip(),
            'perfil' => RolLayout::para($user),
        ]);
    }

    public function show(Request $request, int $comunicado)
    {
        $user = $request->user();
        abort_if($user->hasRole('Estudiante') && ! $user->hasAnyRole(Comunicado::VEN_TODO), 403);
        $aviso = Comunicado::paraPersonal($user)->with('creador')->findOrFail($comunicado);
        $aviso->marcarLeido($user);

        return view('avisos.show', ['aviso' => $aviso, 'perfil' => RolLayout::para($user)]);
    }
}
